> The container in `docker/mail` is the reference: Debian 13, Postfix 3.10,
> Dovecot 2.4, Rspamd and the agent. The steps below do the same by hand; take
> the configuration files from that directory (Dovecot 2.4 does not read the
> 2.3 syntax shown in older guides).

# Mail server: Postfix + Dovecot

Mailbox is a webmail client: it reads mail over IMAP and sends it over SMTP.
It works with any provider that offers both. This guide sets up a small mail
server of your own on a Debian 12 machine, with the same configuration as the
development container in `docker/mail/`.

What you get:

| Service | Port | Used for |
| --- | --- | --- |
| Postfix `smtp` | 25 | mail from other servers to your domain |
| Postfix `submission` | 587 | mail sent by your users (STARTTLS + login required) |
| Dovecot `imaps` | 993 | reading mail (Mailbox, Thunderbird, phones) |

Accounts are *virtual*: they live in one file, `/etc/dovecot/users`, and all
mail belongs to a single unprivileged system user, `vmail`.

## Before you start

- A server with a **public IPv4 address** where **port 25 is open in both
  directions**. Many home connections and some cloud providers block it;
  check before going further.
- The **reverse DNS (PTR)** of that address set to your mail host name
  (e.g. `mail.example.org`). This is done at your hosting provider, not in
  your DNS zone. Without it, most providers reject your mail.
- A domain or subdomain whose DNS you control.

In the examples below, the mail domain is `mail.example.org` (addresses look
like `alice@mail.example.org`) and the server is reachable at the same name.
Replace it everywhere with your own.

## 1. DNS records

| Name | Type | Value |
| --- | --- | --- |
| `mail.example.org` | A | your server's IPv4 |
| `mail.example.org` | MX | `10 mail.example.org.` |
| `mail.example.org` | TXT | `v=spf1 mx -all` |
| `_dmarc.mail.example.org` | TXT | `v=DMARC1; p=quarantine; adkim=s; aspf=s` |

The DKIM record is added in step 7, once the key exists.

- **MX** tells other servers where to deliver mail for the domain.
- **SPF** says that only the MX host may send mail for the domain.
- **DMARC** tells receivers what to do with mail that fails SPF and DKIM.

## 2. Packages and the `vmail` user

```sh
apt install postfix dovecot-imapd dovecot-lmtpd certbot
# Postfix asks for a configuration type: choose "No configuration",
# the files from this repository replace the defaults.

groupadd -g 5000 vmail
useradd -u 5000 -g vmail -d /var/mail/vhosts -s /usr/sbin/nologin vmail
mkdir -p /var/mail/vhosts && chown vmail:vmail /var/mail/vhosts
```

## 3. TLS certificate

```sh
certbot certonly --standalone -d mail.example.org
mkdir -p /etc/mail-tls
ln -s /etc/letsencrypt/live/mail.example.org/fullchain.pem /etc/mail-tls/fullchain.pem
ln -s /etc/letsencrypt/live/mail.example.org/privkey.pem /etc/mail-tls/privkey.pem
```

`--standalone` needs port 80 open during the request. Renewals run
automatically; add a deploy hook so that the services reload the new
certificate:

```sh
cat > /etc/letsencrypt/renewal-hooks/deploy/mail.sh <<'EOF'
#!/bin/sh
systemctl reload postfix dovecot
EOF
chmod +x /etc/letsencrypt/renewal-hooks/deploy/mail.sh
```

## 4. Dovecot

```sh
cp docker/mail/dovecot/dovecot.conf /etc/dovecot/dovecot.conf
touch /etc/dovecot/users
chown root:dovecot /etc/dovecot/users && chmod 0640 /etc/dovecot/users
systemctl restart dovecot
```

`/etc/dovecot/dovecot.conf` replaces the whole `conf.d/` tree with one
commented file. Highlights:

- IMAP only on 993 with TLS; plain-text logins are refused.
- Passwords hashed with Argon2id (`doveadm pw -s ARGON2ID`).
- Mail stored as Maildir in `/var/mail/vhosts/<domain>/<user>/Maildir`.
- `Sent`, `Drafts`, `Trash`, `Junk` and `Archive` are created on first login
  and flagged with their special use, so every client finds the same folders.
- Postfix delivers through the LMTP socket and checks passwords through the
  auth socket, both inside its chroot (`/var/spool/postfix/private/`).

## 5. Postfix

```sh
cp docker/mail/postfix/main.cf docker/mail/postfix/master.cf /etc/postfix/
postconf -e "myhostname = mail.example.org" \
            "mydomain = mail.example.org" \
            'myorigin = $mydomain' \
            "virtual_mailbox_domains = mail.example.org"
cp docker/mail/mailbox-user /usr/local/sbin/
MAIL_DOMAIN=mail.example.org mailbox-user sync
systemctl restart postfix
```

Highlights of `main.cf` / `master.cf`:

- Never an open relay: on port 25, mail is only accepted for your domain.
- Unknown recipients are rejected during the SMTP session, so your server
  never accepts mail it cannot deliver (no backscatter).
- On 587, STARTTLS and a login are mandatory, and `reject_sender_login_mismatch`
  stops a user from sending as somebody else.
- `virtual_mailbox_maps` and `smtpd_sender_login_maps` are generated from the
  Dovecot user list by `mailbox-user sync`.

## 6. Accounts

```sh
export MAIL_DOMAIN=mail.example.org
echo 'a long password' | mailbox-user add alice@mail.example.org
echo 'another password' | mailbox-user passwd alice@mail.example.org
mailbox-user list
mailbox-user del alice@mail.example.org   # mail stays in /var/mail/vhosts
```

Passwords need at least 10 characters. Avoid typing them on the command line
of a shared machine (`read -rs p; echo "$p" | mailbox-user add ...`).

## 7. DKIM

DKIM signs outgoing mail so that receivers can check it really comes from
your domain. See [`docs/dkim.md`](dkim.md).

## 7b. Virus scanning

```sh
apt install clamav-daemon clamav-freshclam fangfrisch
cp docker/mail/clamav/clamd.conf docker/mail/clamav/freshclam.conf /etc/clamav/
cp docker/mail/clamav/fangfrisch.conf /etc/fangfrisch.conf
cp docker/mail/rspamd/antivirus*.conf docker/mail/rspamd/force_actions.conf \
   docker/mail/rspamd/mime_types.conf /etc/rspamd/local.d/
sudo -u clamav fangfrisch --conf /etc/fangfrisch.conf initdb
systemctl restart clamav-freshclam clamav-daemon rspamd
```

Fangfrisch then needs a timer (every 30 minutes: `fangfrisch --conf
/etc/fangfrisch.conf refresh`, as the `clamav` user). Test with the EICAR file:
the message must be refused with "it contains malware". The web application
asks the same daemon (`MAILBOX_CLAMD=tcp://127.0.0.1:3310`) before it shows a
file.

## 8. Firewall

Open 25, 587 and 993 (and 80 for certificate renewals). Nothing else is
needed by the mail server; IMAP on 143 is disabled on purpose.

## 9. Check

From another machine:

```sh
# TLS and login on IMAP
openssl s_client -connect mail.example.org:993 -quiet
# then type: a LOGIN alice@mail.example.org "password"

# Submission requires STARTTLS before AUTH
openssl s_client -starttls smtp -connect mail.example.org:587 -quiet
```

Send a message to an outside address and look at its headers there:
`spf=pass`, `dkim=pass` and `dmarc=pass` mean the setup is complete.

## Development setup

`bin/dev up` runs the same configuration in a podman pod, with a
self-signed certificate, ports moved above 1024 on 127.0.0.1, and outbound
mail disabled (`MAIL_OUTBOUND=no`): nothing can leave the machine. See the
comments at the top of `bin/dev`.
