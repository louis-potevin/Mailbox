#!/bin/sh
# Prepares the database and the cache, then serves.
set -eu
php bin/console cache:clear -q
php bin/console doctrine:migrations:migrate -n -q --allow-no-migration
exec frankenphp run --config /etc/frankenphp/Caddyfile
