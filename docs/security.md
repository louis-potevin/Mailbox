# Security

## How it is protected

| Risk | Protection |
| --- | --- |
| An administrator, or a copy of the disk | Messages encrypted per account (Dovecot mail_crypt, X25519). The private key opens with a random key locked by the password (scrypt), the recovery key, and each session, application, token and passkey. Indexes keep no subject, address or text. |
| Phishing | Passkeys: bound to this site, with the device's own check. The same device secret (WebAuthn PRF) unlocks the messages. |
| Stolen database or session files | No passwords: sign-in is checked by IMAP. The password of an open session is encrypted with a key only the browser holds (HttpOnly, SameSite=Strict cookie). |
| Weak or leaked passwords | At least 12 characters with lowercase, uppercase, digits and symbols; no common word, even written "P@ssw0rd", no keyboard run, no part of the address; an estimate of the guesses needed (zxcvbn, score 3 of 4 at least); no password seen in a data leak (Have I Been Pwned: only the first five characters of its SHA-1 digest leave the server). The rules tick while the password is typed. |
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
| Malware in mail | ClamAV reads every message in and out: each attachment, inside archives and Office documents, the HTML and the pictures, with ClamAV's signatures and those of Sanesecurity and abuse.ch URLhaus (refreshed through the day). Malware and links to malware are refused while the sender is connected; macros, encrypted archives and phishing raise the spam score. When the scanner is down, mail waits (temporary refusal) rather than passing unchecked. |
| Dangerous file types | Programs, scripts, shortcuts, installers and disk images (the list Gmail refuses), also inside archives and behind a double extension, are refused on arrival. |
| Malware recognised later | Attachments are checked again each time they are shown, opened or downloaded, and imported messages too: a file whose signature appeared after it arrived is blocked, never served. |
| Hostile attachments | Served as downloads; pictures, text, PDF (drawn by PDF.js without scripts) and attached messages open in a viewer, sandboxed and `nosniff`. |
| Spoofed senders | SPF, DKIM, DMARC by Rspamd; the result is shown, and headers claiming one are removed. |
| Stolen account used for spam | Hourly limits in the web application and per sender in Rspamd; the sender must match the login. |
| Compromised web application | Read-only container, no capabilities, unprivileged user. The agent only offers named, validated operations. |
| Open relay | Nobody is trusted by address, not even localhost. |
| Leftovers of a deleted account | Its mail, settings, contacts and rules are erased. |
| Plan changed behind a subscriber's back | A change of price or options becomes a new version: accounts keep the one they agreed to until they take the new one. The server checks every confirmation box and the exact terms shown; a higher price is paid before anything changes. |
| Notification used for phishing | Shown as plain text; a link is only a page of this site or an https address, and only administrators can send. |
| Special event banner abused | Planned only by administrators; title and text shown as plain text, link limited to a page of this site or an https address, days and lengths checked on the server (`src/Seasonal/EventForm.php`). The preview lives in the administrator’s session; closing a banner stores only its key in a cookie. |
| Advent calendar gaming | A door opens only on its day in Paris time (server clock, never the device), once per account (unique key on account, year, day). The gift comes from the account’s plan at that moment and is copied as it was. Gifts are checked on save (kinds, limits, a better plan for trials and discounts, at most 18 days offered). Days offered are credited to the Stripe balance only for paying accounts; a discount is a one-time coupon, used only when the payment stays higher than what the account paid before. |

## Known limits

- Until the user presses **Protect mail applications**, the second step only
  guards the web application: IMAP and SMTP still accept the password alone.
- With an external provider (no agent), two-step verification only guards the
  web application, and there are no application passwords nor API.
- `APP_SECRET` protects second-step secrets, derived passwords and tokens. Back
  it up: without it, protected accounts need a new password from an
  administrator (`mailbox-user passwd`), and tokens must be created again.
- Passkeys need a device with the PRF extension: without it the messages could not be opened.
- With mail in transit (SMTP, spam filter, queue) the server sees messages in clear. A root administrator who changes the software can capture future sign-ins.
- Scheduled messages and continuous transfers leave sealed secrets on the server (`APP_SECRET`) while they last.
- Codes by SMS depend on the phone network and can be hijacked.
- The virus scan rests on signatures and heuristics. Large providers also open
  attachments in sandboxes and use their own trained models; nothing here does
  that, and no file leaves the server for an outside service. A file in an
  encrypted archive cannot be read: it is reported, not proven clean.
- ClamAV with the extra signatures needs about 2 GB of memory. `ANTIVIRUS=off`
  leaves it out; mail is then not scanned at all.
- Showing remote images loads them from the reader's browser, which tells the
  sender its address; there is no image proxy.
- Contacts, labels, filters and settings are not encrypted per account; use disk encryption too.
- Snoozed messages come back when the mailbox is opened here, since nothing on the server can open it.
- The agent's token gives full control of the accounts: keep the mail and web
  containers on the same host, and the token out of logs and backups.

## Reporting

Please report vulnerabilities privately to the maintainer, not in an issue.
