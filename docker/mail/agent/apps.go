package main

import (
	"context"
	"crypto/sha256"
	"encoding/base64"
	"fmt"
	"mime"
	"net/mail"
	"os"
	"os/exec"
	"os/user"
	"regexp"
	"strconv"
	"strings"
	"sync"
	"time"
)

// ---- Application passwords -----------------------------------------------------
//
// One line each: "address id usage {SHA256}hash", read by Dovecot through
// dovecot/app-passwords.lua. They are long and random, so a plain digest is
// enough (there is nothing to guess) and keeps every connection fast.

const appPasswordsFile = "/var/lib/mailbox/app-passwords"

var (
	appsLock  sync.Mutex
	idPattern = regexp.MustCompile(`^[a-z0-9]{8,40}$`)
	appUsages = map[string]bool{"all": true, "imap": true, "smtp": true}
)

type appPassword struct {
	Address  string `json:"address"`
	ID       string `json:"id"`
	Usage    string `json:"usage"`
	Password string `json:"password"`
}

func (p appPassword) line() (string, error) {
	if err := checkAddress(p.Address); err != nil {
		return "", err
	}
	if !idPattern.MatchString(p.ID) || !appUsages[p.Usage] {
		return "", userError("This application password cannot be created.")
	}
	if len(p.Password) < 20 || len(p.Password) > 200 || strings.ContainsAny(p.Password, " -\r\n\x00") {
		return "", userError("Application passwords need at least 20 characters.")
	}
	sum := sha256.Sum256([]byte(p.Password))
	return fmt.Sprintf("%s %s %s {SHA256}%s\n", p.Address, p.ID, p.Usage, base64.StdEncoding.EncodeToString(sum[:])), nil
}

// withoutApp drops the lines of one application password, or of all those of
// the address when the id is empty.
func withoutApp(content, address, id string) string {
	var kept strings.Builder
	for line := range strings.Lines(content) {
		f := strings.Fields(line)
		if len(f) != 4 || f[0] == address && (id == "" || f[1] == id) {
			continue
		}
		kept.WriteString(line)
	}
	return kept.String()
}

func writeApps(content string) error {
	if err := writeFile(appPasswordsFile, []byte(content), 0o640); err != nil {
		return err
	}
	group, err := user.LookupGroup("dovecot")
	if err != nil {
		return err
	}
	gid, err := strconv.Atoi(group.Gid)
	if err != nil {
		return err
	}
	return os.Chown(appPasswordsFile, 0, gid)
}

func changeApps(f func(content string) string) error {
	appsLock.Lock()
	defer appsLock.Unlock()
	content, err := os.ReadFile(appPasswordsFile)
	if err != nil && !os.IsNotExist(err) {
		return err
	}
	return writeApps(f(string(content)))
}

func createApp(_ context.Context, in appPassword) (empty, error) {
	line, err := in.line()
	if err != nil {
		return empty{}, err
	}
	return empty{}, changeApps(func(c string) string { return withoutApp(c, in.Address, in.ID) + line })
}

type appReference struct {
	Address string `json:"address"`
	ID      string `json:"id"`
}

func deleteApp(ctx context.Context, in appReference) (empty, error) {
	if err := checkAddress(in.Address); err != nil {
		return empty{}, err
	}
	if in.ID != "" && !idPattern.MatchString(in.ID) {
		return empty{}, userError("Unknown application password.")
	}
	if err := changeApps(func(c string) string { return withoutApp(c, in.Address, in.ID) }); err != nil {
		return empty{}, err
	}
	// Connections opened with it end now.
	_, _ = run(ctx, "", "doveadm", "kick", in.Address)
	return empty{}, nil
}

// ---- Service messages ------------------------------------------------------------
//
// Sign-in codes and security alerts. Always from the same address: this is
// not a way to send as someone.

type notice struct {
	To      string `json:"to"`
	Name    string `json:"name"`
	Subject string `json:"subject"`
	Text    string `json:"text"`
}

func (n notice) message(now time.Time) (from, to, raw string, err error) {
	parsed, e := mail.ParseAddress(n.To)
	if e != nil || parsed.Name != "" || parsed.Address != n.To || strings.HasPrefix(n.To, "-") || strings.ContainsAny(n.To, " \"<>()\r\n\x00") {
		return "", "", "", userError("This address cannot be used.")
	}
	if strings.ContainsAny(n.Subject+n.Name, "\r\n\x00") || len(n.Subject) > 300 || len(n.Name) > 120 || len(n.Text) > 64<<10 {
		return "", "", "", userError("This message cannot be sent.")
	}
	domain := os.Getenv("MAIL_DOMAIN")
	from = "no-reply@" + domain
	sender := (&mail.Address{Name: n.Name, Address: from}).String()
	body := base64.StdEncoding.EncodeToString([]byte(strings.ReplaceAll(strings.ReplaceAll(n.Text, "\r\n", "\n"), "\n", "\r\n")))
	var b strings.Builder
	fmt.Fprintf(&b, "From: %s\nTo: <%s>\nSubject: %s\nDate: %s\nMessage-ID: <%d.notice@%s>\n", sender, n.To, mime.QEncoding.Encode("utf-8", n.Subject), now.Format(time.RFC1123Z), now.UnixNano(), domain)
	b.WriteString("Auto-Submitted: auto-generated\nMIME-Version: 1.0\nContent-Type: text/plain; charset=utf-8\nContent-Transfer-Encoding: base64\n\n")
	for len(body) > 76 {
		b.WriteString(body[:76] + "\n")
		body = body[76:]
	}
	b.WriteString(body + "\n")
	return from, n.To, b.String(), nil
}

func sendNotice(ctx context.Context, in notice) (empty, error) {
	from, to, raw, err := in.message(time.Now())
	if err != nil {
		return empty{}, err
	}
	cmd := exec.CommandContext(ctx, "/usr/sbin/sendmail", "-i", "-f", from, "--", to)
	cmd.Stdin = strings.NewReader(raw)
	return empty{}, cmd.Run()
}
