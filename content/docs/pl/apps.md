---
title: Programy pocztowe
description: Ustawienia dla Thunderbirda, Apple Mail, Outlooka, telefonów i innych programów.
---
# Programy pocztowe

Działa każdy program obsługujący IMAP i SMTP. Thunderbird sam znajduje te ustawienia.

| Ustawienie | Przychodząca (IMAP) | Wychodząca (SMTP) |
| --- | --- | --- |
| Serwer | `{host}` | `{host}` |
| Port | 993 | 587 |
| Szyfrowanie | TLS | STARTTLS |
| Nazwa użytkownika | Twój pełny adres | Twój pełny adres |
| Hasło | hasło aplikacji | to samo |

## Hasła aplikacji

Ustawienia › Bezpieczeństwo › Hasła aplikacji tworzy hasło dla jednego programu. Każde można ograniczyć do odbierania lub do wysyłania, a usunięcie jednego rozłącza tylko ten program. Są wymagane, gdy aplikacje pocztowe są chronione [weryfikacją dwuetapową](security), a wcześniej też warto ich używać.
