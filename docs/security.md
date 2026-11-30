# Security

## How it is protected

| Risk | Protection |
| --- | --- |
| Stolen database or session files | No passwords: sign-in is checked by IMAP. The password of an open session is encrypted with a key only the browser holds (HttpOnly, SameSite=Strict cookie). |
| Guessed passwords | 5 tries per 15 minutes and address; Argon2id hashes on the server. |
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

- **No two-factor authentication.** It would only be worth having together
  with application passwords, as IMAP apps sign in with the password alone.
- Showing remote images loads them from the reader's browser, which tells the
  sender its address; there is no image proxy.
- Mail is not encrypted at rest; use disk encryption.
- Scheduled sending and snoozing are missing: sending needs the user's
  password, which is deliberately not stored.
- The agent's token gives full control of the accounts: keep the mail and web
  containers on the same host, and the token out of logs and backups.

## Reporting

Please report vulnerabilities privately to the maintainer, not in an issue.
