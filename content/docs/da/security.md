---
title: Sikkerhed
description: Totrinsbekræftelse, app-adgangskoder, browsere der er logget ind, og dine data.
---
# Sikkerhed

Det hele findes under Indstillinger › Sikkerhed.

## Adgangsnøgler

En adgangsnøgle logger dig ind med din finger, dit ansigt eller din enheds kode, uden adgangskode. Den virker kun på dette websted: et falsk websted får intet ud af den. Der bliver ikke bedt om en kode bagefter, for enheden har allerede kontrolleret, at det er dig.

Opret en under Indstillinger › Sikkerhed › Adgangsnøgler. Den låser også dine [krypterede beskeder](encryption) op, hvilket kræver en nyere browser og enhed (WebAuthn-udvidelsen “PRF”). Hvis enheden ikke kan det, bliver oprettelsen afvist, og intet ændres.

Behold din adgangskode og din gendannelsesnøgle: de hjælper, hvis du mister enheden.

## Totrinsbekræftelse

Efter din adgangskode beviser en kode, at det er dig. Der er tre metoder, som kan kombineres:

| Metode | Styrke |
| --- | --- |
| Autentificeringsapp | Bedst: virker offline, intet at opsnappe |
| Kode via mail til en anden adresse | Lige så sikker som den anden postkasse |
| Kode via sms (hvis tjenesten tilbyder det) | Bedre end ingenting: sms'er kan kapres |

Gem de ti **gendannelseskoder** et sikkert sted: hver af dem åbner din konto én gang, hvis du mister din telefon. En browser, du stoler på, kan springe koden over i 30 dage.

## Mailprogrammer

Et mailprogram kan ikke bede om en kode. Indtil du trykker på **Beskyt mailapps**, kan det stadig logge ind med din adgangskode alene. Derefter skal hvert program have en [app-adgangskode](apps), og din egen adgangskode virker kun på dette websted.

## Browsere, der er logget ind

Listen viser hver browser med dens adresse, og hvornår den sidst blev brugt. Du kan logge hver af dem ud. En besked fortæller dig om login fra en ny enhed og om hver ændring af din sikkerhed.

## Dine data

Indstillinger › Dine data eksporterer alle beskeder og kontakter og sletter din konto. En slettet konto fjernes efter {days} dage; logger du ind inden da, beholdes den. Ingen kan registrere adressen igen.

Der gemmes kun et fingeraftryk af din adgangskode, hos den mailserver, der kontrollerer den. En åben session holder den krypteret med en nøgle, som kun din browser har.
