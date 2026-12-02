---
title: E-posta programları
description: Thunderbird, Apple Mail, Outlook, telefonlar ve diğer programlar için ayarlar.
---
# E-posta programları

IMAP ve SMTP konuşan her program çalışır. Thunderbird bu ayarları kendisi bulur.

| Ayar | Gelen (IMAP) | Giden (SMTP) |
| --- | --- | --- |
| Sunucu | `{host}` | `{host}` |
| Bağlantı noktası | 993 | 587 |
| Şifreleme | TLS | STARTTLS |
| Kullanıcı adı | tam adresiniz | tam adresiniz |
| Parola | bir uygulama parolası | aynısı |

## Uygulama parolaları

Ayarlar › Güvenlik › Uygulama parolaları, tek bir program için parola oluşturur. Her biri yalnızca alma veya yalnızca gönderme ile sınırlanabilir ve birini kaldırmak yalnızca o programın bağlantısını keser. E-posta uygulamaları [iki adımlı doğrulama](security) ile korunduğunda zorunludurlar, öncesinde de iyi bir fikirdirler.
