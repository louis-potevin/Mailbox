# Mailbox: product plan

Self-hosted webmails tend to look and feel like 2005: dense toolbars, page
reloads, no keyboard flow, settings scattered across tabs. People install
them because they must, then forward everything to Gmail. Mailbox aims at the
opposite: a webmail you would choose over Gmail, Outlook or Proton Mail, that
an administrator can install in minutes and shape to their organisation.

## What the big three get right (and wrong)

| | Gmail | Outlook (web) | Proton Mail | Self-hosted (Roundcube, SquirrelMail, Rainloop…) |
| --- | --- | --- | --- | --- |
| Layout | List, reading pane optional (right/below) | Three panes by default, very configurable | Three panes, column or row layout | Two or three panes, little choice |
| Organisation | Labels (several per message), categories/tabs, stars, importance | Folders, categories (colours), Focused inbox, pins | Folders and labels both, coloured | Folders only, flags |
| Conversations | Threaded by default, can be turned off | Optional | Optional | Rare or basic |
| Speed | Instant navigation, prefetching | Instant | Instant | Full page reloads or heavy JS |
| Keyboard | Complete, discoverable (`?`) | Complete, several presets | Complete | Partial or none |
| Search | Excellent, operators (`from:`, `has:attachment`…) | Good, filters panel | Good (client-side for encrypted) | Basic |
| Compose | Inline or popup, undo send, schedule, templates | Popup/inline, schedule, templates, signatures | Undo send, schedule, templates | Full page, rich editor of varying quality |
| Customisation | Themes (images), density, inbox type | Themes, density, layout, many settings | Themes (a few), density, layout | Skins, rarely maintained |
| Privacy | Weak (scanning, ads) | Medium | Strong (blocks trackers, proxied images) | Varies, often loads remote images |
| Administration | Google Workspace console | Microsoft 365 admin | Proton admin | Separate tools, if any |

What we take:

- **Outlook's configurable layout** (reading pane right, below or off) and
  **Proton's clean three-pane look**.
- **Gmail's speed and keyboard flow**: no page reloads, shortcuts everywhere,
  `?` shows them, search with operators.
- **Labels and folders both**, like Proton: folders for where a message lives,
  coloured labels for what it is about.
- **Proton's privacy defaults**: remote images blocked, tracking stripped,
  HTML isolated (already done).
- **One place for administration**, inside the same application, unlike any
  self-hosted webmail.

## Principles

1. **Feels instant.** Navigation without reloads (Turbo), optimistic actions,
   nothing blocks on the mail server when it can be done in the background.
2. **Keyboard first, mouse friendly.** Every action has a shortcut; drag and
   drop for the rest.
3. **Calm by default.** Few visible controls, clear hierarchy, generous
   spacing; power features one shortcut or one menu away.
4. **Everything is a token.** Colours, radii, spacing, density and fonts are
   CSS variables: a theme is a set of values, editable in the interface.
5. **Private by default.** Nothing leaves the browser for a third party unless
   the user asks.
6. **Easy to run.** `composer install`, a `.env`, SQLite by default; no Node
   build, no extra daemon for the web application.

## Features

### Reading and organising (v0.1)

- Three-pane layout; reading pane right, below or off; resizable panes.
- Folders with unread counts; special folders recognised by their IMAP flag.
- Message list: sender, subject, preview line, date, attachment and flag
  icons; density compact / comfortable / spacious.
- Read, unread, flag, move, archive, delete (to Trash), restore; bulk
  selection with shift-click and `x`.
- Safe HTML rendering (sanitized, sandboxed iframe, remote images on demand);
  attachments with inline preview for images and PDFs.
- Compose, reply, reply all, forward; rich text editor and plain text;
  attachments by drag and drop; drafts saved automatically.
- Light, dark and system themes; accent colour.

### Productivity (v0.2)

- Conversation view (threads), can be turned off.
- Search with operators: `from:`, `to:`, `subject:`, `has:attachment`,
  `is:unread`, `before:`, `after:`, `in:`.
- Keyboard shortcuts (Gmail-compatible preset), `?` cheat sheet.
- Undo send (delay window), scheduled send, snooze.
- Contacts: automatic from correspondents, editable, autocomplete, groups.
- Signatures (several, per identity), templates (canned responses).
- Labels with colours.

### Personalisation (v0.1 to v0.2)

- Built-in themes (light, dark, high contrast, a few colour schemes).
- Custom themes: visual editor for every token with live preview, import and
  export as JSON, share with the instance (admin).
- Layout, density, font, font size, language, time zone, date format.
- Per-user start page (inbox, unified view, a label).

### Administration (v0.3)

Available when Mailbox manages its own Postfix + Dovecot (through the mail
server agent); with an external provider, these screens explain why they are
disabled.

- Dashboard: accounts, storage, queue, recent errors.
- Accounts: create, disable, reset password, quota, aliases, admin role.
- Block lists: senders and domains blocked for everyone (Postfix, rejected at
  SMTP time) and per user (Sieve, moved to Junk or discarded).
- Server settings exposed safely: message size limit, quotas, outbound on/off,
  relay host.
- DNS check: MX, SPF, DKIM, DMARC, PTR, TLS certificate, with what to fix.
- Instance branding: name, logo, default theme, allowed themes.
- Audit log of administrative actions.

### Rules and security (v0.4)

- Filters (Sieve): conditions on from/to/subject/size, actions move, label,
  mark read, forward, discard.
- Vacation responder.
- Two-factor authentication for the web application (TOTP).
- Active sessions, sign out everywhere.
- Deceptive link warnings (displayed text domain differs from the target).

## Architecture

- **Symfony 8.2**, PHP 8.5 (FrankenPHP), Twig, **Symfony UX Turbo + Stimulus**,
  AssetMapper (no Node build).
- **Doctrine + SQLite** by default (preferences, themes, contacts, labels,
  rules, block lists, audit log); MySQL and PostgreSQL by changing
  `DATABASE_URL`.
- **IMAP/SMTP** through webklex/php-imap and Symfony Mailer; any provider.
- **Mail server agent**: a small HTTP API in Go in the mail container, with a shared
  token, offering only named operations (accounts, aliases, block lists,
  settings) to the web application, which never touches mail server files.
- **Design tokens** in CSS custom properties; themes stored as JSON and
  rendered to a `:root { … }` block.
