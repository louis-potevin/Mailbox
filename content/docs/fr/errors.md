---
title: Erreurs de l’API
description: Ce que signifie chaque erreur de l’API, et que faire.
---
# Erreurs de l’API

Les erreurs sont des documents « problem » ([RFC 9457](https://www.rfc-editor.org/rfc/rfc9457)). `type` est stable et mène à cette page ; `detail` est destiné aux humains.

```json
{"type": "{base}/docs/api/errors#insufficient-scope", "title": "Forbidden", "status": 403, "detail": "This token lacks the scope \"mail:send\"."}
```

## unauthorized

`401`. Le jeton manque, est faux, expiré ou révoqué, ou destiné à une autre adresse.

## insufficient-scope

`403`. Le jeton est valide mais n’a pas le droit de faire cela. Créez-en un avec la portée nommée dans `WWW-Authenticate`.

## not-found

`404`. Le message, dossier ou contact n’existe pas : il a pu être déplacé, ce qui change son identifiant.

## conflict

`409`. Quelque chose porte déjà ce nom, ou une requête avec le même `Idempotency-Key` est en cours.

## invalid

`400`, `415` ou `422`. La requête ne peut pas être comprise ou exécutée ; `detail` dit pourquoi. Réessayer ne servira à rien.

## method-not-allowed

`405`. Cette adresse n’accepte pas cette méthode.

## too-large

`413`. Les pièces jointes sont limitées à 25 Mo en tout, avant le base64.

## rate-limited

`429`. Attendez le nombre de secondes indiqué par `Retry-After`.

## send-limited

`429`. Trop de messages envoyés dans la dernière heure.

## unavailable

`503`. Le serveur de mail ne répond pas. Réessayez dans un instant.

## internal

`500`. Une panne de notre côté.
