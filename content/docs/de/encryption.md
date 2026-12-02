---
title: Verschlüsselung
description: Wer Ihre Nachrichten lesen kann, wie Sie sie wiederherstellen und wo die Grenzen liegen.
---
# Verschlüsselung

## So funktioniert es

Jedes Konto hat ein Schlüsselpaar. Kommt eine Nachricht an, wird sie mit dem öffentlichen Schlüssel verschlüsselt; nur der private Schlüssel öffnet sie, und dieser ist durch Ihr Passwort gesperrt. Ihre [Passkeys](security), App-Passwörter und Tokens haben jeweils ihr eigenes Schloss.

Administratoren haben keinen dieser Schlüssel. Sie können Ihre Nachrichten weder lesen noch herausgeben, auch nicht auf Anfrage. Die Indizes des Servers enthalten keinen Betreff, keinen Absender und keinen Text: Die Suche läuft, während Sie angemeldet sind.

## Wiederherstellungsschlüssel

Erstellen Sie ihn unter Einstellungen › Sicherheit und notieren Sie ihn an einem Ort fern von Ihrem Computer. Wird Ihr Passwort zurückgesetzt, öffnen nur dieser Schlüssel, Ihr früheres Passwort oder ein Passkey Ihre Nachrichten. Wenn Sie einen neuen erstellen, wird der vorherige ungültig.

## Passwort vergessen

Ein Administrator kann Ihnen ein neues Passwort geben, aber Ihre Nachrichten bleiben gesperrt. Bei der Anmeldung haben Sie drei Möglichkeiten:

1. der Wiederherstellungsschlüssel;
2. das frühere Passwort;
3. mit neuen Schlüsseln neu beginnen: Sie empfangen und senden wie bisher, aber die alten Nachrichten kann niemand mehr lesen.

## Was nicht abgedeckt ist

- Der Server sieht eine Nachricht im Klartext, während er sie empfängt, auf Spam prüft und versendet. Es handelt sich nicht um Ende-zu-Ende-Verschlüsselung.
- Absender, Empfänger und Uhrzeit erscheinen in technischen Protokollen.
- Kontakte, Labels, Filter und Einstellungen werden nicht auf diese Weise verschlüsselt.
- Eine geplante Nachricht wird vom Server versiegelt, weil er sie ohne Sie senden muss.
- Ein fortlaufend abgerufenes Postfach hinterlässt ein versiegeltes Passwort auf dem Server, bis Sie den Abruf stoppen.
- Wer die Software des Servers verändert, könnte die Passwörter künftiger Anmeldungen abgreifen.
