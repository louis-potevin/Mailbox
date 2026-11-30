---
title: DNS records
description: MX, SPF, DKIM, DMARC, PTR - what they do and how to check them.
---
# DNS records

Administration › DNS records checks them and gives the ones to copy.

## MX

Says which server receives the domain's mail.

## SPF

`v=spf1 mx -all`: only the MX servers send for this domain.

## DKIM

The public key of the signature. Copy it as it is: some DNS hosts cut it into pieces, which is normal.

## DMARC

Start with `v=DMARC1; p=none; rua=mailto:postmaster@{domain}`, read the reports for a few weeks, then move to `p=quarantine` and `p=reject`.

## PTR (reverse DNS)

At the server's host, not the domain's: the IP address must give the server's name. Without it, Gmail and Outlook often refuse.

## Automatic settings

`autoconfig.{domain}` to the site: Thunderbird finds the settings there.

## How long does it take?

A few minutes to 48 hours depending on the old TTL.

## Test

Send a message to an address elsewhere and look at the original: `spf=pass`, `dkim=pass`, `dmarc=pass`.
