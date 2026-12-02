---
title: Versleuteling
description: Wie je berichten kan lezen, hoe je ze terugkrijgt, en de grenzen.
---
# Versleuteling

## Hoe het werkt

Elk account heeft een sleutelpaar. Als er een bericht binnenkomt, wordt het versleuteld met de openbare sleutel; alleen de privésleutel opent het, en die is vergrendeld met je wachtwoord. Je [passkeys](security), app-wachtwoorden en tokens hebben elk hun eigen slot.

Beheerders hebben geen van deze sleutels. Ze kunnen je berichten niet lezen en niet terughalen, ook niet als iemand daarom vraagt. De indexen van de server bevatten geen onderwerp, afzender of tekst: zoeken gebeurt terwijl je bent ingelogd.

## Herstelsleutel

Maak hem aan in Instellingen › Beveiliging, en schrijf hem op, ergens anders dan op je computer. Wordt je wachtwoord opnieuw ingesteld, dan openen alleen deze sleutel, je vorige wachtwoord of een passkey je berichten. Maak je een nieuwe aan, dan vervalt de vorige.

## Wachtwoord vergeten

Een beheerder kan je een nieuw wachtwoord geven, maar je berichten blijven vergrendeld. Als je inlogt, heb je drie keuzes:

1. de herstelsleutel;
2. het vorige wachtwoord;
3. opnieuw beginnen met nieuwe sleutels: je ontvangt en verzendt als vanouds, maar de oude berichten kan niemand meer lezen.

## Wat niet beschermd is

- De server ziet een bericht onversleuteld terwijl hij het ontvangt, op spam filtert en verzendt. Dit is geen end-to-endversleuteling.
- Afzender, ontvanger en tijdstip komen in technische logboeken terecht.
- Contacten, labels, filters en instellingen worden niet op deze manier versleuteld.
- Een ingepland bericht wordt door de server verzegeld, omdat die het zonder jou moet verzenden.
- Een doorlopend ontvangen mailbox laat een verzegeld wachtwoord op de server achter, tot je die ontvangst stopt.
- Iemand die de software van de server verandert, zou de wachtwoorden van toekomstige inlogpogingen kunnen buitmaken.
