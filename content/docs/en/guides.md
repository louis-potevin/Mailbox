---
title: API recipes
description: Complete examples - backup, sorting, alerts, sending from a website, continuous integration.
---
# API recipes

Each example assumes a token in `TOKEN` and the address `{api}`.

## Back up a whole mailbox

```python
import os, pathlib, time, requests

mail = requests.Session()
mail.headers["Authorization"] = f"Bearer {os.environ['TOKEN']}"
root = "{api}"

def get(path, **params):
    while True:
        answer = mail.get(root + path, params=params)
        if answer.status_code != 429:
            answer.raise_for_status()
            return answer
        time.sleep(int(answer.headers["Retry-After"]))

for folder in get("/folders").json()["data"]:
    cursor = ""
    while cursor is not None:
        page = get("/messages", folder=folder["id"], limit=100, cursor=cursor).json()
        for m in page["data"]:
            path = pathlib.Path("backup", folder["id"], m["id"] + ".eml")
            if not path.exists():
                path.parent.mkdir(parents=True, exist_ok=True)
                path.write_bytes(get(f"/messages/{m['id']}/raw").content)
        cursor = page["next_cursor"]
```

Scope: `mail:read`. Run it again every day: what exists is not downloaded again.

## Respect the limits

```python
import time

def call(method, url, **kw):
    while True:
        r = mail.request(method, url, **kw)
        if r.status_code != 429:
            r.raise_for_status()
            return r
        time.sleep(int(r.headers["Retry-After"]))
```

## Empty newsletters every month

```sh
curl -s -H "Authorization: Bearer $TOKEN" --json '{"folder":"inbox","q":"has:unsubscribe older_than:30d is:unstarred","action":"trash"}' {api}/messages/actions
```

Add `"dry_run": true` to count without acting. Scope: `mail:modify`.

## Send from a website

```php
$ch = curl_init('{api}/messages');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer '.getenv('TOKEN'), 'Content-Type: application/json', 'Idempotency-Key: order-'.$id],
    CURLOPT_POSTFIELDS => json_encode(['to' => [$customer], 'subject' => 'Your order', 'text' => $text]),
]);
$answer = json_decode(curl_exec($ch), true);
```

The `Idempotency-Key` prevents a double send if the page is reloaded. Scope: `mail:send`.

## Reply to a message

```js
await fetch("{api}/messages", {
  method: "POST",
  headers: { Authorization: `Bearer ${token}`, "Content-Type": "application/json" },
  body: JSON.stringify({ reply_to_message: id, text: "Received, thank you." }),
});
```

Recipient, subject and quote are filled in.

## Attach a file

```python
import base64
call("POST", f"{root}/messages", json={
    "to": ["camille@example.org"], "subject": "Invoice", "text": "Attached.",
    "attachments": [{"filename": "invoice.pdf", "content_type": "application/pdf", "content": base64.b64encode(open("invoice.pdf", "rb").read()).decode()}],
})
```

## Watch for new messages

```python
seen = set()
while True:
    for m in call("GET", f"{root}/messages", params={"q": "is:unread newer_than:1d"}).json()["data"]:
        if m["id"] not in seen:
            seen.add(m["id"])
            print(m["from"]["address"], "-", m["subject"])
    time.sleep(60)
```

## Find who fills the mailbox

```sh
curl -s -H "Authorization: Bearer $TOKEN" "{api}/folders/inbox/senders?limit=20" | jq -r '.data // .senders[] | "\(.messages)\t\(.address)"'
```

## Generate a client

The OpenAPI description is enough for generators:

```sh
npx @openapitools/openapi-generator-cli generate -i {base}/api/openapi.json -g typescript-fetch -o client
```

## Good practice

- One token per program, with only the scopes needed and an expiry.
- The token in an environment variable, never in the code.
- Do not trust the content of messages: it comes from strangers. Run nothing, escape everything.
- Read `type` in errors, not `detail`.
