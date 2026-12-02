---
title: Programas de correio
description: Definições para Thunderbird, Apple Mail, Outlook, telemóveis e outros programas.
---
# Programas de correio

Funciona qualquer programa que use IMAP e SMTP. O Thunderbird encontra estas definições sozinho.

| Definição | Receção (IMAP) | Envio (SMTP) |
| --- | --- | --- |
| Servidor | `{host}` | `{host}` |
| Porta | 993 | 587 |
| Cifragem | TLS | STARTTLS |
| Nome de utilizador | o seu endereço completo | o seu endereço completo |
| Palavra-passe | uma palavra-passe de aplicação | a mesma |

## Palavras-passe de aplicação

Definições › Segurança › Palavras-passe de aplicação cria uma palavra-passe para um programa. Cada uma pode ser limitada à receção ou ao envio, e remover uma desliga apenas esse programa. São obrigatórias quando as aplicações de correio estão protegidas pela [verificação em dois passos](security), e são boa ideia mesmo antes.
