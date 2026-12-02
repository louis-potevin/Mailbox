---
title: Sicherheit
description: Bestätigung in zwei Schritten, App-Passwörter, angemeldete Browser und Ihre Daten.
---
# Sicherheit

Alles finden Sie unter Einstellungen › Sicherheit.

## Passkeys

Mit einem Passkey melden Sie sich per Fingerabdruck, Gesicht oder Geräte-PIN an, ohne Passwort. Er funktioniert nur auf dieser Website: Eine gefälschte Website kann damit nichts anfangen. Danach wird kein Code abgefragt, denn das Gerät hat bereits geprüft, dass Sie es sind.

Erstellen Sie einen unter Einstellungen › Sicherheit › Passkeys. Er entsperrt auch Ihre [verschlüsselten Nachrichten](encryption); dafür brauchen Sie einen aktuellen Browser und ein aktuelles Gerät (WebAuthn-Erweiterung „PRF“). Kann das Gerät das nicht, wird die Erstellung abgelehnt und nichts ändert sich.

Bewahren Sie Ihr Passwort und Ihren Wiederherstellungsschlüssel auf: Sie helfen, wenn Sie das Gerät verlieren.

## Bestätigung in zwei Schritten

Nach Ihrem Passwort beweist ein Code, dass Sie es sind. Drei Methoden, die sich kombinieren lassen:

| Methode | Sicherheit |
| --- | --- |
| Authenticator-App | Am besten: funktioniert offline, nichts abzufangen |
| Code per E-Mail an eine andere Adresse | So sicher wie dieses andere Postfach |
| Code per SMS (wenn der Dienst das anbietet) | Besser als nichts: SMS können abgefangen werden |

Bewahren Sie die zehn **Wiederherstellungscodes** an einem sicheren Ort auf: Jeder öffnet Ihr Konto einmal, falls Sie Ihr Smartphone verlieren. Ein Browser, dem Sie vertrauen, kann den Code 30 Tage lang überspringen.

## E-Mail-Programme

Ein E-Mail-Programm kann nicht nach einem Code fragen. Bis Sie auf **Mail-Anwendungen schützen** klicken, kann es sich weiterhin allein mit Ihrem Passwort verbinden. Danach braucht jedes Programm ein [App-Passwort](apps), und Ihr eigenes Passwort funktioniert nur noch auf dieser Website.

## Angemeldete Browser

Die Liste zeigt jeden Browser mit seiner Adresse und dem Zeitpunkt der letzten Nutzung. Jeder davon lässt sich abmelden. Eine Nachricht informiert Sie über Anmeldungen von einem neuen Gerät und über jede Änderung an Ihrer Sicherheit.

## Ihre Daten

Unter Einstellungen › Ihre Daten exportieren Sie alle Nachrichten und Kontakte und löschen Ihr Konto. Ein gelöschtes Konto wird nach {days} Tagen endgültig entfernt; melden Sie sich vorher an, bleibt es erhalten. Niemand kann die Adresse erneut registrieren.

Von Ihrem Passwort wird nur ein Fingerabdruck aufbewahrt, und zwar vom Mailserver, der es prüft. Eine offene Sitzung hält es mit einem Schlüssel verschlüsselt, den nur Ihr Browser besitzt.
