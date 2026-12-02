// Mail server agent of Mailbox.
//
// A small HTTP API, on the loopback interface, through which the web
// application manages the mail server: accounts, Sieve rules, block list and
// settings. It offers named operations only, checks every value, and runs
// programs without a shell. All requests carry a shared secret.
//
//	mailbox-agent serve   answer requests (MAILBOX_AGENT_TOKEN, MAIL_DOMAIN)
//	mailbox-agent apply   write the saved settings to Postfix and Rspamd
package main

import (
	"context"
	"crypto/sha256"
	"crypto/subtle"
	"encoding/json"
	"errors"
	"fmt"
	"log/slog"
	"net/http"
	"os"
	"os/signal"
	"syscall"
	"time"
)

const listen = "127.0.0.1:8025"

func main() {
	if len(os.Args) == 2 && os.Args[1] == "apply" {
		if err := loadSettings().apply(context.Background(), false); err != nil {
			slog.Error("settings not applied", "error", err)
			os.Exit(1)
		}
		return
	}
	if len(os.Args) > 2 && os.Args[1] == "keys" {
		if err := keysCommand(os.Args[2:]); err != nil {
			slog.Error("keys not made", "error", err)
			os.Exit(1)
		}
		return
	}
	if len(os.Args) != 2 || os.Args[1] != "serve" {
		fmt.Fprintln(os.Stderr, "usage: mailbox-agent serve|apply")
		os.Exit(2)
	}
	token := os.Getenv("MAILBOX_AGENT_TOKEN")
	if len(token) < 32 {
		slog.Error("MAILBOX_AGENT_TOKEN needs at least 32 characters")
		os.Exit(1)
	}

	server := &http.Server{
		Addr:              listen,
		Handler:           authenticate(token, routes()),
		ReadHeaderTimeout: 5 * time.Second,
		ReadTimeout:       15 * time.Second,
		WriteTimeout:      60 * time.Second,
		MaxHeaderBytes:    16 << 10,
	}
	ctx, stop := signal.NotifyContext(context.Background(), syscall.SIGTERM, syscall.SIGINT)
	defer stop()
	go func() {
		<-ctx.Done()
		shutdown, cancel := context.WithTimeout(context.Background(), 5*time.Second)
		defer cancel()
		_ = server.Shutdown(shutdown)
	}()
	go storage.every(ctx)
	slog.Info("mail server agent ready", "address", listen)
	if err := server.ListenAndServe(); !errors.Is(err, http.ErrServerClosed) {
		slog.Error("agent stopped", "error", err)
		os.Exit(1)
	}
}

func routes() http.Handler {
	mux := http.NewServeMux()
	mux.Handle("GET /status", handle(getStatus))
	mux.Handle("POST /accounts/list", handle(listAccounts))
	mux.Handle("POST /accounts", handle(createAccount))
	mux.Handle("POST /accounts/password", handle(setPassword))
	mux.Handle("POST /accounts/enabled", handle(setEnabled))
	mux.Handle("POST /accounts/suspended", handle(suspended))
	mux.Handle("POST /accounts/quota", handle(setQuota))
	mux.Handle("POST /accounts/delete", handle(deleteAccount))
	mux.Handle("POST /aliases", handle(createAlias))
	mux.Handle("POST /aliases/delete", handle(deleteAlias))
	mux.Handle("POST /app-passwords", handle(createApp))
	mux.Handle("POST /app-passwords/delete", handle(deleteApp))
	mux.Handle("POST /keys/open", handle(openKey))
	mux.Handle("POST /keys/recover", handle(recoverKey))
	mux.Handle("POST /keys/restart", handle(restartKeys))
	mux.Handle("POST /keys/recovery", handle(setRecovery))
	mux.Handle("POST /keys/recovery/delete", handle(dropRecovery))
	mux.Handle("POST /notices", handle(sendNotice))
	mux.Handle("POST /messages", handleUpTo(24<<20, sendScheduled))
	mux.Handle("PUT /sieve", handle(putSieve))
	mux.Handle("PUT /blocklist", handle(putBlocklist))
	mux.Handle("PUT /settings", handle(putSettings))
	return mux
}

// authenticate compares digests, so neither the content nor the length of
// the secret shows in the time it takes.
func authenticate(token string, next http.Handler) http.Handler {
	want := sha256.Sum256([]byte("Bearer " + token))
	return http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		got := sha256.Sum256([]byte(r.Header.Get("Authorization")))
		if subtle.ConstantTimeCompare(got[:], want[:]) != 1 {
			reply(w, http.StatusUnauthorized, map[string]string{"error": "Wrong agent token."})
			return
		}
		next.ServeHTTP(w, r)
	})
}

// userError is a message meant for the administrator.
type userError string

func (e userError) Error() string { return string(e) }

type empty struct{}

func handle[In, Out any](f func(context.Context, In) (Out, error)) http.Handler {
	return handleUpTo(256<<10, f)
}

// handleUpTo takes requests of at most this many bytes.
func handleUpTo[In, Out any](limit int64, f func(context.Context, In) (Out, error)) http.Handler {
	return http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		var in In
		if r.Method != http.MethodGet {
			d := json.NewDecoder(http.MaxBytesReader(w, r.Body, limit))
			d.DisallowUnknownFields()
			if err := d.Decode(&in); err != nil {
				reply(w, http.StatusBadRequest, map[string]string{"error": "Malformed request."})
				return
			}
		}
		ctx, cancel := context.WithTimeout(r.Context(), 45*time.Second)
		defer cancel()
		out, err := f(ctx, in)
		var known userError
		switch {
		case errors.As(err, &known):
			reply(w, http.StatusUnprocessableEntity, map[string]string{"error": known.Error()})
		case err != nil:
			slog.Error("operation failed", "path", r.URL.Path, "error", err)
			reply(w, http.StatusInternalServerError, map[string]string{"error": "The mail server could not do this; see its logs."})
		default:
			reply(w, http.StatusOK, out)
		}
	})
}

func reply(w http.ResponseWriter, status int, body any) {
	w.Header().Set("Content-Type", "application/json")
	w.WriteHeader(status)
	_ = json.NewEncoder(w).Encode(body)
}
