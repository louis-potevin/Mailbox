#!/bin/sh
# Prepares the database and the cache, then serves.
set -eu
php bin/console cache:clear -q
php bin/console doctrine:migrations:migrate -n -q --allow-no-migration
# Every hour: closed accounts, old sessions, expired tokens.
(while true; do php bin/console app:maintenance -q || true; sleep 3600; done) &
exec frankenphp run --config /etc/frankenphp/Caddyfile
