---
title: Kryptering
description: Hvem kan læse dine beskeder, hvordan du får dem tilbage, og hvor grænserne går.
---
# Kryptering

## Sådan virker det

Hver konto har et nøglepar. Når en besked kommer, krypteres den med den offentlige nøgle; kun den private nøgle kan åbne den, og den er låst med din adgangskode. Dine [adgangsnøgler](security), app-adgangskoder og tokens har hver deres egen lås.

Administratorer har ingen af disse nøgler. De kan hverken læse eller hente dine beskeder, heller ikke hvis de bliver bedt om det. Serverens indekser gemmer hverken emne, afsender eller tekst: søgningen sker, mens du er logget ind.

## Gendannelsesnøgle

Opret den under Indstillinger › Sikkerhed, og skriv den ned et sted væk fra din computer. Hvis din adgangskode bliver nulstillet, er det kun denne nøgle, din tidligere adgangskode eller en adgangsnøgle, der kan åbne dine beskeder. Opretter du en ny, ophæves den tidligere.

## Glemt adgangskode

En administrator kan give dig en ny adgangskode, men dine beskeder forbliver låst. Når du logger ind, har du tre valg:

1. gendannelsesnøglen;
2. den tidligere adgangskode;
3. at starte forfra med nye nøgler: du modtager og sender som før, men de gamle beskeder kan ikke længere læses af nogen.

## Hvad er ikke dækket

- Serveren ser en besked i klartekst, mens den modtager den, filtrerer spam og sender den. Det er ikke end-to-end-kryptering.
- Afsender, modtager og tidspunkt står i tekniske logfiler.
- Kontakter, etiketter, filtre og indstillinger er ikke krypteret på denne måde.
- En planlagt besked forsegles af serveren, som skal kunne sende den uden dig.
- En postkasse, der modtages løbende, efterlader en forseglet adgangskode på serveren, indtil du stopper den.
- En person, der ændrer serverens software, vil kunne tage adgangskoderne ved fremtidige login.
