package main

import (
	"context"
	"encoding/json"
	"fmt"
	"log/slog"
	"os"
	"path/filepath"
	"regexp"
	"strconv"
	"strings"
	"sync"
	"syscall"
	"time"
)

const (
	stateDir   = "/var/lib/mailbox"
	mailDir    = "/var/mail/vhosts"
	vmail      = 5000
	maxScript  = 128 << 10
	maxBlocked = 10000
)

// writeFile replaces a file in one step: readers never see half of it.
func writeFile(path string, content []byte, mode os.FileMode) error {
	tmp, err := os.CreateTemp(filepath.Dir(path), ".new-*")
	if err != nil {
		return err
	}
	defer os.Remove(tmp.Name())
	if _, err = tmp.Write(content); err == nil {
		err = tmp.Chmod(mode)
	}
	if e := tmp.Close(); err == nil {
		err = e
	}
	if err != nil {
		return err
	}
	return os.Rename(tmp.Name(), path)
}

// ---- Status ------------------------------------------------------------------

type disk struct {
	Free  uint64 `json:"free"`
	Total uint64 `json:"total"`
}

type status struct {
	Postfix     string  `json:"postfix"`
	Dovecot     string  `json:"dovecot"`
	Rspamd      string  `json:"rspamd"`
	Queue       int     `json:"queue"`
	Stored      int64   `json:"stored"`
	OnDisk      int64   `json:"on_disk"`
	Disk        disk    `json:"disk"`
	Outbound    bool    `json:"outbound"`
	Locked      bool    `json:"outbound_locked"`
	Certificate string  `json:"certificate"`
	Uptime      string  `json:"uptime"`
	DKIM        *string `json:"dkim"`
}

func getStatus(ctx context.Context, _ empty) (status, error) {
	text := func(name string, args ...string) string {
		out, _ := run(ctx, "", name, args...)
		return strings.TrimSpace(out)
	}
	s := status{
		Postfix:  text("postconf", "-h", "mail_version"),
		Dovecot:  strings.SplitN(text("dovecot", "--version"), " ", 2)[0],
		Rspamd:   strings.TrimPrefix(strings.SplitN(text("rspamd", "--version"), "\n", 2)[0], "Rspamd daemon version "),
		Outbound: loadSettings().Outbound && os.Getenv("MAIL_OUTBOUND") == "yes",
		Locked:   os.Getenv("MAIL_OUTBOUND") != "yes",
	}
	s.Stored, s.OnDisk = storage.get()
	for line := range strings.Lines(text("postqueue", "-j")) {
		if strings.HasPrefix(line, "{") {
			s.Queue++
		}
	}
	var fs syscall.Statfs_t
	if syscall.Statfs(mailDir, &fs) == nil {
		s.Disk = disk{fs.Bavail * uint64(fs.Bsize), fs.Blocks * uint64(fs.Bsize)}
	}
	s.Certificate = strings.TrimPrefix(text("openssl", "x509", "-enddate", "-noout", "-in", "/etc/mail-tls/fullchain.pem"), "notAfter=")
	if info, err := os.Stat("/var/spool/postfix/pid/master.pid"); err == nil {
		s.Uptime = info.ModTime().UTC().Format("2006-01-02 15:04 UTC")
	}
	s.DKIM = dkimRecord()
	return s, nil
}

// measure is what messages weigh, and what they take compressed. Counting
// millions of files takes a while: done now and then, in the background.
type measure struct {
	sync.Mutex
	stored, onDisk int64
}

var (
	storage    measure
	sizeInName = regexp.MustCompile(`,S=(\d+)`)
)

func (m *measure) get() (int64, int64) {
	m.Lock()
	defer m.Unlock()
	return m.stored, m.onDisk
}

func (m *measure) update() {
	var stored, onDisk int64
	_ = filepath.WalkDir(mailDir, func(path string, d os.DirEntry, err error) error {
		if err != nil || !d.Type().IsRegular() {
			return nil
		}
		dir := filepath.Base(filepath.Dir(path))
		if dir != "cur" && dir != "new" {
			return nil
		}
		info, err := d.Info()
		if err != nil {
			return nil
		}
		onDisk += info.Size()
		if f := sizeInName.FindStringSubmatch(d.Name()); f != nil {
			n, _ := strconv.ParseInt(f[1], 10, 64)
			stored += n
		} else {
			stored += info.Size()
		}
		return nil
	})
	m.Lock()
	m.stored, m.onDisk = stored, onDisk
	m.Unlock()
}

// every measures at start, then every six hours.
func (m *measure) every(ctx context.Context) {
	for {
		m.update()
		select {
		case <-ctx.Done():
			return
		case <-time.After(6 * time.Hour):
		}
	}
}

var quoted = regexp.MustCompile(`"([^"]*)"`)

// dkimRecord joins the quoted pieces rspamadm wrote for a zone file.
func dkimRecord() *string {
	raw, err := os.ReadFile(filepath.Join(stateDir, "dkim", os.Getenv("MAIL_DOMAIN")+".mail.txt"))
	if err != nil {
		return nil
	}
	var b strings.Builder
	for _, m := range quoted.FindAllSubmatch(raw, -1) {
		b.Write(m[1])
	}
	record := strings.TrimSpace(b.String())
	return &record
}

// ---- Sieve --------------------------------------------------------------------

type sieveScript struct {
	Address string `json:"address"`
	Script  string `json:"script"`
}

// putSieve installs a user's rules. They are compiled first: a script with a
// mistake never replaces a working one.
func putSieve(ctx context.Context, in sieveScript) (empty, error) {
	if err := checkAddress(in.Address); err != nil {
		return empty{}, err
	}
	if len(in.Script) > maxScript {
		return empty{}, userError("These rules are too long.")
	}
	local, domain, _ := strings.Cut(in.Address, "@")
	root, err := os.OpenRoot(mailDir)
	if err != nil {
		return empty{}, err
	}
	defer root.Close()
	home := filepath.Join(domain, local)
	for _, dir := range []string{domain, home, filepath.Join(home, "sieve")} {
		if err := root.Mkdir(dir, 0o700); err != nil && !os.IsExist(err) {
			return empty{}, err
		}
		if err := os.Lchown(filepath.Join(mailDir, dir), vmail, vmail); err != nil {
			return empty{}, err
		}
	}
	check, err := os.CreateTemp("", "rules-*.sieve")
	if err != nil {
		return empty{}, err
	}
	defer os.Remove(check.Name())
	defer os.Remove(strings.TrimSuffix(check.Name(), ".sieve") + ".svbin")
	if _, err := check.WriteString(in.Script); err != nil {
		return empty{}, err
	}
	if err := check.Close(); err != nil {
		return empty{}, err
	}
	if _, err := run(ctx, "", "sievec", check.Name()); err != nil {
		slog.Error("rules refused", "address", in.Address, "error", err)
		return empty{}, userError("The mail server refused these rules.")
	}

	dir := filepath.Join(mailDir, home)
	script := filepath.Join(dir, "sieve", "mailbox.sieve")
	if err := writeFile(script, []byte(in.Script), 0o600); err != nil {
		return empty{}, err
	}
	if err := os.Lchown(script, vmail, vmail); err != nil {
		return empty{}, err
	}
	link := filepath.Join(dir, ".dovecot.sieve")
	if err := os.Remove(link); err != nil && !os.IsNotExist(err) {
		return empty{}, err
	}
	if err := os.Symlink("sieve/mailbox.sieve", link); err != nil {
		return empty{}, err
	}
	return empty{}, os.Lchown(link, vmail, vmail)
}

// ---- Block list ------------------------------------------------------------------

type blocked struct {
	Pattern string `json:"pattern"`
	Action  string `json:"action"`
}

type blocklist struct {
	Entries []blocked `json:"entries"`
}

var blockedPattern = regexp.MustCompile(`^([a-z0-9.!#$%&'*+/=?^_{|}~-]{1,64})?@[a-z0-9]([a-z0-9.-]{0,251}[a-z0-9])?$`)

var blockActions = map[string]string{
	"reject":  "REJECT Blocked by the administrator of this server",
	"discard": "DISCARD",
	"junk":    "PREPEND X-Mailbox-Blocked: yes",
}

// blocklistMap writes the list as a Postfix access table. Postfix knows a
// whole domain by its bare name.
func blocklistMap(entries []blocked) (string, error) {
	if len(entries) > maxBlocked {
		return "", userError("This block list is too long.")
	}
	var b strings.Builder
	b.WriteString("# Written by the mail server agent.\n")
	for _, e := range entries {
		action, ok := blockActions[e.Action]
		if !ok || !blockedPattern.MatchString(e.Pattern) {
			return "", userError("The block list holds an invalid entry.")
		}
		fmt.Fprintf(&b, "%s %s\n", strings.TrimPrefix(e.Pattern, "@"), action)
	}
	return b.String(), nil
}

func putBlocklist(ctx context.Context, in blocklist) (empty, error) {
	table, err := blocklistMap(in.Entries)
	if err != nil {
		return empty{}, err
	}
	if err := writeFile(filepath.Join(stateDir, "sender_blocklist"), []byte(table), 0o644); err != nil {
		return empty{}, err
	}
	_, err = run(ctx, "", "postfix", "reload")
	return empty{}, err
}

// ---- Settings ------------------------------------------------------------------------

type settings struct {
	MessageSizeMB  int    `json:"message_size_limit_mb"`
	Outbound       bool   `json:"outbound"`
	RelayHost      string `json:"relay_host"`
	RecipientLimit int    `json:"recipient_limit"`
	HourlyLimit    int    `json:"hourly_limit"`
	Greylisting    bool   `json:"greylisting"`
	SpamThreshold  int    `json:"spam_threshold"`
}

var settingsFile = filepath.Join(stateDir, "settings.json")

func loadSettings() settings {
	s := settings{MessageSizeMB: 25, Outbound: true, RecipientLimit: 100, HourlyLimit: 300, SpamThreshold: 6}
	if raw, err := os.ReadFile(settingsFile); err == nil {
		_ = json.Unmarshal(raw, &s)
	}
	return s
}

var relayPattern = regexp.MustCompile(`^(\[[a-z0-9.-]+\]|[a-z0-9][a-z0-9.-]*)?(:\d{1,5})?$`)

func (s settings) check() error {
	in := func(v, low, high int) bool { return v >= low && v <= high }
	if !in(s.MessageSizeMB, 1, 200) || !in(s.RecipientLimit, 1, 10000) || !in(s.HourlyLimit, 1, 100000) || !in(s.SpamThreshold, 1, 30) || !relayPattern.MatchString(s.RelayHost) {
		return userError("These settings are not possible.")
	}
	return nil
}

// rspamd configuration of the settings, by file of /etc/rspamd/local.d.
func (s settings) rspamd() map[string]string {
	greylist := "null"
	if s.Greylisting {
		greylist = fmt.Sprint(max(1, s.SpamThreshold-2))
	}
	return map[string]string{
		"actions.conf":  fmt.Sprintf("reject = %d;\nadd_header = %d;\ngreylist = %s;\n", s.SpamThreshold+9, s.SpamThreshold, greylist),
		"greylist.conf": fmt.Sprintf("enabled = %t;\n", s.Greylisting),
		// Per signed-in sender: limits the damage of a stolen password.
		"ratelimit.conf": fmt.Sprintf("rates {\n  user = {\n    bucket = { burst = %d; rate = \"%d / 1h\"; }\n  }\n}\n", s.HourlyLimit, s.HourlyLimit),
	}
}

func (s settings) apply(ctx context.Context, reload bool) error {
	if err := s.check(); err != nil {
		return err
	}
	transport := "default_transport = error:mail to other domains is turned off"
	if s.Outbound && os.Getenv("MAIL_OUTBOUND") == "yes" {
		transport = "default_transport = smtp"
	}
	if _, err := run(ctx, "", "postconf", "-e",
		fmt.Sprintf("message_size_limit = %d", s.MessageSizeMB*1024*1024*4/3+65536), // base64 grows attachments
		fmt.Sprintf("smtpd_recipient_limit = %d", s.RecipientLimit),
		"relayhost = "+s.RelayHost,
		transport,
	); err != nil {
		return err
	}
	for name, content := range s.rspamd() {
		if err := writeFile(filepath.Join("/etc/rspamd/local.d", name), []byte(content), 0o644); err != nil {
			return err
		}
	}
	if !reload {
		return nil
	}
	if _, err := run(ctx, "", "postfix", "reload"); err != nil {
		return err
	}
	// Rspamd reads its configuration again on SIGHUP.
	_, err := run(ctx, "", "pkill", "-HUP", "-o", "rspamd")
	return err
}

func putSettings(ctx context.Context, in settings) (empty, error) {
	if err := in.check(); err != nil {
		return empty{}, err
	}
	raw, err := json.Marshal(in)
	if err != nil {
		return empty{}, err
	}
	if err := writeFile(settingsFile, raw, 0o600); err != nil {
		return empty{}, err
	}
	return empty{}, in.apply(ctx, true)
}
