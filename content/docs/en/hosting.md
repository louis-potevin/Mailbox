---
title: Install the service
description: Host Mailbox on your own server - requirements, installation, certificate, SMS, payments.
---
# Install the service

## What you need

- A server with a public address, Docker or Podman with compose.
- A domain, and port 25 open in both directions. Many hosts block it at first: ask for it to be opened.
- A reverse web server with HTTPS (Caddy, nginx, Traefik).

## Configure

```sh
cp .env.compose.example .env.compose
openssl rand -hex 32   # for APP_SECRET, then for AGENT_TOKEN
```

Fill in the domain, the server name, the administrators and `URL`. Leave `MAIL_OUTBOUND=no` at first: nothing can go out.

**Keep a copy of `.env.compose` elsewhere**: `APP_SECRET` cannot be replaced.

## Start

```sh
docker compose --env-file .env.compose up -d
echo 'a-long-password' | docker compose --env-file .env.compose exec -T mail mailbox-user add admin@{domain}
```

## Mail server certificate

```sh
docker compose --env-file .env.compose cp fullchain.pem mail:/var/lib/mailbox/tls/fullchain.pem
docker compose --env-file .env.compose cp privkey.pem mail:/var/lib/mailbox/tls/privkey.pem
docker compose --env-file .env.compose restart mail
```

Do it again at each renewal. Then set `TLS_VERIFY=1`.

## Reverse web server

```
mail.example.org {
	reverse_proxy 127.0.0.1:8000
}
```

Give its address in `TRUSTED_PROXIES`, otherwise all visitors share the same limits.

## Open to the outside

When the [DNS records](dns) are green, set `MAIL_OUTBOUND=yes` and run `up -d` again. Test with an address elsewhere.

## SMS

`SMS_DSN`: `ovhcloud://…` or `twilio://…`. Without a provider, verification by SMS is not offered.

## Payments (Stripe)

1. Create your products and prices in Stripe, in test mode first.
2. `STRIPE_SECRET_KEY`: the secret key.
3. Add a webhook to `{base}/webhooks/stripe` with `checkout.session.completed`, `customer.subscription.created`, `customer.subscription.updated`, `customer.subscription.deleted` and `invoice.payment_failed`. Its signing key goes in `STRIPE_WEBHOOK_SECRET`.
4. Turn on the customer portal in Stripe.
5. Administration › Plans: turn them on, and paste the `price_…` identifier of each price.

Fill in Administration › Legal before selling anything.

## Use an existing provider

Run only `web`, with `MAILBOX_IMAP_HOST` and `MAILBOX_SMTP_HOST`, without `MAILBOX_AGENT_URL`. Accounts, filters, transfers and the API need the mail server that is provided.
