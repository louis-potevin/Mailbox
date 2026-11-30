---
title: Encryption
description: Who can read your messages, how to recover them, and the limits.
---
# Encryption

## How it works

Each account has a pair of keys. When a message arrives it is encrypted with the public key; only the private key opens it, and that one is locked by your password. Your [passkeys](security), application passwords and tokens each have their own lock.

Administrators have none of these keys. They can neither read nor retrieve your messages, even if asked to. The indexes of the server keep no subject, sender or text: searching happens while you are signed in.

## Recovery key

Create it in Settings › Security, and write it down away from your computer. If your password is reset, only this key, your former password or a passkey opens your messages. Creating a new one cancels the former.

## Forgotten password

An administrator can give you a new password, but your messages stay locked. When you sign in, three choices:

1. the recovery key;
2. the former password;
3. start again with new keys: you receive and send as before, but the old messages can no longer be read by anyone.

## What is not covered

- The server sees a message in clear while receiving it, filtering spam and sending it. This is not end-to-end encryption.
- Sender, recipient and time go through technical logs.
- Contacts, labels, filters and settings are not encrypted in this way.
- A scheduled message is sealed by the server, which has to send it without you.
- A mailbox received continuously leaves a sealed password on the server, until you stop it.
- Someone changing the software of the server could take the passwords of future sign-ins.
