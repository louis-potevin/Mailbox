---
title: Security
description: Two-step verification, application passwords, signed-in browsers, and your data.
---
# Security

Everything is in Settings › Security.

## Passkeys

A passkey signs you in with your finger, your face or the code of your device, without a password. It only works on this site: a fake one gets nothing from it. No code is asked afterwards, since the device already checked that it is you.

Create one in Settings › Security › Passkeys. It also unlocks your [encrypted messages](encryption), which needs a recent browser and device (WebAuthn “PRF” extension). If the device cannot do it, creation is refused and nothing changes.

Keep your password and recovery key: they help if you lose the device.

## Two-step verification

After your password, a code proves that it is you. Three methods, which can be combined:

| Method | Strength |
| --- | --- |
| Authenticator application | Best: works offline, nothing to intercept |
| Code by mail, to another address | As safe as that other mailbox |
| Code by SMS (if the service offers it) | Better than nothing: text messages can be hijacked |

Keep the ten **recovery codes** somewhere safe: each opens your account once if you lose your phone. A browser you trust can skip the code for 30 days.

## Mail programs

A mail program cannot ask for a code. Until you press **Protect mail applications**, it can still connect with your password alone. After that, each program needs an [application password](apps), and your own password only works on this site.

## Signed-in browsers

The list shows each browser with its address and when it was last used. Any of them can be signed out. A message tells you of sign-ins from a new device, and of every change to your security.

## Your data

Settings › Your data exports every message and contact, and deletes your account. A deleted account is erased after {days} days; signing in before then keeps it. Nobody can register the address again.

Only a fingerprint of your password is kept, by the mail server that checks it. An open session keeps it encrypted with a key that only your browser has.
