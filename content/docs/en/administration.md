---
title: Administer
description: Accounts, access, plans, anti-spam, blocks, audit log.
---
# Administer

Administration is in the avatar menu, for the addresses in `MAILBOX_ADMINS`.

## Accounts

Create, disable, change the password or the space, delete. **Disable** blocks sign-in but not receiving. An account whose owner asked for deletion carries a label, and can be kept.

## Help someone who lost their codes

Accounts › ⋯ › **Disable two-step verification**. Make sure it is really them: it is the favorite trick of account thieves. They are notified by mail.

## Access

Registration (closed, by invitation, open), mandatory two-step verification, public pages, API limits.

## Plans

Without plans, every account can do everything. With them, you set space, connected mailboxes and transfers. A plan can be given to an address, until a date.

## Server

Message size, sending limits, anti-spam, SMTP relay.

## Blocking

Refuse an address or a domain for everyone, from the connection.

## Audit log

Every administration action: who, what, when, from where. Kept for a year.

## Sending reputation

A stolen account that sends spam gets the whole server blocked. Keep sending limits low, watch the queue, and handle the complaints received at `abuse@{domain}`.
