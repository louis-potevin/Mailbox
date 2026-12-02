---
title: Mailprogrammer
description: Indstillinger til Thunderbird, Apple Mail, Outlook, telefoner og andre programmer.
---
# Mailprogrammer

Alle programmer, der taler IMAP og SMTP, virker. Thunderbird finder selv disse indstillinger.

| Indstilling | Indgående (IMAP) | Udgående (SMTP) |
| --- | --- | --- |
| Server | `{host}` | `{host}` |
| Port | 993 | 587 |
| Kryptering | TLS | STARTTLS |
| Brugernavn | hele din adresse | hele din adresse |
| Adgangskode | en app-adgangskode | den samme |

## App-adgangskoder

Indstillinger › Sikkerhed › App-adgangskoder opretter en adgangskode til ét program. Hver af dem kan begrænses til at modtage eller til at sende, og fjerner du en, afbrydes kun det program. De er påkrævet, når mailapps er beskyttet af [totrinsbekræftelse](security), og en god idé allerede før.
