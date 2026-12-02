---
title: E-Mail-Programme
description: Einstellungen für Thunderbird, Apple Mail, Outlook, Smartphones und andere Programme.
---
# E-Mail-Programme

Jedes Programm, das IMAP und SMTP beherrscht, funktioniert. Thunderbird findet diese Einstellungen von selbst.

| Einstellung | Eingehend (IMAP) | Ausgehend (SMTP) |
| --- | --- | --- |
| Server | `{host}` | `{host}` |
| Port | 993 | 587 |
| Verschlüsselung | TLS | STARTTLS |
| Benutzername | Ihre vollständige Adresse | Ihre vollständige Adresse |
| Passwort | ein App-Passwort | dasselbe |

## App-Passwörter

Unter Einstellungen › Sicherheit › App-Passwörter erstellen Sie ein Passwort für ein einzelnes Programm. Jedes lässt sich auf Empfangen oder Senden beschränken, und wenn Sie eines entfernen, wird nur dieses Programm getrennt. Sie sind Pflicht, sobald Mail-Anwendungen durch die [Bestätigung in zwei Schritten](security) geschützt sind, und schon vorher eine gute Idee.
