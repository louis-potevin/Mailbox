---
title: Fix a problem
description: Cannot sign in, message not received, sending refused, lost code, full mailbox, and more.
---
# Fix a problem

Look for your problem with the field at the top of the page, or browse this list.

## I cannot sign in

Check the full address (`you@{domain}`), then the password with the eye icon. After five tries, wait 15 minutes. If you turned on **Protect mail applications**, your password only works on this site, not in a program.

## I forgot my password

It is stored nowhere: nobody can recover it. If you have a passkey, sign in with it. Otherwise an administrator can set a new one, after making sure it is you; your messages will then ask for your [recovery key](encryption).

## I lost my phone (verification code)

On the code screen, **Use a recovery code**, or another method if you set one up. With none of these, contact an administrator.

## The application code is refused

Your phone's time must be exact: turn on automatic time. A code works only once: wait for the next one.

## I do not receive the code by mail or SMS

Wait a minute, look in the junk of the other address, then **Send another code**. Beyond eight codes per hour, sending is blocked.

## An expected message does not arrive

Look in Junk, Trash, and your filters and blocked senders. Search `from:sender` in all folders. Check that your mailbox is not full. Ask the sender whether they received an error message.

## My message bounces with an error

The text of the bounce gives the reason. "User unknown": the address does not exist. "Mailbox full": the recipient's mailbox is full. "Message too large": attachments too heavy. "Blocked" or "spam": the recipient's server refuses; write to an administrator.

## My messages land in other people's junk

Avoid subjects in capitals and messages with only an image or a link. If everyone is affected, the administrator must check the [DNS records](dns).

## Sending is blocked: too many messages

Each [plan](plans) has its limit per hour. Wait a little.

## An attachment is refused

25 MB per message. For more, put the file on a sharing service and send the link.

## My mailbox is full

Empty the Trash and Junk, then **Clean up › Larger than 5 MB**.

## I deleted a message by mistake

**Undo** right after, or Trash › Restore. A message deleted from the Trash is lost.

## Images do not show

This is intended: **Show images** in the message. Settings › Reading to always show them.

## Notifications do not work

Allow them for this site in the browser, turn them on in Settings › Reading, and keep a tab open.

## My mail program refuses the password

Create an [application password](apps). Check IMAP `{host}` port 993 TLS, SMTP port 587 STARTTLS, and that the user is the full address.

## A connected mailbox no longer opens

Its password has changed, or its provider now requires an application password. Settings › Mailboxes › Edit.

## "The server does not exist" when connecting a mailbox

Check the spelling of the IMAP server with your provider. A server on a private network cannot be connected.

## A transfer no longer moves

See [Transfer another mailbox](transfer). Some providers limit the volume per day: it resumes by itself.

## I see a sign-in I do not recognize

Settings › Security: **Sign out everywhere else**, change your password, revoke unknown application passwords and tokens, turn on two-step verification.

## I received a message that seems to come from me

Anyone can write your address in a message. If the red banner is there, it is a fake. Check your signed-in browsers anyway.

## A message threatens me or asks for money

Do not reply, do not pay, do not open anything. **Report as junk**. In France: signal-spam.fr, cybermalveillance.gouv.fr and 33700 for text messages.

## The API answers 401

The token is missing, wrong, expired or revoked. See the [API errors](errors).

## The API answers 429

Wait the number of seconds in `Retry-After`.

## My AI assistant does not connect

The address must be reachable from the internet for an online assistant. Check that it ends in `/mcp`, and that the API is turned on. See [AI assistants](mcp).

## The site is slow or badly displayed

Reload with `Ctrl+Shift+R`. Turn off extensions that change pages. The site needs a recent browser.

## I want to delete my account

See [Your data](data).
