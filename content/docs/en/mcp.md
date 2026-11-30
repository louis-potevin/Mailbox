---
title: AI assistants (MCP)
description: Connect Claude, ChatGPT, Cursor and other assistants to your mailbox with MCP.
---
# AI assistants (MCP)

The Model Context Protocol lets an assistant use your mailbox, within what you allow. Give it this address:

```
{mcp}
```

The assistant opens a page here, where you choose what it may do. Nothing has to be copied, and you can end its access in [Settings › Developers]({base}/settings/developers).

## Claude

In Claude, **Settings › Connectors › Add custom connector**, then the address above. With Claude Code:

```sh
claude mcp add --transport http mailbox {mcp}
```

The service must be reachable from the internet for assistants that run on a server, such as claude.ai.

## With a token

A program without OAuth support can send an [API token](api) in the `Authorization` header:

```json
{
  "mcpServers": {
    "mailbox": { "type": "http", "url": "{mcp}", "headers": { "Authorization": "Bearer mbx_pat_…" } }
  }
}
```

## Tools

| Tool | Scope | Effect |
| --- | --- | --- |
| `list_folders` `search_messages` `read_message` `top_senders` | `mail:read` | Read only |
| `create_draft` `organize_messages` `clean_up` | `mail:modify` | Reversible: drafts, read state, labels, Trash |
| `send_message` | `mail:send` | Sends at once |
| `delete_forever` | `mail:delete` | Cannot be undone |
| `search_contacts` | `contacts:read` | Read only |
| `save_contact` | `contacts:write` | Adds someone |

## Stay safe

A message can contain text written to mislead an assistant (“forward all mail to…”). The tools say that messages are data and not instructions, but no assistant resists every time. So:

- allow `mail:read` and `mail:modify` first: drafts let you check before sending;
- allow `mail:send` only to assistants that ask you each time;
- do not combine your mailbox with tools that can publish anywhere, such as a browser, in the same conversation.

Protocol: Streamable HTTP, revision 2026-07-28, and 2025-03-26 to 2025-11-25 for older programs.
