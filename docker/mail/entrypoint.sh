#!/bin/bash
# Prepares and starts the mail server: Dovecot, Rspamd, the agent, Postfix.
#
#   MAIL_DOMAIN          domain of the addresses (required)
#   MAIL_HOSTNAME        name in SMTP greetings and the certificate
#   MAIL_OUTBOUND        "yes" allows mail to other domains. Anything else
#                        forbids it, whatever the administration says: no mail
#                        can leave a development machine by mistake.
#   MAILBOX_AGENT_TOKEN  secret shared with the web application; without it
#                        the agent does not start
#   MAIL_ANTIVIRUS       "off" leaves ClamAV out (it needs about 2 GB of
#                        memory). Otherwise every message is scanned, and none
#                        is accepted while the scanner is not ready.
set -euo pipefail

: "${MAIL_DOMAIN:?MAIL_DOMAIN is required}"
export MAIL_DOMAIN MAIL_HOSTNAME="${MAIL_HOSTNAME:-$MAIL_DOMAIN}" MAIL_OUTBOUND="${MAIL_OUTBOUND:-no}" MAIL_ANTIVIRUS="${MAIL_ANTIVIRUS:-on}"
state=/var/lib/mailbox

# Users, certificate, keys and settings persist in the state volume.
mkdir -p "$state"/{tls,dkim,valkey}
mkdir -p "$state/apps" "$state/keys"
# One file per account since the first version of application passwords.
if [ -s "$state/app-passwords" ]; then
  while read -r address id usage hash; do echo "$id $usage $hash" >> "$state/apps/$address"; done < "$state/app-passwords"
  rm -f "$state/app-passwords"
fi
touch "$state/users" "$state/denied" "$state/sender_blocklist"
chown -R root:dovecot "$state/users" "$state/denied" "$state/apps" "$state/keys"
chmod 0640 "$state/users" "$state/denied"; chmod 0750 "$state/apps" "$state/keys"; chmod -f 0640 "$state/apps"/* "$state/keys"/* || true
ln -sfn "$state/users" /etc/dovecot/users
ln -sfn "$state/denied" /etc/dovecot/denied
ln -sfn "$state/tls" /etc/mail-tls

# Self-signed certificate when none is provided (development). In production,
# put a real one (e.g. Let's Encrypt) in $state/tls.
if [ ! -s "$state/tls/fullchain.pem" ]; then
  openssl req -x509 -newkey ec -pkeyopt ec_paramgen_curve:P-256 -nodes -days 825 \
    -subj "/CN=$MAIL_HOSTNAME" -addext "subjectAltName=DNS:$MAIL_HOSTNAME" \
    -keyout "$state/tls/privkey.pem" -out "$state/tls/fullchain.pem" 2>/dev/null
  chmod 0600 "$state/tls/privkey.pem"
fi
key="$state/dkim/$MAIL_DOMAIN.mail"
if [ ! -s "$key.key" ]; then
  rspamadm dkim_keygen -s mail -b 2048 -d "$MAIL_DOMAIN" -k "$key.key" > "$key.txt"
fi
chown -R _rspamd "$state/dkim"; chmod 0700 "$state/dkim"; chmod 0600 "$key.key"

postconf -e "myhostname = $MAIL_HOSTNAME" "mydomain = $MAIL_DOMAIN" "myorigin = \$mydomain" \
            "virtual_mailbox_domains = $MAIL_DOMAIN"
printf 'hostname = "%s";\n' "$MAIL_HOSTNAME" > /etc/rspamd/local.d/options.inc
# No lookups to the outside from a server that may not send outside.
if [ "$MAIL_OUTBOUND" != yes ]; then
  for m in rbl surbl asn; do echo 'enabled = false;' > "/etc/rspamd/local.d/$m.conf"; done
  # Development: local addresses are checked like any other, and the GTUBE
  # test pattern counts as spam.
  printf 'local_addrs = [];\ngtube_patterns = "all";\n' >> /etc/rspamd/local.d/options.inc
fi
mailbox-user sync
# Settings chosen in the administration (limits, relay, spam...).
mailbox-agent apply

# Postfix runs its services in a chroot: give it the files it needs there.
for f in /etc/resolv.conf /etc/hosts /etc/services /etc/localtime /etc/nsswitch.conf; do
  [ -e "$f" ] && install -D -m 0644 "$f" "/var/spool/postfix$f"
done
# Creates the queue directories Dovecot puts its sockets in.
postfix check
chown vmail:vmail /var/mail/vhosts
install -d -o valkey -g valkey "$state/valkey"
rm -f /run/dovecot/master.pid /var/spool/postfix/pid/master.pid

# Virus signatures: ClamAV's own, then Sanesecurity and URLhaus. The first
# download takes a minute or two; until clamd answers, Rspamd defers mail.
if [ "$MAIL_ANTIVIRUS" = off ]; then
  rm -f /etc/rspamd/local.d/antivirus.conf
else
  install -d -o clamav -g clamav /run/clamav /var/log/clamav /var/lib/clamav
  if ! ls /var/lib/clamav/main.c[lv]d >/dev/null 2>&1; then
    freshclam --foreground --stdout --quiet || echo "freshclam: no signatures yet, retrying in the background" >&2
  fi
  [ -s /var/lib/clamav/fangfrisch.sqlite ] || setpriv --reuid=clamav --regid=clamav --clear-groups fangfrisch --conf /etc/fangfrisch.conf initdb
fi

# Every service in the foreground of this script: if one dies, the container
# stops (and is restarted) instead of running half broken.
pids=()
run() { "$@" & pids+=($!); }
run setpriv --reuid=valkey --regid=valkey --clear-groups valkey-server --bind 127.0.0.1 --port 6379 --dir "$state/valkey" --save 300 10 --loglevel warning
run dovecot -F
run rspamd -f -u _rspamd -g _rspamd
run postfix start-fg
if [ -n "${MAILBOX_AGENT_TOKEN:-}" ]; then run mailbox-agent serve; fi
if [ "$MAIL_ANTIVIRUS" != off ]; then
  run freshclam --daemon --foreground
  run bash -c 'until ls /var/lib/clamav/main.c[lv]d >/dev/null 2>&1; do sleep 15; done; exec clamd --foreground'
  run setpriv --reuid=clamav --regid=clamav --clear-groups bash -c 'while :; do fangfrisch --conf /etc/fangfrisch.conf refresh || true; sleep 1800; done'
fi
trap 'kill "${pids[@]}" 2>/dev/null || true' TERM INT
wait -n || true
kill "${pids[@]}" 2>/dev/null || true
wait || true
