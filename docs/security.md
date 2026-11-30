# Security

## How it is protected

| Risk | Protection |
| --- | --- |
| Stolen database or session files | No passwords: sign-in is checked by IMAP. The password of an open session is encrypted with a key only the browser holds (HttpOnly, SameSite=Strict cookie). |
| Guessed or stolen passwords | 5 tries per 15 minutes and address; Argon2id hashes on the server. Two-step verification (application, mail, SMS, recovery codes), with few tries and codes that work once. |
| Mail applications that ignore the second step | Once protected, the mail server only knows a password derived from the account's with a key of the application; mail applications use their own, revocable and limited. |
| A browser left open | Security pages ask for the password again; signed-in browsers can be ended; changes are announced by mail. |
| Stolen API tokens | Narrow scopes, expiry, limits per account. Stored as digests; each token unseals its own random mail server password, so the database opens no mailbox and revoking acts on the mail server. Recognisable form for secret scanners. |
| Malicious applications (OAuth) | PKCE S256, exact redirect addresses, codes used once, rotating refresh tokens with theft detection, tokens bound to a resource, consent that names the real site. Client documents are fetched without redirects and never from private networks. |
| Prompt injection (MCP) | Scopes chosen by the user, drafts before sending, `dry_run` by default on mass actions, tools that say messages are data. It cannot be excluded: see the documentation. |
| Spam accounts | Registration closed by default; invitations; limits per network; reserved and retired addresses. |
| Hostile HTML mail | Allow-list sanitizer, then a sandboxed frame without scripts, on its own URL with its own policy. Remote images only when asked. |
| Injected scripts (XSS) | Strict Content Security Policy with nonces, no inline code or styles, escaped templates. |
| Forged requests (CSRF) | Origin check and double-submitted token on every change. |
| IMAP, Sieve, Postfix injection | Values travel as quoted strings or literals; Sieve strings and Postfix tables are built from checked values (unit tests). |
| Hostile attachments | Served as downloads; only images and PDF open, sandboxed and `nosniff`. |
| Spoofed senders | SPF, DKIM, DMARC by Rspamd; the result is shown, and headers claiming one are removed. |
| Stolen account used for spam | Hourly limits in the web application and per sender in Rspamd; the sender must match the login. |
| Compromised web application | Read-only container, no capabilities, unprivileged user. The agent only offers named, validated operations. |
| Open relay | Nobody is trusted by address, not even localhost. |
| Leftovers of a deleted account | Its mail, settings, contacts and rules are erased. |

## Known limits

- Until the user presses **Protect mail applications**, the second step only
  guards the web application: IMAP and SMTP still accept the password alone.
- With an external provider (no agent), two-step verification only guards the
  web application, and there are no application passwords nor API.
- `APP_SECRET` protects second-step secrets, derived passwords and tokens. Back
  it up: without it, protected accounts need a new password from an
  administrator (`mailbox-user passwd`), and tokens must be created again.
- Passkeys are not supported yet.
- Codes by SMS depend on the phone network and can be hijacked.
- Showing remote images loads them from the reader's browser, which tells the
  sender its address; there is no image proxy.
- Mail is not encrypted at rest; use disk encryption.
- Scheduled sending and snoozing are missing: sending needs the user's
  password, which is deliberately not stored.
- The agent's token gives full control of the accounts: keep the mail and web
  containers on the same host, and the token out of logs and backups.

## Reporting

Please report vulnerabilities privately to the maintainer, not in an issue.
