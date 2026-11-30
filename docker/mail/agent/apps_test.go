package main

import (
	"strings"
	"testing"
	"time"
)

func TestAppPasswords(t *testing.T) {
	t.Setenv("MAIL_DOMAIN", "mail.test")
	good := appPassword{"alice@mail.test", "abcdefgh", "imap", strings.Repeat("a", 20), ""}
	line, err := good.line()
	if err != nil || len(strings.Fields(line)) != 5 || strings.Count(line, "\n") != 1 {
		t.Fatal(line, err)
	}
	for _, p := range []appPassword{
		{"alice@other.test", "abcdefgh", "imap", strings.Repeat("a", 20), ""}, {"alice@mail.test", "a b\nx", "imap", strings.Repeat("a", 20), ""},
		{"alice@mail.test", "abcdefgh", "pop", strings.Repeat("a", 20), ""}, {"alice@mail.test", "abcdefgh", "imap", "short", ""},
	} {
		if _, err := p.line(); err == nil {
			t.Errorf("%+v accepted", p)
		}
	}
	content := "aaaaaaaa all h s l\nbbbbbbbb all h s l\n"
	if got := withoutApp(content, "aaaaaaaa"); got != "bbbbbbbb all h s l\n" {
		t.Error(got)
	}
	if got := withoutApp(content, ""); got != "" {
		t.Error(got)
	}
}

func TestNoticesCannotInjectHeaders(t *testing.T) {
	t.Setenv("MAIL_DOMAIN", "mail.test")
	_, _, raw, err := notice{"x@y.example", "Mailbox", "Éà", "Code\n\nBcc: z@z.example"}.message(time.Unix(0, 0))
	if err != nil || strings.Contains(raw, "Bcc") || !strings.Contains(raw, "From: \"Mailbox\" <no-reply@mail.test>") {
		t.Fatal(raw, err)
	}
	for _, n := range []notice{
		{"x@y.example\nBcc: z@z.example", "M", "s", "t"}, {"x@y.example, z@z.example", "M", "s", "t"}, {"-oQ/tmp@y.example", "M", "s", "t"},
		{"x@y.example", "M", "s\nBcc: z@z.example", "t"}, {"x@y.example", "M\nBcc: a@b.c", "s", "t"}, {"", "M", "s", "t"},
	} {
		if _, _, _, err := n.message(time.Unix(0, 0)); err == nil {
			t.Errorf("%+v accepted", n)
		}
	}
}
