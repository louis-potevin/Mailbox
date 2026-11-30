package main

import (
	"bytes"
	"context"
	"fmt"
	"os"
	"os/exec"
	"path/filepath"
	"regexp"
	"strconv"
	"strings"
	"sync"
)

var addressPattern = regexp.MustCompile(`^[a-z0-9]([a-z0-9._+-]{0,62}[a-z0-9])?@[a-z0-9]([a-z0-9.-]{0,251}[a-z0-9])?$`)

// checkAddress accepts the instance's own addresses only.
func checkAddress(a string) error {
	if !addressPattern.MatchString(a) || strings.Contains(a, "..") || !strings.HasSuffix(a, "@"+os.Getenv("MAIL_DOMAIN")) {
		return userError("This address cannot be used.")
	}
	return nil
}

// run starts a program directly (no shell) and returns what it printed.
func run(ctx context.Context, stdin, name string, args ...string) (string, error) {
	cmd := exec.CommandContext(ctx, name, args...)
	cmd.Stdin = strings.NewReader(stdin)
	var out, errs bytes.Buffer
	cmd.Stdout, cmd.Stderr = &out, &errs
	if err := cmd.Run(); err != nil {
		return "", fmt.Errorf("%s: %w: %s", filepath.Base(name), err, strings.TrimSpace(errs.String()))
	}
	return out.String(), nil
}

type account struct {
	Address  string `json:"address"`
	Enabled  bool   `json:"enabled"`
	Usage    int64  `json:"usage"`
	Messages int64  `json:"messages"`
	Quota    int64  `json:"quota"`
}

type accountList struct {
	Accounts []account `json:"accounts"`
	Total    int       `json:"total"`
	Disabled int       `json:"disabled"`
}

func parseAccounts(list string) []account {
	accounts := []account{}
	for line := range strings.Lines(list) {
		f := strings.Fields(line)
		if len(f) != 3 {
			continue
		}
		quota, _ := strconv.ParseInt(f[2], 10, 64)
		accounts = append(accounts, account{Address: f[0], Enabled: f[1] == "enabled", Quota: quota})
	}
	return accounts
}

type accountQuery struct {
	Search string `json:"search"`
	Offset int    `json:"offset"`
	Limit  int    `json:"limit"`
}

// listAccounts gives one page, and measures only its mailboxes: measuring
// tens of thousands would take minutes.
func listAccounts(ctx context.Context, in accountQuery) (accountList, error) {
	out, err := run(ctx, "", "mailbox-user", "list")
	if err != nil {
		return accountList{}, err
	}
	found := []account{}
	disabled := 0
	for _, a := range parseAccounts(out) {
		if in.Search == "" || strings.Contains(a.Address, strings.ToLower(in.Search)) {
			found = append(found, a)
			if !a.Enabled {
				disabled++
			}
		}
	}
	list := accountList{Total: len(found), Disabled: disabled}
	start := min(max(in.Offset, 0), len(found))
	accounts := found[start:min(start+min(max(in.Limit, 0), 200), len(found))]
	var wg sync.WaitGroup
	slots := make(chan empty, 8)
	for i := range accounts {
		wg.Add(1)
		go func() {
			defer wg.Done()
			slots <- empty{}
			defer func() { <-slots }()
			accounts[i].Messages, accounts[i].Usage = usage(ctx, accounts[i].Address)
		}()
	}
	wg.Wait()
	list.Accounts = accounts
	return list, nil
}

var statusPattern = regexp.MustCompile(`messages=(\d+) vsize=(\d+)`)

// usage of a mailbox; zero when it has never been opened.
func usage(ctx context.Context, address string) (messages, bytes int64) {
	out, err := run(ctx, "", "doveadm", "-f", "flow", "mailbox", "status", "-u", address, "messages vsize", "*")
	if err != nil {
		return 0, 0
	}
	for _, m := range statusPattern.FindAllStringSubmatch(out, -1) {
		n, _ := strconv.ParseInt(m[1], 10, 64)
		v, _ := strconv.ParseInt(m[2], 10, 64)
		messages, bytes = messages+n, bytes+v
	}
	return messages, bytes
}

func accountCommand(ctx context.Context, stdin, command, address string, args ...string) (empty, error) {
	if err := checkAddress(address); err != nil {
		return empty{}, err
	}
	_, err := run(ctx, stdin, "mailbox-user", append([]string{command, address}, args...)...)
	if err != nil {
		// The script's own checks are written for people.
		for _, known := range []string{"already exists", "does not exist"} {
			if strings.Contains(err.Error(), known) {
				return empty{}, userError("This account " + known + ".")
			}
		}
	}
	return empty{}, err
}

func checkPassword(p string) error {
	if len(p) < 12 || len(p) > 1024 || strings.ContainsAny(p, "\r\n\x00") {
		return userError("Passwords need at least 12 characters.")
	}
	return nil
}

func checkQuota(mb int64) error {
	if mb < 0 || mb > 1<<20 {
		return userError("This quota is not possible.")
	}
	return nil
}

type newAccount struct {
	Address  string `json:"address"`
	Password string `json:"password"`
	QuotaMB  int64  `json:"quota_mb"`
}

func createAccount(ctx context.Context, in newAccount) (empty, error) {
	if err := checkPassword(in.Password); err != nil {
		return empty{}, err
	}
	if err := checkQuota(in.QuotaMB); err != nil {
		return empty{}, err
	}
	return accountCommand(ctx, in.Password+"\n", "add", in.Address, strconv.FormatInt(in.QuotaMB, 10))
}

type passwordChange struct {
	Address  string `json:"address"`
	Password string `json:"password"`
	// The mail key, when the account's owner changes it: the messages stay
	// open. Without it (an administrator), they are locked.
	Key string `json:"key"`
}

func setPassword(ctx context.Context, in passwordChange) (empty, error) {
	if err := checkPassword(in.Password); err != nil {
		return empty{}, err
	}
	if in.Key != "" {
		if err := checkAddress(in.Address); err != nil {
			return empty{}, err
		}
		if !keyPattern(in.Key) {
			return empty{}, errLocked
		}
	}
	if _, err := accountCommand(ctx, in.Password+"\n", "passwd", in.Address); err != nil || in.Key == "" {
		return empty{}, err
	}
	// The owner changed it: the new one opens the messages.
	return empty{}, relock(in.Address, in.Key, in.Password)
}

type enabledChange struct {
	Address string `json:"address"`
	Enabled bool   `json:"enabled"`
}

func setEnabled(ctx context.Context, in enabledChange) (empty, error) {
	if in.Enabled {
		return accountCommand(ctx, "", "enable", in.Address)
	}
	return accountCommand(ctx, "", "disable", in.Address)
}

type quotaChange struct {
	Address string `json:"address"`
	QuotaMB int64  `json:"quota_mb"`
}

func setQuota(ctx context.Context, in quotaChange) (empty, error) {
	if err := checkQuota(in.QuotaMB); err != nil {
		return empty{}, err
	}
	return accountCommand(ctx, "", "quota", in.Address, strconv.FormatInt(in.QuotaMB, 10))
}

type addressOnly struct {
	Address string `json:"address"`
}

func deleteAccount(ctx context.Context, in addressOnly) (empty, error) {
	out, err := accountCommand(ctx, "", "purge", in.Address)
	if err == nil {
		err = changeApps(in.Address, func(string) string { return "" })
	}
	return out, err
}
