---
title: Enregistrements DNS
description: MX, SPF, DKIM, DMARC, PTR - ce qu’ils font et comment les vérifier.
---
# Enregistrements DNS

Administration › Enregistrements DNS les vérifie et donne ceux à copier.

## MX

Dit quel serveur reçoit le mail du domaine.

## SPF

`v=spf1 mx -all` : seuls les serveurs du MX envoient pour ce domaine.

## DKIM

La clé publique de la signature. Copiez-la telle quelle : certains hébergeurs DNS la coupent en morceaux, c’est normal.

## DMARC

Commencez par `v=DMARC1; p=none; rua=mailto:postmaster@{domain}`, lisez les rapports quelques semaines, puis passez à `p=quarantine` et `p=reject`.

## PTR (DNS inverse)

Chez l’hébergeur du serveur, pas du domaine : l’adresse IP doit donner le nom du serveur. Sans lui, Gmail et Outlook refusent souvent.

## Réglages automatiques

`autoconfig.{domain}` vers le site : Thunderbird y trouve les réglages.

## Combien de temps ?

Quelques minutes à 48 heures selon l’ancien TTL.

## Tester

Envoyez un message à une adresse ailleurs et regardez l’original : `spf=pass`, `dkim=pass`, `dmarc=pass`.
