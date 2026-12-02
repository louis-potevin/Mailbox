---
title: Kryptering
description: Hvem som kan lese meldingene dine, hvordan du får dem tilbake, og begrensningene.
---
# Kryptering

## Slik fungerer det

Hver konto har et nøkkelpar. Når en melding kommer, krypteres den med den offentlige nøkkelen; bare den private nøkkelen kan åpne den, og den er låst med passordet ditt. [Tilgangsnøklene](security) dine, appassordene og tokenene har hver sin egen lås.

Administratorer har ingen av disse nøklene. De kan verken lese eller hente meldingene dine, selv om de blir bedt om det. Serverens indekser lagrer verken emne, avsender eller tekst: søket skjer mens du er pålogget.

## Gjenopprettingsnøkkel

Opprett den under Innstillinger › Sikkerhet, og skriv den ned et sted unna datamaskinen. Hvis passordet ditt blir tilbakestilt, er det bare denne nøkkelen, det tidligere passordet eller en tilgangsnøkkel som kan åpne meldingene dine. Lager du en ny, slutter den forrige å virke.

## Glemt passord

En administrator kan gi deg et nytt passord, men meldingene dine forblir låst. Når du logger på, har du tre valg:

1. gjenopprettingsnøkkelen;
2. det tidligere passordet;
3. å starte på nytt med nye nøkler: du mottar og sender som før, men de gamle meldingene kan ikke lenger leses av noen.

## Hva som ikke dekkes

- Serveren ser en melding i klartekst mens den tar imot den, filtrerer søppelpost og sender den. Dette er ikke ende-til-ende-kryptering.
- Avsender, mottaker og tidspunkt går gjennom tekniske logger.
- Kontakter, etiketter, filtre og innstillinger er ikke kryptert på denne måten.
- En planlagt melding forsegles av serveren, som må sende den uten deg.
- En postkasse som hentes fortløpende, etterlater et forseglet passord på serveren til du stopper den.
- Noen som endrer programvaren på serveren, kan få tak i passordene ved fremtidige pålogginger.
