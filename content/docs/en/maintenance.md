---
title: Backups and maintenance
description: Back up, restore, update, monitor.
---
# Backups and maintenance

## Back up

Four things, together: the `state` volumes (accounts, keys), `mail` (messages), `app` (contacts, settings), and `.env.compose`.

```sh
docker compose --env-file .env.compose stop
docker run --rm -v mailbox_state:/s:ro -v mailbox_mail:/m:ro -v mailbox_app:/a:ro -v "$PWD":/o debian tar czf /o/backup.tgz /s /m /a
docker compose --env-file .env.compose start
```

Encrypt it and keep it elsewhere. A backup that was never restored is not a backup: try it.

## Update

```sh
git pull && docker compose --env-file .env.compose up -d --build
```

The database is upgraded at startup.

## Background tasks

`app:maintenance` (every hour: closed accounts, sessions, tokens, logs) and `app:worker` (transfers) run in the `web` container.

## Monitor

Administration › Overview: queue, disk, versions. A growing queue signals a stolen account or an unreachable recipient.

## Change APP_SECRET

Avoid it: protected accounts, tokens, verification codes and transfers depend on it. After a forced change, each protected account needs a new administrator password, and tokens must be created again.

## The server no longer starts

`docker compose logs mail` and `logs web`. The `mail` container stops on purpose if one of its services goes down.
