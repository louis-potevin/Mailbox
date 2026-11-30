# Mailbox

A self-hosted mail service: a fast, modern webmail with its own mail server
and administration.

- **Mail**: conversations, labels and folders, search operators
  (`from:`, `has:attachment`, `is:unread`…), keyboard shortcuts, drag and drop,
  undo, live updates and notifications, inline replies and a compose window
  that stays while you move around, drafts saved as you write, undo send.
- **Yours**: light and dark themes, a theme editor with live preview, density,
  layouts, English and French, installable as an application.
- **Private**: remote images blocked, HTML mail isolated under a strict
  policy, forged senders flagged; passwords are never stored.
- **Safe**: two-step verification (application, mail, SMS), recovery codes,
  application passwords, signed-in browsers, security alerts.
- **Quick to clean**: act on thousands of messages at once, by sender, age or
  size, with undo.
- **Open**: REST API with scoped tokens, OAuth 2.1, MCP server for AI
  assistants, full export, account deletion.
- **Administration**: accounts and quotas, block lists, server settings, spam
  filtering, DNS checks with the records to publish, branding, registration, limits,
  audit log.

It also works as a webmail for any IMAP/SMTP provider (the administration of
the server is then turned off).

## Install

See [docs/install.md](docs/install.md). In short, on a server with Docker or
Podman:

```sh
cp .env.compose.example .env.compose   # then fill it in
docker compose --env-file .env.compose up -d
```

## Develop

Everything runs in rootless Podman; nothing is installed on the machine.

```sh
bin/dev up        # http://127.0.0.1:8010 (MAILBOX_WEB_PORT to change)
bin/dev seed      # four accounts with mail, passwords are printed
bin/check         # style, types, templates, tests
```

Built with Symfony 8.2 on PHP 8.5 (FrankenPHP), Turbo and Stimulus without a
Node build, Doctrine on SQLite; Postfix, Dovecot, Rspamd, and an agent in Go.

- [Product plan](docs/product.md)
- [Security](docs/security.md): how it is protected, and its known limits
- [Mail server](docs/mail-server.md)

`legacy/` holds the first prototype, kept for reference.
