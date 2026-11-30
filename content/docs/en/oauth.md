---
title: OAuth for applications
description: Let people connect your application to their mailbox with OAuth 2.1.
---
# OAuth for applications

OAuth 2.1, authorization code with PKCE, for public clients. Everything a library needs is at [{base}/.well-known/oauth-authorization-server]({base}/.well-known/oauth-authorization-server).

## Identify your application

Publish a JSON document over HTTPS and use its address as `client_id` (Client ID Metadata Document). There is nothing to register:

```json
{
  "client_id": "https://app.example/client.json",
  "client_name": "My application",
  "redirect_uris": ["https://app.example/callback", "http://127.0.0.1/callback"],
  "token_endpoint_auth_method": "none"
}
```

Applications that cannot publish one can use dynamic registration (RFC 7591).

## Ask for access

Send the user to:

```
{base}/oauth/authorize?response_type=code
  &client_id=https://app.example/client.json
  &redirect_uri=https://app.example/callback
  &scope=mail:read%20mail:modify
  &resource={api}
  &code_challenge=…&code_challenge_method=S256
  &state=…
```

They see your site’s name, choose what to allow, and come back with `code`, `state` and `iss`. Check that `iss` is `{base}`. They may have refused some scopes.

## Get tokens

```sh
curl {base}/oauth/token -d grant_type=authorization_code -d code=… \
  -d client_id=https://app.example/client.json -d redirect_uri=https://app.example/callback \
  -d code_verifier=… -d resource={api}
```

The code is valid for one minute, once. Access tokens last an hour, or until the next refresh: a new one replaces the former at once. Refresh tokens last 90 days and work once: each answer gives a new one. Using one twice ends the access.

`resource` is `{api}` for the API, or `{mcp}` for [MCP](mcp): a token only works where it was meant to.

## End access

`POST {base}/oauth/revoke` with `token`. Users can also do it in Settings › Developers.
