---
title: Poštovní programy
description: Nastavení pro Thunderbird, Apple Mail, Outlook, telefony a další programy.
---
# Poštovní programy

Funguje každý program, který umí IMAP a SMTP. Thunderbird si tato nastavení najde sám.

| Nastavení | Příchozí (IMAP) | Odchozí (SMTP) |
| --- | --- | --- |
| Server | `{host}` | `{host}` |
| Port | 993 | 587 |
| Šifrování | TLS | STARTTLS |
| Uživatelské jméno | vaše celá adresa | vaše celá adresa |
| Heslo | heslo aplikace | totéž |

## Hesla aplikací

Nastavení › Zabezpečení › Hesla aplikací vytvoří heslo pro jeden program. Každé můžete omezit jen na příjem nebo jen na odesílání a jeho odebráním odpojíte jen ten jeden program. Jsou povinná, jakmile jsou poštovní aplikace chráněné [dvoufázovým ověřením](security), a dobrý nápad už předtím.
