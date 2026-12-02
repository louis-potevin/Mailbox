package main

import (
	"bufio"
	"context"
	"crypto/subtle"
	"encoding/base64"
	"os"
	"strings"

	"golang.org/x/crypto/argon2"
)

type suspendedQuery struct {
	Address  string `json:"address"`
	Password string `json:"password"`
}

type suspendedAnswer struct {
	Suspended bool `json:"suspended"`
}

// suspended tells whether a refused sign-in comes from a disabled account.
// It answers yes only to someone who gives the right password, so that the
// state of an account is not told to whoever types its address.
func suspended(_ context.Context, in suspendedQuery) (suspendedAnswer, error) {
	address := strings.ToLower(strings.TrimSpace(in.Address))
	if checkAddress(address) != nil || !hasLine("/var/lib/mailbox/denied", address+":") {
		return suspendedAnswer{}, nil
	}
	hash := ""
	if f, err := os.Open("/var/lib/mailbox/users"); err == nil {
		defer f.Close()
		lines := bufio.NewScanner(f)
		lines.Buffer(make([]byte, 64<<10), 1<<20)
		for lines.Scan() {
			if rest, ok := strings.CutPrefix(lines.Text(), address+":"); ok {
				hash, _, _ = strings.Cut(rest, ":")
				break
			}
		}
	}
	return suspendedAnswer{Suspended: argon2Matches(hash, in.Password)}, nil
}

func hasLine(path, line string) bool {
	data, err := os.ReadFile(path)
	if err != nil {
		return false
	}
	for l := range strings.SplitSeq(string(data), "\n") {
		if l == line {
			return true
		}
	}
	return false
}

// argon2Matches checks a password against "{ARGON2ID}$argon2id$v=19$m=…,t=…,p=…$salt$hash".
func argon2Matches(stored, password string) bool {
	parts := strings.Split(strings.TrimPrefix(stored, "{ARGON2ID}"), "$")
	if len(parts) != 6 || parts[1] != "argon2id" {
		return false
	}
	var m, t uint32
	var p uint8
	for field := range strings.SplitSeq(parts[3], ",") {
		key, value, _ := strings.Cut(field, "=")
		n := uint64(0)
		for _, c := range value {
			if c < '0' || c > '9' || n > 1<<32 {
				return false
			}
			n = n*10 + uint64(c-'0')
		}
		switch key {
		case "m":
			m = uint32(n)
		case "t":
			t = uint32(n)
		case "p":
			p = uint8(n)
		}
	}
	salt, err1 := base64.RawStdEncoding.DecodeString(parts[4])
	want, err2 := base64.RawStdEncoding.DecodeString(parts[5])
	if err1 != nil || err2 != nil || m == 0 || m > 1<<21 || t == 0 || t > 16 || p == 0 || len(want) == 0 {
		return false
	}
	got := argon2.IDKey([]byte(password), salt, t, m, p, uint32(len(want)))
	return subtle.ConstantTimeCompare(got, want) == 1
}
