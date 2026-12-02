# Installing Mailbox

## What you need

- A server with a public address, Docker (or Podman) and the compose plugin.
- A domain, and port 25 open both ways. Many hosts and all home connections
  block it: receiving is then impossible, and sending needs a relay
  (Administration › Mail server › Relay host).
- A reverse proxy with HTTPS (Caddy, nginx, Traefik) for the web interface.
- About 3 GB of memory: ClamAV, which reads every message for malware, takes
  2 GB on its own. On a smaller machine set `ANTIVIRUS=off` and `CLAMD=` in
  `.env.compose`; mail is then not scanned.

## 1. Configure

```sh
git clone <this repository> mailbox && cd mailbox
cp .env.compose.example .env.compose
```

Fill in `.env.compose`: your domain, the server's name, the administrators,
and two secrets (`openssl rand -hex 32` each). Leave `MAIL_OUTBOUND=no` for
now: nothing can leave the server.

At the first start the mail server downloads the virus signatures (about
300 MB, one or two minutes); until they are ready, incoming mail is
deferred and senders try again.

## 2. TLS certificate of the mail server

A self-signed certificate is made at first start (`TLS_VERIFY=0` meanwhile).
For a real one, copy it into the `state` volume and restart `mail`:

```sh
docker compose --env-file .env.compose cp fullchain.pem mail:/var/lib/mailbox/tls/fullchain.pem
docker compose --env-file .env.compose cp privkey.pem   mail:/var/lib/mailbox/tls/privkey.pem
docker compose --env-file .env.compose restart mail
```

Do it at each renewal (a hook of your ACME client), then set `TLS_VERIFY=1`.

## 3. Start, and create the first account

```sh
docker compose --env-file .env.compose up -d
echo 'a-long-password' | docker compose --env-file .env.compose exec -T mail mailbox-user add admin@example.org
```

Point your reverse proxy at `127.0.0.1:8000`, and set `TRUSTED_PROXIES` to the
address it connects from: without it every visitor shares the proxy's address
for sign-in limits. Example for Caddy:

```
mail.example.org {
	reverse_proxy 127.0.0.1:8000
}
```

## 4. DNS

Sign in as an administrator, open **Administration › DNS records**: each
missing record is shown, ready to copy, including the DKIM key of your server.
Set the reverse DNS (PTR) at your host.

## 5. Open to the world

When the checks pass, set `MAIL_OUTBOUND=yes` and run `up -d` again. Test with
an address at another provider, and look at the headers it received: SPF, DKIM
and DMARC should say `pass`.

## 6. Open the service to others

In **Administration › Access**: who can create an account (closed by default),
who must use two-step verification, the public pages, and the API limits. Set
`MAILBOX_URL` to the public address: links, OAuth and MCP rely on it.

Codes by SMS need a provider in `SMS_DSN`: `ovhcloud://` and `twilio://` are
included, see the [Symfony list](https://symfony.com/doc/current/notifier.html#sms-channel)
for others.

A service open to the public usually needs a privacy policy and contact
details; they depend on your country and are not included.

## Backups and updates

Keep a copy of `.env.compose` apart: `APP_SECRET` cannot be replaced.

Back up the `state` (accounts, keys), `mail` and `app` (preferences, contacts)
volumes (`clamav` only holds signatures: no need). To update: `git pull`, then `up -d --build`; the database is migrated
at start.

## Webmail for an existing provider

Run only `web`, with `MAILBOX_IMAP_HOST`, `MAILBOX_SMTP_HOST` (see `.env`) set
to your provider and no `MAILBOX_AGENT_URL`.
