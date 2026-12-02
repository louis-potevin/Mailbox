---
title: E-postprogram
description: Inställningar för Thunderbird, Apple Mail, Outlook, mobiler och andra program.
---
# E-postprogram

Alla program som talar IMAP och SMTP fungerar. Thunderbird hittar inställningarna själv.

| Inställning | Inkommande (IMAP) | Utgående (SMTP) |
| --- | --- | --- |
| Server | `{host}` | `{host}` |
| Port | 993 | 587 |
| Kryptering | TLS | STARTTLS |
| Användarnamn | hela din adress | hela din adress |
| Lösenord | ett applösenord | samma |

## Applösenord

Inställningar › Säkerhet › Applösenord skapar ett lösenord för ett program. Vart och ett kan begränsas till att ta emot eller till att skicka, och när du tar bort ett kopplas bara det programmet bort. De krävs när e-postappar skyddas av [tvåstegsverifiering](security), och är en bra idé redan innan.
