---
title: Sähköpostiohjelmat
description: Asetukset Thunderbirdille, Apple Mailille, Outlookille, puhelimille ja muille ohjelmille.
---
# Sähköpostiohjelmat

Mikä tahansa IMAP- ja SMTP-yhteyttä käyttävä ohjelma toimii. Thunderbird löytää nämä asetukset itse.

| Asetus | Saapuva (IMAP) | Lähtevä (SMTP) |
| --- | --- | --- |
| Palvelin | `{host}` | `{host}` |
| Portti | 993 | 587 |
| Salaus | TLS | STARTTLS |
| Käyttäjänimi | koko sähköpostiosoitteesi | koko sähköpostiosoitteesi |
| Salasana | sovellussalasana | sama |

## Sovellussalasanat

Asetukset › Turvallisuus › Sovellussalasanat luo salasanan yhdelle ohjelmalle. Kunkin voi rajata vastaanottoon tai lähettämiseen, ja yhden poistaminen katkaisee yhteyden vain siltä ohjelmalta. Ne ovat pakollisia, kun sähköpostisovellukset on suojattu [kaksivaiheisella todennuksella](security), ja hyvä ajatus jo sitä ennen.
