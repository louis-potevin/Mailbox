---
title: Sauvegardes et maintenance
description: Sauvegarder, restaurer, mettre à jour, surveiller.
---
# Sauvegardes et maintenance

## Sauvegarder

Quatre choses, ensemble : les volumes `state` (comptes, clés), `mail` (messages), `app` (contacts, réglages), et `.env.compose`.

```sh
docker compose --env-file .env.compose stop
docker run --rm -v mailbox_state:/s:ro -v mailbox_mail:/m:ro -v mailbox_app:/a:ro -v "$PWD":/o debian tar czf /o/sauvegarde.tgz /s /m /a
docker compose --env-file .env.compose start
```

Chiffrez-la et gardez-la ailleurs. Une sauvegarde jamais restaurée n’est pas une sauvegarde : essayez.

## Mettre à jour

```sh
git pull && docker compose --env-file .env.compose up -d --build
```

La base est mise à niveau au démarrage.

## Tâches de fond

`app:maintenance` (chaque heure : comptes fermés, sessions, jetons, journaux) et `app:worker` (transferts) tournent dans le conteneur `web`.

## Surveiller

Administration › Vue d’ensemble : file d’attente, disque, versions. Une file qui grossit signale un compte volé ou un destinataire injoignable.

## Changer APP_SECRET

À éviter : les comptes protégés, les jetons, les codes de vérification et les transferts en dépendent. Après un changement forcé, chaque compte protégé a besoin d’un nouveau mot de passe d’administrateur, et les jetons sont à recréer.

## Le serveur ne démarre plus

`docker compose logs mail` et `logs web`. Le conteneur `mail` s’arrête volontairement si un de ses services tombe.
