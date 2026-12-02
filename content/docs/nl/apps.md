---
title: Mailprogramma's
description: Instellingen voor Thunderbird, Apple Mail, Outlook, telefoons en andere programma's.
---
# Mailprogramma's

Elk programma dat IMAP en SMTP spreekt, werkt. Thunderbird vindt deze instellingen zelf.

| Instelling | Inkomend (IMAP) | Uitgaand (SMTP) |
| --- | --- | --- |
| Server | `{host}` | `{host}` |
| Poort | 993 | 587 |
| Versleuteling | TLS | STARTTLS |
| Gebruikersnaam | je volledige adres | je volledige adres |
| Wachtwoord | een app-wachtwoord | hetzelfde |

## App-wachtwoorden

Instellingen › Beveiliging › App-wachtwoorden maakt een wachtwoord voor één programma aan. Elk wachtwoord kan worden beperkt tot ontvangen of tot verzenden, en als je er een verwijdert, wordt alleen dat programma losgekoppeld. Ze zijn verplicht zodra mail-apps beschermd zijn door [tweestapsverificatie](security), en daarvoor al een goed idee.
