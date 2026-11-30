package main

import (
	"net/http"
	"net/http/httptest"
	"strings"
	"testing"
)

func TestAddresses(t *testing.T) {
	t.Setenv("MAIL_DOMAIN", "mail.test")
	for address, ok := range map[string]bool{
		"alice@mail.test": true, "a.b+c@mail.test": true,
		"alice@other.test": false, "Alice@mail.test": false, "../x@mail.test": false, "a..b@mail.test": false,
		"-x@mail.test": false, "a b@mail.test": false, "a\n@mail.test": false, "a:b@mail.test": false, "@mail.test": false,
	} {
		if (checkAddress(address) == nil) != ok {
			t.Errorf("%q: expected ok=%v", address, ok)
		}
	}
}

func TestBlocklistNeverInjectsLines(t *testing.T) {
	table, err := blocklistMap([]blocked{{"@spam.example", "reject"}, {"x@y.example", "junk"}})
	if err != nil || !strings.Contains(table, "\nspam.example REJECT ") || !strings.Contains(table, "\nx@y.example PREPEND ") {
		t.Fatal(table, err)
	}
	for _, e := range []blocked{{"x@y.example\nz@z.example OK", "reject"}, {"x y@z.example", "reject"}, {"@a.example", "OK"}, {"", "reject"}} {
		if _, err := blocklistMap([]blocked{e}); err == nil {
			t.Errorf("%+v accepted", e)
		}
	}
}

func TestSettings(t *testing.T) {
	ok := settings{MessageSizeMB: 25, RecipientLimit: 100, HourlyLimit: 300, SpamThreshold: 6}
	for relay, want := range map[string]bool{"": true, "[smtp.example.org]:587": true, "smtp.example.org": true, "a b": false, "x\ny": false, "$(id)": false} {
		s := ok
		s.RelayHost = relay
		if (s.check() == nil) != want {
			t.Errorf("relay %q: expected %v", relay, want)
		}
	}
	ok.SpamThreshold = 0
	if ok.check() == nil {
		t.Error("threshold 0 accepted")
	}
}

func TestAuthentication(t *testing.T) {
	token := strings.Repeat("s", 40)
	h := authenticate(token, http.HandlerFunc(func(w http.ResponseWriter, _ *http.Request) { w.WriteHeader(204) }))
	for header, want := range map[string]int{"": 401, "Bearer x": 401, "Bearer " + token + "x": 401, token: 401, "Bearer " + token: 204} {
		r := httptest.NewRequest("GET", "/status", nil)
		r.Header.Set("Authorization", header)
		w := httptest.NewRecorder()
		h.ServeHTTP(w, r)
		if w.Code != want {
			t.Errorf("%q: %d, expected %d", header, w.Code, want)
		}
	}
}

func TestParseAccounts(t *testing.T) {
	got := parseAccounts("a@mail.test enabled 0\nb@mail.test disabled 2048\n\nbroken\n")
	if len(got) != 2 || !got[0].Enabled || got[1].Enabled || got[1].Quota != 2048 {
		t.Fatal(got)
	}
}
