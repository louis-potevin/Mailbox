package main

import (
	"strings"
	"testing"
)

func TestLocks(t *testing.T) {
	key := strings.Repeat("ab", 32)
	for _, slow := range []bool{true, false} {
		locked, err := lock(key, "a long password", slow)
		if err != nil {
			t.Fatal(err)
		}
		f := strings.Fields(locked)
		if got, err := unlock(f[0], f[1], "a long password", slow); err != nil || got != key {
			t.Fatal(got, err)
		}
		if _, err := unlock(f[0], f[1], "another password", slow); err == nil {
			t.Error("opened with another password")
		}
		again, _ := lock(key, "a long password", slow)
		if again == locked {
			t.Error("the same lock twice")
		}
		if _, err := unlock(f[0], f[1][:len(f[1])-4]+"AAAA", "a long password", slow); err == nil {
			t.Error("a changed lock opened")
		}
	}
	if _, err := unlock("AA", "AA", "x", false); err == nil {
		t.Error("malformed lock opened")
	}
}

func TestKeyPattern(t *testing.T) {
	for key, ok := range map[string]bool{strings.Repeat("0f", 32): true, "": false, strings.Repeat("0f", 31): false, strings.Repeat("zz", 32): false, strings.Repeat("0f", 31) + "\n}": false} {
		if keyPattern(key) != ok {
			t.Errorf("%q", key)
		}
	}
}

func TestFormerPasswordsOnlyRecover(t *testing.T) {
	old, err := lock(strings.Repeat("ab", 32), "ancien-mot-de-passe", true)
	if err != nil {
		t.Fatal(err)
	}
	locks := map[string]string{"former": old}
	if _, ok := openLock(locks, "main", "ancien-mot-de-passe"); ok {
		t.Error("a former password must not sign in")
	}
	if _, ok := openLock(locks, "former", "ancien-mot-de-passe"); !ok {
		t.Error("a former password must open the messages")
	}
}
