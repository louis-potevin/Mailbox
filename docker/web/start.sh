#!/bin/sh
# Prepares the database and the cache, then serves.
set -eu
php bin/console cache:clear -q
# Migrations are written for SQLite; other databases follow the entities.
case "${DATABASE_URL:-sqlite}" in
  sqlite*) php bin/console doctrine:migrations:migrate -n -q --allow-no-migration ;;
  *) php bin/console doctrine:schema:update --force -q ;;
esac
# Every hour: closed accounts, old sessions, expired tokens.
(while true; do php bin/console app:maintenance -q || true; sleep 3600; done) &
# Transfers between mailboxes.
(while true; do php bin/console app:worker -q || sleep 10; done) &
exec frankenphp run --config /etc/frankenphp/Caddyfile
