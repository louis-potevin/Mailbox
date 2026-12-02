---
title: Sikkerhet
description: Totrinnsverifisering, appassord, påloggede nettlesere og dataene dine.
---
# Sikkerhet

Alt finnes under Innstillinger › Sikkerhet.

## Tilgangsnøkler

En tilgangsnøkkel logger deg på med fingeren, ansiktet eller koden til enheten din, uten passord. Den virker bare på dette nettstedet: et falskt nettsted får ingenting ut av den. Du blir ikke bedt om noen kode etterpå, siden enheten allerede har sjekket at det er deg.

Opprett en under Innstillinger › Sikkerhet › Tilgangsnøkler. Den låser også opp de [krypterte meldingene](encryption) dine, noe som krever en nyere nettleser og enhet (WebAuthn-utvidelsen «PRF»). Hvis enheten ikke klarer det, blir opprettelsen avvist, og ingenting endres.

Ta vare på passordet og gjenopprettingsnøkkelen: de hjelper hvis du mister enheten.

## Totrinnsverifisering

Etter passordet beviser en kode at det er deg. Det finnes tre metoder, som kan kombineres:

| Metode | Styrke |
| --- | --- |
| Autentiseringsapp | Best: virker uten nett, ingenting å avskjære |
| Kode på e-post, til en annen adresse | Like trygg som den andre postkassen |
| Kode på SMS (hvis tjenesten tilbyr det) | Bedre enn ingenting: SMS-er kan kapres |

Oppbevar de ti **gjenopprettingskodene** et trygt sted: hver av dem åpner kontoen din én gang hvis du mister telefonen. En nettleser du stoler på, kan hoppe over koden i 30 dager.

## E-postprogrammer

Et e-postprogram kan ikke be om en kode. Helt til du trykker på **Beskytt e-postapper**, kan det fortsatt koble til med bare passordet ditt. Etter det trenger hvert program et [appassord](apps), og ditt eget passord virker bare på dette nettstedet.

## Påloggede nettlesere

Listen viser hver nettleser med adressen og når den sist ble brukt. Hvilken som helst av dem kan logges av. En melding gir beskjed om pålogginger fra en ny enhet og om hver endring i sikkerheten din.

## Dataene dine

Innstillinger › Dataene dine eksporterer alle meldinger og kontakter, og sletter kontoen din. En slettet konto fjernes etter {days} dager; logger du på før det, beholdes den. Ingen kan registrere adressen på nytt.

Bare et fingeravtrykk av passordet ditt lagres, hos e-postserveren som sjekker det. En åpen økt holder det kryptert med en nøkkel som bare nettleseren din har.
