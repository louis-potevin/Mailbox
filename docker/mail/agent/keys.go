package main

import (
	"context"
	"crypto/aes"
	"crypto/cipher"
	"crypto/hkdf"
	"crypto/rand"
	"crypto/sha256"
	"encoding/base64"
	"encoding/hex"
	"errors"
	"fmt"
	"io"
	"os"
	"os/user"
	"path/filepath"
	"strconv"
	"strings"
	"sync"
	"syscall"
	"time"

	"golang.org/x/crypto/scrypt"
)

// ---- Encryption of messages ------------------------------------------------------
//
// Dovecot encrypts each message with the public key of its account. The
// private key opens with a random secret, the mail key, which nobody keeps as
// such: it is locked by the account's password, by its recovery key, and by
// each application password. Without one of them the messages cannot be read,
// administrator or not.
//
// One file per account, one line per lock: "main|former|recovery salt locked".
// Only "main" signs in. "former" is the password from before a reset: it opens
// the messages again for their owner, and nothing else.
// Application passwords carry theirs (apps.go).

const keysDirectory = "/var/lib/mailbox/keys"

// The same values are in dovecot/credentials.lua.
const (
	scryptN = 1 << 15
	scryptR = 8
	scryptP = 1
)

var (
	keysLock  sync.Mutex
	errLocked = userError("locked")
	encode    = base64.RawURLEncoding
)

func randomBytes(n int) []byte {
	b := make([]byte, n)
	if _, err := rand.Read(b); err != nil {
		panic(err)
	}
	return b
}

// lock encrypts the mail key with a password: "salt locked".
func lock(key, password string, slow bool) (string, error) {
	salt := randomBytes(16)
	derived, err := derive(password, salt, slow)
	if err != nil {
		return "", err
	}
	nonce := randomBytes(12)
	gcm, err := newGCM(derived)
	if err != nil {
		return "", err
	}
	return encode.EncodeToString(salt) + " " + encode.EncodeToString(gcm.Seal(nonce, nonce, []byte(key), nil)), nil
}

func unlock(salt, locked, password string, slow bool) (string, error) {
	s, err := encode.DecodeString(salt)
	if err != nil {
		return "", err
	}
	blob, err := encode.DecodeString(locked)
	if err != nil || len(blob) < 28 {
		return "", errors.New("malformed lock")
	}
	derived, err := derive(password, s, slow)
	if err != nil {
		return "", err
	}
	gcm, err := newGCM(derived)
	if err != nil {
		return "", err
	}
	key, err := gcm.Open(nil, blob[:12], blob[12:], nil)
	return string(key), err
}

// derive is slow for passwords people choose, quick for random ones.
func derive(password string, salt []byte, slow bool) ([]byte, error) {
	if slow {
		return scrypt.Key([]byte(password), salt, scryptN, scryptR, scryptP, 32)
	}
	return hkdf.Key(sha256.New, []byte(password), salt, "mailbox mail key", 32)
}

func newGCM(key []byte) (cipher.AEAD, error) {
	block, err := aes.NewCipher(key)
	if err != nil {
		return nil, err
	}
	return cipher.NewGCM(block)
}

// locks of an account: kind => "salt locked".
func readLocks(address string) (map[string]string, error) {
	content, err := os.ReadFile(filepath.Join(keysDirectory, address))
	if err != nil {
		return nil, err
	}
	locks := map[string]string{}
	for line := range strings.Lines(string(content)) {
		if f := strings.Fields(line); len(f) == 3 {
			locks[f[0]] = f[1] + " " + f[2]
		}
	}
	return locks, nil
}

func writeLocks(address string, locks map[string]string) error {
	var b strings.Builder
	for _, kind := range []string{"main", "former", "recovery"} {
		if locks[kind] != "" {
			fmt.Fprintf(&b, "%s %s\n", kind, locks[kind])
		}
	}
	path := filepath.Join(keysDirectory, address)
	if err := writeFile(path, []byte(b.String()), 0o640); err != nil {
		return err
	}
	return dovecotOwned(path)
}

func dovecotOwned(path string) error {
	group, err := user.LookupGroup("dovecot")
	if err != nil {
		return err
	}
	gid, err := strconv.Atoi(group.Gid)
	if err != nil {
		return err
	}
	return os.Chown(path, 0, gid)
}

func openLock(locks map[string]string, kind, password string) (string, bool) {
	f := strings.Fields(locks[kind])
	if len(f) != 2 {
		return "", false
	}
	key, err := unlock(f[0], f[1], password, kind != "recovery")
	return key, err == nil
}

var keyPattern = func(key string) bool { _, err := hex.DecodeString(key); return err == nil && len(key) == 64 }

// initKeys makes the keys of an account. What its folders hold from before
// stays as it is.
func initKeys(ctx context.Context, address, password string) (string, error) {
	keysLock.Lock()
	defer keysLock.Unlock()
	key := hex.EncodeToString(randomBytes(32))
	// The secret goes through the environment of a program of ours, not its
	// arguments, which every process can see.
	if err := doveadmWithKey(ctx, key, "mailbox", "cryptokey", "generate", "-u", address, "-f", "-U"); err != nil {
		return "", err
	}
	if err := doveadmWithKey(ctx, key, "mailbox", "cryptokey", "generate", "-u", address, "-f", "*"); err != nil {
		return "", err
	}
	main, err := lock(key, password, true)
	if err != nil {
		return "", err
	}
	return key, writeLocks(address, map[string]string{"main": main})
}

// doveadmWithKey runs doveadm with the mail key in a configuration file that
// only root can read, removed at once.
func doveadmWithKey(ctx context.Context, key string, args ...string) error {
	file, err := os.CreateTemp("/run", "doveadm-*.conf")
	if err != nil {
		return err
	}
	defer os.Remove(file.Name())
	if err := file.Chmod(0o600); err != nil {
		return err
	}
	base, err := os.ReadFile("/etc/dovecot/dovecot.conf")
	if err != nil {
		return err
	}
	if _, err := file.Write(append(base, []byte("\ncrypt_user_key_curve = X25519\ncrypt_user_key_password = "+key+"\n")...)); err != nil {
		return err
	}
	if err := file.Close(); err != nil {
		return err
	}
	_, err = run(ctx, "", "doveadm", append([]string{"-c", file.Name()}, args...)...)
	return err
}

type keyRequest struct {
	Address  string `json:"address"`
	Password string `json:"password"`
	Key      string `json:"key"`
}

type keyReply struct {
	Key string `json:"key"`
}

// openKey gives the mail key to who proves to know the password, or the
// recovery key. "locked" when the password was reset by someone else.
func openKey(ctx context.Context, in keyRequest) (keyReply, error) {
	if err := checkAddress(in.Address); err != nil {
		return keyReply{}, err
	}
	locks, err := readLocks(in.Address)
	if os.IsNotExist(err) {
		// An account from before encryption: it gets its keys now. Its
		// password was checked by the application through Dovecot.
		key, err := initKeys(ctx, in.Address, in.Password)
		if err != nil {
			return keyReply{}, err
		}
		_, err = run(ctx, "", "mailbox-user", "encrypted", in.Address)
		return keyReply{key}, err
	}
	if err != nil {
		return keyReply{}, err
	}
	if key, ok := openLock(locks, "main", in.Password); ok {
		return keyReply{key}, nil
	}
	return keyReply{}, errLocked
}

type unlockRequest struct {
	Address  string `json:"address"`
	Secret   string `json:"secret"`
	Password string `json:"password"`
}

// recoverKey opens with the recovery key, or with the password from before
// the reset, and locks again with the password in force.
func recoverKey(_ context.Context, in unlockRequest) (keyReply, error) {
	if err := checkAddress(in.Address); err != nil {
		return keyReply{}, err
	}
	keysLock.Lock()
	defer keysLock.Unlock()
	locks, err := readLocks(in.Address)
	if err != nil {
		return keyReply{}, err
	}
	key, ok := openLock(locks, "recovery", strings.ToLower(strings.NewReplacer(" ", "", "-", "").Replace(in.Secret)))
	if !ok {
		key, ok = openLock(locks, "former", in.Secret)
	}
	if !ok {
		return keyReply{}, userError("wrong secret")
	}
	if locks["main"], err = lock(key, in.Password, true); err != nil {
		return keyReply{}, err
	}
	delete(locks, "former")
	return keyReply{key}, writeLocks(in.Address, locks)
}

// setAside puts the unreadable mailbox and its locks out of the way: should
// the recovery key be found one day, they are still there.
func setAside(ctx context.Context, address string) error {
	_, _ = run(ctx, "", "doveadm", "kick", address)
	local, domain, _ := strings.Cut(address, "@")
	home := filepath.Join(mailDir, domain, local)
	aside := filepath.Join(mailDir, ".locked", fmt.Sprintf("%s-%d", address, time.Now().Unix()))
	if err := os.MkdirAll(filepath.Dir(aside), 0o700); err != nil {
		return err
	}
	if err := os.Rename(home, aside); err != nil && !os.IsNotExist(err) {
		return err
	}
	if locks, err := os.ReadFile(filepath.Join(keysDirectory, address)); err == nil {
		if err := os.WriteFile(filepath.Join(aside, "locks"), locks, 0o600); err != nil {
			return err
		}
	}
	if err := os.Mkdir(home, 0o700); err != nil {
		return err
	}
	info, err := os.Stat(aside)
	if err != nil {
		return err
	}
	owner, ok := info.Sys().(*syscall.Stat_t)
	if !ok {
		return errors.New("unknown owner")
	}
	if err := os.Chown(home, int(owner.Uid), int(owner.Gid)); err != nil {
		return err
	}
	// The user's rules say nothing of the messages: they stay in force.
	for _, name := range []string{"sieve", ".dovecot.sieve", ".dovecot.svbin"} {
		if err := os.Rename(filepath.Join(aside, name), filepath.Join(home, name)); err != nil && !os.IsNotExist(err) {
			return err
		}
	}
	return nil
}

// restartKeys gives up the messages that cannot be opened, for new ones to be
// readable.
func restartKeys(ctx context.Context, in keyRequest) (keyReply, error) {
	if err := checkAddress(in.Address); err != nil {
		return keyReply{}, err
	}
	if err := setAside(ctx, in.Address); err != nil {
		return keyReply{}, err
	}
	key, err := initKeys(ctx, in.Address, in.Password)
	if err == nil {
		// Application passwords hold the lost key: they would read nothing.
		err = changeApps(in.Address, func(string) string { return "" })
	}
	return keyReply{key}, err
}

// setRecovery makes a new recovery key, shown once to the user.
func setRecovery(_ context.Context, in keyRequest) (keyReply, error) {
	if err := checkAddress(in.Address); err != nil {
		return keyReply{}, err
	}
	if !keyPattern(in.Key) {
		return keyReply{}, userError("locked")
	}
	keysLock.Lock()
	defer keysLock.Unlock()
	locks, err := readLocks(in.Address)
	if err != nil {
		return keyReply{}, err
	}
	const alphabet = "abcdefghjkmnpqrstuvwxyz23456789"
	var phrase strings.Builder
	for _, b := range randomBytes(64) {
		// Without the bytes that would favour some letters.
		if int(b) < 256-256%len(alphabet) && phrase.Len() < 32 {
			phrase.WriteByte(alphabet[int(b)%len(alphabet)])
		}
	}
	if phrase.Len() < 32 {
		return keyReply{}, errors.New("not enough randomness")
	}
	if locks["recovery"], err = lock(in.Key, phrase.String(), false); err != nil {
		return keyReply{}, err
	}
	return keyReply{phrase.String()}, writeLocks(in.Address, locks)
}

// dropRecovery forgets the recovery key, for its owner.
func dropRecovery(_ context.Context, in keyRequest) (empty, error) {
	if err := checkAddress(in.Address); err != nil {
		return empty{}, err
	}
	if !keyPattern(in.Key) {
		return empty{}, errLocked
	}
	keysLock.Lock()
	defer keysLock.Unlock()
	locks, err := readLocks(in.Address)
	if err != nil {
		return empty{}, err
	}
	delete(locks, "recovery")
	return empty{}, writeLocks(in.Address, locks)
}

// relock follows a change of password by someone who has the mail key.
func relock(address, key, password string) error {
	keysLock.Lock()
	defer keysLock.Unlock()
	locks, err := readLocks(address)
	if os.IsNotExist(err) {
		return nil
	}
	if err != nil {
		return err
	}
	if locks["main"], err = lock(key, password, true); err != nil {
		return err
	}
	delete(locks, "former")
	return writeLocks(address, locks)
}

// retire follows a password set by someone else: the former one must not sign
// in any more, but still lets its owner open the messages.
func retire(address string) error {
	keysLock.Lock()
	defer keysLock.Unlock()
	locks, err := readLocks(address)
	if os.IsNotExist(err) {
		return nil
	}
	if err != nil {
		return err
	}
	if locks["main"] != "" {
		locks["former"] = locks["main"]
		delete(locks, "main")
	}
	return writeLocks(address, locks)
}

func hasKeys(address string) bool {
	_, err := os.Stat(filepath.Join(keysDirectory, address))
	return err == nil
}

// keysCommand is for mailbox-user: "keys init ADDRESS", password on stdin.
func keysCommand(args []string) error {
	if len(args) != 2 || args[0] != "init" && args[0] != "retire" {
		return errors.New("usage: mailbox-agent keys init|retire ADDRESS")
	}
	if err := checkAddress(args[1]); err != nil {
		return err
	}
	if args[0] == "retire" {
		return retire(args[1])
	}
	input, err := io.ReadAll(io.LimitReader(os.Stdin, 4096))
	if err != nil {
		return err
	}
	_, err = initKeys(context.Background(), args[1], strings.SplitN(string(input), "\n", 2)[0])
	return err
}
