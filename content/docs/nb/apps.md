---
title: E-postprogrammer
description: Innstillinger for Thunderbird, Apple Mail, Outlook, telefoner og andre programmer.
---
# E-postprogrammer

Alle programmer som snakker IMAP og SMTP, fungerer. Thunderbird finner disse innstillingene selv.

| Innstilling | Innkommende (IMAP) | Utgående (SMTP) |
| --- | --- | --- |
| Server | `{host}` | `{host}` |
| Port | 993 | 587 |
| Kryptering | TLS | STARTTLS |
| Brukernavn | hele adressen din | hele adressen din |
| Passord | et appassord | det samme |

## Appassord

Innstillinger › Sikkerhet › Appassord oppretter et passord for ett program. Hvert av dem kan begrenses til mottak eller til sending, og fjerner du ett, kobles bare det programmet fra. De er påkrevd når e-postapper er beskyttet av [totrinnsverifisering](security), og en god idé allerede før det.
