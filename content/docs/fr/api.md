---
title: API
description: Lire, ranger et envoyer du mail depuis vos programmes, avec une API REST.
---
# API

Une API REST pour lire, ranger et envoyer du mail. Son adresse est `{api}`, et sa description OpenAPI 3.1 est sur [{base}/api/openapi.json]({base}/api/openapi.json).

## Votre première requête

Créez un jeton dans [Réglages › Développeurs]({base}/settings/developers), puis :

```sh
curl -H "Authorization: Bearer $TOKEN" "{api}/messages?q=is:unread&limit=5"
```

```python
import requests

mail = requests.Session()
mail.headers["Authorization"] = f"Bearer {token}"

# Archiver toutes les newsletters de plus d’un an
reponse = mail.post("{api}/messages/actions", json={
    "folder": "inbox", "q": "has:unsubscribe older_than:1y", "action": "archive",
})
print(reponse.json()["matched"], "messages")
```

```js
await fetch("{api}/messages", {
  method: "POST",
  headers: {
    Authorization: `Bearer ${token}`,
    "Content-Type": "application/json",
    "Idempotency-Key": crypto.randomUUID(),
  },
  body: JSON.stringify({ to: ["camille@example.org"], subject: "Bonjour", text: "Depuis un programme." }),
});
```

## Jetons

Un jeton est affiché une seule fois, à sa création, et envoyé dans l’en-tête `Authorization`. Ne le mettez jamais dans une adresse ni dans du code publié : sa forme (`mbx_pat_…`) permet aux détecteurs de secrets de le repérer. Le révoquer coupe son accès aussitôt, sur le serveur de mail aussi.

| Portée | Autorise |
| --- | --- |
| `mail:read` | Lire messages, dossiers et libellés |
| `mail:modify` | Lu, suivi, libellés, dossiers, brouillons, corbeille |
| `mail:send` | Envoyer en votre nom |
| `mail:delete` | Supprimer définitivement |
| `contacts:read` | Lire les contacts |
| `contacts:write` | Modifier les contacts |

Aucune portée n’en inclut une autre. Un jeton ne donne jamais accès aux réglages, aux mots de passe ni à l’administration.

Pour que d’autres personnes utilisent votre programme, ne demandez pas leurs jetons : passez par [OAuth](oauth).

## Limites

Chaque compte, quel que soit le nombre de jetons, a {minute} requêtes par minute et :

{rates}
Les envois ont leur propre limite. Chaque réponse dit où vous en êtes :

```http
RateLimit-Policy: "minute";q={minute_raw};w=60,"hour";q=500;w=3600,"day";q=5000;w=86400,"month";q=50000;w=2592000
RateLimit: "minute";r=118;t=42,"hour";r=498;t=3420,"day";r=4874;t=53012,"month";r=49120;t=1893400
```

`r` est ce qui reste et `t` le nombre de secondes avant remise à zéro. Au-delà, la réponse est `429` avec `Retry-After`.

## Pages

Les listes de messages donnent `next_cursor` (aussi en en-tête `Link`) jusqu’à la dernière page. Les nouveaux messages ne décalent pas les pages.

## Réessayer sans risque

Envoyez un `Idempotency-Key` avec chaque message : si la réponse s’est perdue, la même requête avec la même clé redonne la même réponse, et rien ne part deux fois. Les clés sont gardées un jour.

## Identifiants

L’identifiant d’un message contient son dossier : il change quand le message est déplacé. Celui d’un dossier change quand il est renommé.

## Depuis une page web

L’API peut être appelée depuis n’importe quelle page (CORS). Elle n’utilise aucun cookie.
