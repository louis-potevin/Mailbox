---
title: Programas de correo
description: Ajustes para Thunderbird, Apple Mail, Outlook, teléfonos y otros programas.
---
# Programas de correo

Funciona cualquier programa que hable IMAP y SMTP. Thunderbird encuentra estos ajustes por sí solo.

| Ajuste | Entrante (IMAP) | Saliente (SMTP) |
| --- | --- | --- |
| Servidor | `{host}` | `{host}` |
| Puerto | 993 | 587 |
| Cifrado | TLS | STARTTLS |
| Nombre de usuario | tu dirección completa | tu dirección completa |
| Contraseña | una contraseña de aplicación | la misma |

## Contraseñas de aplicación

Ajustes › Seguridad › Contraseñas de aplicación crea una contraseña para un programa. Cada una puede limitarse a recibir o a enviar, y al quitar una solo se desconecta ese programa. Son obligatorias en cuanto las aplicaciones de correo están protegidas por la [verificación en dos pasos](security), y una buena idea antes.
