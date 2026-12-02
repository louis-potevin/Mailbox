---
title: Programmi di posta
description: Impostazioni per Thunderbird, Apple Mail, Outlook, telefoni e altri programmi.
---
# Programmi di posta

Funziona qualsiasi programma che parli IMAP e SMTP. Thunderbird trova queste impostazioni da solo.

| Impostazione | In arrivo (IMAP) | In uscita (SMTP) |
| --- | --- | --- |
| Server | `{host}` | `{host}` |
| Porta | 993 | 587 |
| Cifratura | TLS | STARTTLS |
| Nome utente | il tuo indirizzo completo | il tuo indirizzo completo |
| Password | una password per app | la stessa |

## Password per app

Impostazioni › Sicurezza › Password per app crea una password per un solo programma. Ognuna può essere limitata alla ricezione o all'invio, e rimuoverne una scollega solo quel programma. Sono obbligatorie quando le app di posta sono protette dalla [verifica in due passaggi](security), e consigliate anche prima.
