---
title: Een probleem oplossen
description: Kan niet inloggen, bericht niet ontvangen, verzenden geweigerd, code kwijt, volle mailbox, en meer.
---
# Een probleem oplossen

Zoek je probleem met het veld bovenaan de pagina, of blader door deze lijst.

## Ik kan niet inloggen

Controleer het volledige adres (`you@{domain}`) en daarna het wachtwoord met het oogpictogram. Na vijf pogingen moet je 15 minuten wachten. Heb je **Mail-apps beschermen** aangezet, dan werkt je wachtwoord alleen op deze site, niet in een programma.

## Ik ben mijn wachtwoord vergeten

Het wordt nergens opgeslagen: niemand kan het terughalen. Heb je een passkey, log daar dan mee in. Zo niet, dan kan een beheerder een nieuw wachtwoord instellen, nadat die heeft gecontroleerd dat jij het bent; je berichten vragen dan om je [herstelsleutel](encryption).

## Ik ben mijn telefoon kwijt (verificatiecode)

Kies op het codescherm **Een herstelcode gebruiken**, of een andere methode als je die hebt ingesteld. Heb je geen van beide, neem dan contact op met een beheerder.

## De code van de app wordt geweigerd

De tijd van je telefoon moet precies kloppen: zet automatische tijd aan. Een code werkt maar één keer: wacht op de volgende.

## Ik krijg de code niet per e-mail of sms

Wacht een minuut, kijk in de spam van het andere adres, en kies dan **Nog een code sturen**. Na acht codes per uur wordt verzenden geblokkeerd.

## Een verwacht bericht komt niet aan

Kijk in Spam, Prullenbak, en bij je filters en geblokkeerde afzenders. Zoek `from:sender` in alle mappen. Controleer of je mailbox niet vol is. Vraag de afzender of die een foutmelding heeft gekregen.

## Mijn bericht komt terug met een fout

De tekst van de foutmelding geeft de reden. "User unknown": het adres bestaat niet. "Mailbox full": de mailbox van de ontvanger is vol. "Message too large": de bijlagen zijn te zwaar. "Blocked" of "spam": de server van de ontvanger weigert; schrijf een beheerder.

## Mijn berichten belanden in de spam van anderen

Vermijd onderwerpen in hoofdletters en berichten met alleen een afbeelding of een link. Heeft iedereen er last van, dan moet de beheerder de [DNS-records](dns) controleren.

## Verzenden geblokkeerd: te veel berichten

Elk [abonnement](plans) heeft een limiet per uur. Wacht even.

## Een bijlage wordt geweigerd

25 MB per bericht. Voor meer zet je het bestand op een deeldienst en stuur je de link.

## Mijn mailbox is vol

Leeg de Prullenbak en Spam, en kies dan **Opruimen › Groter dan 5 MB**.

## Ik heb per ongeluk een bericht verwijderd

Meteen daarna **Ongedaan maken**, of Prullenbak › Herstellen. Een bericht dat uit de Prullenbak is verwijderd, is weg.

## Afbeeldingen worden niet getoond

Dat is de bedoeling: **Afbeeldingen tonen** in het bericht. Instellingen › Lezen om ze altijd te tonen.

## Meldingen werken niet

Sta ze in de browser toe voor deze site, zet ze aan in Instellingen › Lezen, en houd een tabblad open.

## Mijn mailprogramma weigert het wachtwoord

Maak een [app-wachtwoord](apps) aan. Controleer IMAP `{host}` poort 993 TLS, SMTP poort 587 STARTTLS, en dat de gebruikersnaam het volledige adres is.

## Een gekoppelde mailbox gaat niet meer open

Het wachtwoord ervan is veranderd, of de provider vereist nu een app-wachtwoord. Instellingen › Mailboxen › Bewerken.

## "De server bestaat niet" bij het koppelen van een mailbox

Controleer bij je provider hoe de IMAP-server gespeld wordt. Een server op een privénetwerk kan niet worden gekoppeld.

## Een overdracht schiet niet meer op

Zie [Een andere mailbox ontvangen](transfer). Sommige providers beperken de hoeveelheid per dag: de overdracht gaat vanzelf weer verder.

## Ik zie een inlog die ik niet herken

Instellingen › Beveiliging: **Overal elders uitloggen**, wijzig je wachtwoord, trek onbekende app-wachtwoorden en tokens in, zet tweestapsverificatie aan.

## Ik heb een bericht gekregen dat van mezelf lijkt te komen

Iedereen kan jouw adres in een bericht zetten. Staat de rode balk erbij, dan is het nep. Controleer voor de zekerheid toch je ingelogde browsers.

## Een bericht bedreigt me of vraagt om geld

Antwoord niet, betaal niet, open niets. **Melden als spam**. In Frankrijk: signal-spam.fr, cybermalveillance.gouv.fr en 33700 voor sms-berichten.

## De API antwoordt 401

Het token ontbreekt, is onjuist, verlopen of ingetrokken. Zie de [API-fouten](errors).

## De API antwoordt 429

Wacht het aantal seconden dat in `Retry-After` staat.

## Mijn AI-assistent maakt geen verbinding

Voor een online assistent moet het adres vanaf internet bereikbaar zijn. Controleer dat het eindigt op `/mcp`, en dat de API aanstaat. Zie [AI-assistenten](mcp).

## De site is traag of wordt slecht weergegeven

Laad opnieuw met `Ctrl+Shift+R`. Zet extensies uit die pagina's veranderen. De site heeft een recente browser nodig.

## Ik wil mijn account verwijderen

Zie [Je gegevens](data).
