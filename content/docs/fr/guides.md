---
title: Recettes pour l’API
description: Exemples complets - sauvegarde, tri, alertes, envoi depuis un site, intégration continue.
---
# Recettes pour l’API

Chaque exemple suppose un jeton dans `TOKEN` et l’adresse `{api}`.

## Sauvegarder toute une boîte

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
            path = pathlib.Path("sauvegarde", folder["id"], m["id"] + ".eml")
            if not path.exists():
                path.parent.mkdir(parents=True, exist_ok=True)
                path.write_bytes(get(f"/messages/{m['id']}/raw").content)
        cursor = page["next_cursor"]
```

Portée : `mail:read`. Relancez-le chaque jour : ce qui existe n’est pas retéléchargé.

## Respecter les limites

```python
import time

def appel(method, url, **kw):
    while True:
        r = mail.request(method, url, **kw)
        if r.status_code != 429:
            r.raise_for_status()
            return r
        time.sleep(int(r.headers["Retry-After"]))
```

## Vider les newsletters chaque mois

```sh
curl -s -H "Authorization: Bearer $TOKEN" --json '{"folder":"inbox","q":"has:unsubscribe older_than:30d is:unstarred","action":"trash"}' {api}/messages/actions
```

Ajoutez `"dry_run": true` pour compter sans agir. Portée : `mail:modify`.

## Envoyer depuis un site

```php
$ch = curl_init('{api}/messages');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer '.getenv('TOKEN'), 'Content-Type: application/json', 'Idempotency-Key: commande-'.$id],
    CURLOPT_POSTFIELDS => json_encode(['to' => [$client], 'subject' => 'Votre commande', 'text' => $texte]),
]);
$reponse = json_decode(curl_exec($ch), true);
```

L’`Idempotency-Key` évite un double envoi si la page est rechargée. Portée : `mail:send`.

## Répondre à un message

```js
await fetch("{api}/messages", {
  method: "POST",
  headers: { Authorization: `Bearer ${token}`, "Content-Type": "application/json" },
  body: JSON.stringify({ reply_to_message: id, text: "Bien reçu, merci." }),
});
```

Destinataire, objet et citation sont remplis.

## Joindre un fichier

```python
import base64
appel("POST", f"{root}/messages", json={
    "to": ["camille@example.org"], "subject": "Facture", "text": "Ci-joint.",
    "attachments": [{"filename": "facture.pdf", "content_type": "application/pdf", "content": base64.b64encode(open("facture.pdf", "rb").read()).decode()}],
})
```

## Surveiller les nouveaux messages

```python
vus = set()
while True:
    for m in appel("GET", f"{root}/messages", params={"q": "is:unread newer_than:1d"}).json()["data"]:
        if m["id"] not in vus:
            vus.add(m["id"])
            print(m["from"]["address"], "-", m["subject"])
    time.sleep(60)
```

## Trouver qui remplit la boîte

```sh
curl -s -H "Authorization: Bearer $TOKEN" "{api}/folders/inbox/senders?limit=20" | jq -r '.data // .senders[] | "\(.messages)\t\(.address)"'
```

## Générer un client

La description OpenAPI suffit aux générateurs :

```sh
npx @openapitools/openapi-generator-cli generate -i {base}/api/openapi.json -g typescript-fetch -o client
```

## Bonnes pratiques

- Un jeton par programme, avec les seules portées utiles et une expiration.
- Le jeton dans une variable d’environnement, jamais dans le code.
- Ne vous fiez pas au contenu des messages : il vient d’inconnus. N’exécutez rien, échappez tout.
- Lisez `type` dans les erreurs, pas `detail`.
