---
title: Logiciels de mail
description: Réglages pour Thunderbird, Apple Mail, Outlook, les téléphones et autres logiciels.
---
# Logiciels de mail

Tout logiciel qui parle IMAP et SMTP convient. Thunderbird trouve ces réglages tout seul.

| Réglage | Réception (IMAP) | Envoi (SMTP) |
| --- | --- | --- |
| Serveur | `{host}` | `{host}` |
| Port | 993 | 587 |
| Chiffrement | TLS | STARTTLS |
| Utilisateur | votre adresse complète | votre adresse complète |
| Mot de passe | un mot de passe d’application | le même |

## Mots de passe d’application

Réglages › Sécurité › Mots de passe d’application crée un mot de passe pour un logiciel. Chacun peut être limité à la réception ou à l’envoi, et en supprimer un ne déconnecte que ce logiciel. Ils sont obligatoires une fois les applications mail protégées par la [double authentification](security), et recommandés avant.
