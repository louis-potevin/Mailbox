---
title: Levelezőprogramok
description: Beállítások a Thunderbirdhöz, az Apple Mailhez, az Outlookhoz, a telefonokhoz és más programokhoz.
---
# Levelezőprogramok

Minden program működik, amely ismeri az IMAP-ot és az SMTP-t. A Thunderbird magától megtalálja ezeket a beállításokat.

| Beállítás | Bejövő (IMAP) | Kimenő (SMTP) |
| --- | --- | --- |
| Kiszolgáló | `{host}` | `{host}` |
| Port | 993 | 587 |
| Titkosítás | TLS | STARTTLS |
| Felhasználónév | a teljes címe | a teljes címe |
| Jelszó | egy alkalmazásjelszó | ugyanaz |

## Alkalmazásjelszavak

A Beállítások › Biztonság › Alkalmazásjelszavak menüben egy adott programhoz hozhat létre jelszót. Mindegyik korlátozható csak fogadásra vagy csak küldésre, és egy jelszó eltávolítása csak az adott programot választja le. Kötelezők, amint a levelezőalkalmazásokat [kétlépéses azonosítás](security) védi, és előtte is érdemes használni őket.
