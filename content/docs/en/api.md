---
title: API
description: Read, organise and send mail from your own programs, with a REST API.
---
# API

A REST API to read, organise and send mail. Its address is `{api}`, and its description in OpenAPI 3.1 is at [{base}/api/openapi.json]({base}/api/openapi.json).

## Your first request

Create a token in [Settings › Developers]({base}/settings/developers), then:

```sh
curl -H "Authorization: Bearer $TOKEN" "{api}/messages?q=is:unread&limit=5"
```

```python
import requests

mail = requests.Session()
mail.headers["Authorization"] = f"Bearer {token}"

# Archive every newsletter older than a year
answer = mail.post("{api}/messages/actions", json={
    "folder": "inbox", "q": "has:unsubscribe older_than:1y", "action": "archive",
})
print(answer.json()["matched"], "messages")
```

```js
await fetch("{api}/messages", {
  method: "POST",
  headers: {
    Authorization: `Bearer ${token}`,
    "Content-Type": "application/json",
    "Idempotency-Key": crypto.randomUUID(),
  },
  body: JSON.stringify({ to: ["camille@example.org"], subject: "Hello", text: "From a program." }),
});
```

## Tokens

A token is shown once, when it is created, and sent in the `Authorization` header. Never put it in an address or in published code: its form (`mbx_pat_…`) lets secret scanners find it. Revoking it ends its access at once, on the mail server too.

| Scope | Allows |
| --- | --- |
| `mail:read` | Read messages, folders and labels |
| `mail:modify` | Read state, stars, labels, folders, drafts, Trash |
| `mail:send` | Send in your name |
| `mail:delete` | Delete for good |
| `contacts:read` | Read contacts |
| `contacts:write` | Change contacts |

No scope includes another. A token never gives access to settings, passwords or the administration.

To let other people use your program, do not ask for their tokens: use [OAuth](oauth).

## Limits

Each account, whatever the number of tokens, has {minute} requests per minute and:

{rates}
Sending has its own limit. Every answer says where you are:

```http
RateLimit-Policy: "minute";q={minute_raw};w=60,"hour";q=500;w=3600,"day";q=5000;w=86400,"month";q=50000;w=2592000
RateLimit: "minute";r=118;t=42,"hour";r=498;t=3420,"day";r=4874;t=53012,"month";r=49120;t=1893400
```

`r` is what remains and `t` the seconds before it starts again. Beyond the limit, the answer is `429` with `Retry-After`.

## Pages

Lists of messages give `next_cursor` (also as a `Link` header) until the last page. New messages do not shift the pages.

## Trying again safely

Send an `Idempotency-Key` with each message: if the answer got lost, the same request with the same key gives the same answer, and nothing is sent twice. Keys are kept for a day.

## Identifiers

A message identifier holds its folder: it changes when the message moves. Folder identifiers change when the folder is renamed.

## From web pages

The API can be called from any page (CORS). It uses no cookies.
