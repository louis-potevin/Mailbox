package main

import (
	"context"
	"encoding/base64"
	"net/mail"
	"os/exec"
	"strings"
)

// Messages their author asked to send later. The application keeps them
// sealed until then; no password of the account is needed, and the copy in
// Sent is encrypted with the account's public key.

type scheduled struct {
	From       string   `json:"from"`
	Recipients []string `json:"recipients"`
	Raw        string   `json:"raw"`
}

// check returns the message, for an account of this server and real addresses.
func (s scheduled) check() (string, error) {
	if err := checkAddress(s.From); err != nil {
		return "", err
	}
	if len(s.Recipients) == 0 || len(s.Recipients) > 300 {
		return "", userError("This message cannot be sent.")
	}
	for _, to := range s.Recipients {
		parsed, err := mail.ParseAddress(to)
		if err != nil || parsed.Address != to || strings.HasPrefix(to, "-") || strings.ContainsAny(to, " \"<>()\r\n\x00") {
			return "", userError("This address cannot be used.")
		}
	}
	raw, err := base64.StdEncoding.DecodeString(s.Raw)
	if err != nil || len(raw) == 0 {
		return "", userError("This message cannot be sent.")
	}
	return string(raw), nil
}

func sendScheduled(ctx context.Context, in scheduled) (empty, error) {
	raw, err := in.check()
	if err != nil {
		return empty{}, err
	}
	// A closed or suspended account no longer sends.
	if !accountEnabled(ctx, in.From) {
		return empty{}, userError("This account cannot send any more.")
	}
	cmd := exec.CommandContext(ctx, "/usr/sbin/sendmail", append([]string{"-i", "-f", in.From, "--"}, in.Recipients...)...)
	cmd.Stdin = strings.NewReader(raw)
	if err := cmd.Run(); err != nil {
		return empty{}, err
	}
	// Sent already: a copy that fails must not send it again.
	_, _ = run(ctx, raw, "doveadm", "save", "-u", in.From, "-m", "Sent")
	_, _ = run(ctx, "", "doveadm", "flags", "add", "-u", in.From, "\\Seen", "mailbox", "Sent", "unseen")
	return empty{}, nil
}

func accountEnabled(ctx context.Context, address string) bool {
	list, err := run(ctx, "", "mailbox-user", "list")
	if err != nil {
		return false
	}
	for _, a := range parseAccounts(list) {
		if a.Address == address {
			return a.Enabled
		}
	}
	return false
}
