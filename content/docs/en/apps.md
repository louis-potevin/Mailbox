---
title: Mail programs
description: Settings for Thunderbird, Apple Mail, Outlook, phones and other programs.
---
# Mail programs

Any program that speaks IMAP and SMTP works. Thunderbird finds these settings by itself.

| Setting | Incoming (IMAP) | Outgoing (SMTP) |
| --- | --- | --- |
| Server | `{host}` | `{host}` |
| Port | 993 | 587 |
| Encryption | TLS | STARTTLS |
| User name | your whole address | your whole address |
| Password | an application password | the same |

## Application passwords

Settings › Security › Application passwords creates a password for one program. Each can be limited to receiving or to sending, and removing one disconnects only that program. They are required once mail applications are protected by [two-step verification](security), and a good idea before.
