---
title: API errors
description: What each error of the API means, and what to do.
---
# API errors

Errors are problem documents ([RFC 9457](https://www.rfc-editor.org/rfc/rfc9457)). `type` is stable and links to this page; `detail` is for people.

```json
{"type": "{base}/docs/api/errors#insufficient-scope", "title": "Forbidden", "status": 403, "detail": "This token lacks the scope \"mail:send\"."}
```

## unauthorized

`401`. The token is missing, wrong, expired or revoked, or meant for another address.

## insufficient-scope

`403`. The token is valid but not allowed to do this. Create one with the scope named in `WWW-Authenticate`.

## not-found

`404`. The message, folder or contact does not exist: it may have been moved, which changes its identifier.

## conflict

`409`. Something with this name exists, or a request with the same `Idempotency-Key` is in progress.

## invalid

`400`, `415` or `422`. The request cannot be understood or done; `detail` says why. Trying again will not help.

## method-not-allowed

`405`. This address does not take this method.

## too-large

`413`. Attachments are limited to 25 MB in all, before base64.

## rate-limited

`429`. Wait for the number of seconds in `Retry-After`.

## send-limited

`429`. Too many messages sent in the last hour.

## unavailable

`503`. The mail server does not answer. Try again in a moment.

## internal

`500`. A fault on our side.
