#!/bin/sh
# Prepares and starts Dovecot and Postfix.
#
# Environment:
#   MAIL_DOMAIN    domain of the addresses (required), e.g. mail.example.org
#   MAIL_HOSTNAME  name of the server in SMTP greetings and the certificate
#                  (defaults to MAIL_DOMAIN)
#   MAIL_OUTBOUND  "yes" to deliver mail to other domains; anything else keeps
#                  it in the queue's error path (development default: no mail
#                  can leave the machine by mistake)
set -eu

: "${MAIL_DOMAIN:?MAIL_DOMAIN is required}"
MAIL_HOSTNAME="${MAIL_HOSTNAME:-$MAIL_DOMAIN}"
MAIL_OUTBOUND="${MAIL_OUTBOUND:-no}"
state=/var/lib/mailbox

# Users and certificates persist in the state volume.
mkdir -p "$state/tls"
touch "$state/users"
chown root:dovecot "$state/users"
chmod 0640 "$state/users"
ln -sfn "$state/users" /etc/dovecot/users
ln -sfn "$state/tls" /etc/mail-tls

# Self-signed certificate when none is provided (development). In production,
# put a real one (e.g. Let's Encrypt) in $state/tls.
if [ ! -s "$state/tls/fullchain.pem" ]; then
  openssl req -x509 -newkey rsa:3072 -nodes -days 825 \
    -subj "/CN=$MAIL_HOSTNAME" -addext "subjectAltName=DNS:$MAIL_HOSTNAME" \
    -keyout "$state/tls/privkey.pem" -out "$state/tls/fullchain.pem" 2>/dev/null
  chmod 0600 "$state/tls/privkey.pem"
fi

postconf -e "myhostname = $MAIL_HOSTNAME" \
            "mydomain = $MAIL_DOMAIN" \
            "myorigin = \$mydomain" \
            "virtual_mailbox_domains = $MAIL_DOMAIN"
if [ "$MAIL_OUTBOUND" = yes ]; then
  postconf -X default_transport
else
  postconf -e "default_transport = error:outbound mail is disabled (MAIL_OUTBOUND=no)"
fi

# Postfix maps derived from the user list.
mailbox-user sync

# Postfix runs its services in a chroot: give it the files it needs there.
for f in /etc/resolv.conf /etc/hosts /etc/services /etc/localtime /etc/nsswitch.conf; do
  [ -e "$f" ] && install -D -m 0644 "$f" "/var/spool/postfix$f"
done

chown vmail:vmail /var/mail/vhosts
dovecot
exec postfix start-fg
