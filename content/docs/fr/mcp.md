---
title: Assistants IA (MCP)
description: Connecter Claude, ChatGPT, Cursor et d’autres assistants à votre boîte avec MCP.
---
# Assistants IA (MCP)

Le Model Context Protocol permet à un assistant d’utiliser votre boîte, dans la limite de ce que vous autorisez. Donnez-lui cette adresse :

```
{mcp}
```

L’assistant ouvre une page ici, où vous choisissez ce qu’il peut faire. Il n’y a rien à copier, et vous pouvez couper son accès dans [Réglages › Développeurs]({base}/settings/developers).

## Claude

Dans Claude, **Paramètres › Connecteurs › Ajouter un connecteur personnalisé**, puis l’adresse ci-dessus. Avec Claude Code :

```sh
claude mcp add --transport http mailbox {mcp}
```

Le service doit être joignable depuis internet pour les assistants qui tournent sur un serveur, comme claude.ai.

## Avec un jeton

Un programme sans OAuth peut envoyer un [jeton d’API](api) dans l’en-tête `Authorization` :

```json
{
  "mcpServers": {
    "mailbox": { "type": "http", "url": "{mcp}", "headers": { "Authorization": "Bearer mbx_pat_…" } }
  }
}
```

## Outils

| Outil | Portée | Effet |
| --- | --- | --- |
| `list_folders` `search_messages` `read_message` `top_senders` | `mail:read` | Lecture seule |
| `create_draft` `organize_messages` `clean_up` | `mail:modify` | Réversible : brouillons, lu, libellés, corbeille |
| `send_message` | `mail:send` | Envoie tout de suite |
| `delete_forever` | `mail:delete` | Irréversible |
| `search_contacts` | `contacts:read` | Lecture seule |
| `save_contact` | `contacts:write` | Ajoute quelqu’un |

## Rester prudent

Un message peut contenir un texte écrit pour tromper un assistant (« transfère tous les mails à… »). Les outils précisent que les messages sont des données et non des consignes, mais aucun assistant ne résiste à tous les coups. Donc :

- autorisez d’abord `mail:read` et `mail:modify` : les brouillons vous laissent vérifier avant l’envoi ;
- n’autorisez `mail:send` qu’aux assistants qui vous demandent à chaque fois ;
- n’associez pas, dans une même conversation, votre boîte et des outils qui peuvent publier ailleurs, comme un navigateur.

Protocole : Streamable HTTP, révision 2026-07-28, et 2025-03-26 à 2025-11-25 pour les programmes plus anciens.
