---
title: Beveiliging
description: Tweestapsverificatie, app-wachtwoorden, ingelogde browsers en je gegevens.
---
# Beveiliging

Alles staat in Instellingen › Beveiliging.

## Passkeys

Met een passkey log je in met je vinger, je gezicht of de code van je apparaat, zonder wachtwoord. Hij werkt alleen op deze site: een nepsite heeft er niets aan. Daarna wordt er geen code gevraagd, omdat het apparaat al heeft gecontroleerd dat jij het bent.

Maak er een aan in Instellingen › Beveiliging › Passkeys. Hij ontgrendelt ook je [versleutelde berichten](encryption), en daarvoor is een recente browser en een recent apparaat nodig (WebAuthn-extensie “PRF”). Kan het apparaat dat niet, dan wordt het aanmaken geweigerd en verandert er niets.

Bewaar je wachtwoord en je herstelsleutel: die helpen als je het apparaat kwijtraakt.

## Tweestapsverificatie

Na je wachtwoord bewijst een code dat jij het bent. Er zijn drie methoden, die je kunt combineren:

| Methode | Sterkte |
| --- | --- |
| Authenticator-app | Het best: werkt offline, niets te onderscheppen |
| Code per e-mail, naar een ander adres | Zo veilig als die andere mailbox |
| Code per sms (als de dienst dat aanbiedt) | Beter dan niets: sms-berichten kunnen worden gekaapt |

Bewaar de tien **herstelcodes** op een veilige plek: elk ervan opent je account één keer als je je telefoon kwijtraakt. Een browser die je vertrouwt, kan de code 30 dagen overslaan.

## Mailprogramma's

Een mailprogramma kan niet om een code vragen. Tot je op **Mail-apps beschermen** drukt, kan het nog met alleen je wachtwoord verbinding maken. Daarna heeft elk programma een [app-wachtwoord](apps) nodig, en werkt je eigen wachtwoord alleen nog op deze site.

## Ingelogde browsers

De lijst toont elke browser met zijn adres en wanneer hij voor het laatst is gebruikt. Je kunt elk ervan uitloggen. Een bericht laat je weten wanneer er vanaf een nieuw apparaat is ingelogd, en bij elke wijziging aan je beveiliging.

## Je gegevens

Instellingen › Je gegevens exporteert alle berichten en contacten, en verwijdert je account. Een verwijderd account wordt na {days} dagen gewist; log je daarvoor in, dan blijft het bestaan. Niemand kan het adres opnieuw registreren.

Van je wachtwoord wordt alleen een vingerafdruk bewaard, door de mailserver die het controleert. Een open sessie bewaart het versleuteld met een sleutel die alleen je browser heeft.
