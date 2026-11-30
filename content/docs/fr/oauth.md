---
title: OAuth pour les applications
description: Permettre de connecter votre application à une boîte mail avec OAuth 2.1.
---
# OAuth pour les applications

OAuth 2.1, code d’autorisation avec PKCE, pour clients publics. Tout ce qu’il faut à une bibliothèque est sur [{base}/.well-known/oauth-authorization-server]({base}/.well-known/oauth-authorization-server).

## Identifier votre application

Publiez un document JSON en HTTPS et utilisez son adresse comme `client_id` (Client ID Metadata Document). Il n’y a rien à enregistrer :

```json
{
  "client_id": "https://app.example/client.json",
  "client_name": "Mon application",
  "redirect_uris": ["https://app.example/callback", "http://127.0.0.1/callback"],
  "token_endpoint_auth_method": "none"
}
```

Les applications qui ne peuvent pas en publier utilisent l’enregistrement dynamique (RFC 7591).

## Demander l’accès

Envoyez l’utilisateur vers :

```
{base}/oauth/authorize?response_type=code
  &client_id=https://app.example/client.json
  &redirect_uri=https://app.example/callback
  &scope=mail:read%20mail:modify
  &resource={api}
  &code_challenge=…&code_challenge_method=S256
  &state=…
```

Il voit le nom de votre site, choisit ce qu’il autorise, et revient avec `code`, `state` et `iss`. Vérifiez que `iss` vaut `{base}`. Il peut avoir refusé certaines portées.

## Obtenir des jetons

```sh
curl {base}/oauth/token -d grant_type=authorization_code -d code=… \
  -d client_id=https://app.example/client.json -d redirect_uri=https://app.example/callback \
  -d code_verifier=… -d resource={api}
```

Le code est valable une minute, une fois. Les jetons d’accès durent une heure, ou jusqu’au prochain rafraîchissement : le nouveau remplace aussitôt l’ancien. Les jetons de renouvellement durent 90 jours et servent une fois : chaque réponse en donne un nouveau. En utiliser un deux fois coupe l’accès.

`resource` vaut `{api}` pour l’API, ou `{mcp}` pour [MCP](mcp) : un jeton ne marche que là où il a été prévu.

## Mettre fin à l’accès

`POST {base}/oauth/revoke` avec `token`. L’utilisateur peut aussi le faire dans Réglages › Développeurs.
