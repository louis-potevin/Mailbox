---
title: Ein Problem lösen
description: Anmeldung unmöglich, Nachricht nicht erhalten, Senden abgelehnt, Code verloren, Postfach voll und mehr.
---
# Ein Problem lösen

Suchen Sie Ihr Problem über das Feld oben auf der Seite oder gehen Sie diese Liste durch.

## Ich kann mich nicht anmelden

Prüfen Sie die vollständige Adresse (`you@{domain}`) und dann das Passwort mit dem Augensymbol. Nach fünf Versuchen warten Sie 15 Minuten. Haben Sie **Mail-Anwendungen schützen** eingeschaltet, funktioniert Ihr Passwort nur auf dieser Website, nicht in einem Programm.

## Ich habe mein Passwort vergessen

Es ist nirgends gespeichert: Niemand kann es wiederherstellen. Haben Sie einen Passkey, melden Sie sich damit an. Andernfalls kann ein Administrator ein neues festlegen, nachdem er sich vergewissert hat, dass Sie es sind; Ihre Nachrichten fragen dann nach Ihrem [Wiederherstellungsschlüssel](encryption).

## Ich habe mein Smartphone verloren (Bestätigungscode)

Wählen Sie auf dem Code-Bildschirm **Wiederherstellungscode verwenden** oder eine andere Methode, falls Sie eine eingerichtet haben. Haben Sie nichts davon, wenden Sie sich an einen Administrator.

## Der Code der App wird abgelehnt

Die Uhrzeit Ihres Smartphones muss stimmen: Schalten Sie die automatische Uhrzeit ein. Ein Code funktioniert nur einmal: Warten Sie auf den nächsten.

## Ich erhalte den Code per E-Mail oder SMS nicht

Warten Sie eine Minute, sehen Sie im Spam der anderen Adresse nach und wählen Sie dann **Weiteren Code senden**. Nach acht Codes pro Stunde wird der Versand blockiert.

## Eine erwartete Nachricht kommt nicht an

Sehen Sie in Spam, im Papierkorb sowie bei Ihren Filtern und blockierten Absendern nach. Suchen Sie `from:sender` in allen Ordnern. Prüfen Sie, ob Ihr Postfach voll ist. Fragen Sie den Absender, ob er eine Fehlermeldung erhalten hat.

## Meine Nachricht kommt mit einem Fehler zurück

Der Text der Rückmeldung nennt den Grund. „User unknown“: Die Adresse existiert nicht. „Mailbox full“: Das Postfach des Empfängers ist voll. „Message too large“: Die Anhänge sind zu groß. „Blocked“ oder „spam“: Der Server des Empfängers lehnt ab; schreiben Sie einem Administrator.

## Meine Nachrichten landen bei anderen im Spam

Vermeiden Sie Betreffzeilen in Großbuchstaben und Nachrichten, die nur aus einem Bild oder einem Link bestehen. Sind alle betroffen, muss der Administrator die [DNS-Einträge](dns) prüfen.

## Senden blockiert: zu viele Nachrichten

Jeder [Tarif](plans) hat seine Grenze pro Stunde. Warten Sie ein wenig.

## Ein Anhang wird abgelehnt

25 MB pro Nachricht. Für mehr legen Sie die Datei bei einem Dienst zum Teilen ab und senden den Link.

## Mein Postfach ist voll

Leeren Sie Papierkorb und Spam, dann **Aufräumen › Größer als 5 MB**.

## Ich habe versehentlich eine Nachricht gelöscht

Gleich danach **Rückgängig** oder Papierkorb › Wiederherstellen. Eine aus dem Papierkorb gelöschte Nachricht ist verloren.

## Bilder werden nicht angezeigt

Das ist so gewollt: **Bilder anzeigen** in der Nachricht. Unter Einstellungen › Lesen zeigen Sie sie immer an.

## Benachrichtigungen funktionieren nicht

Erlauben Sie sie für diese Website im Browser, schalten Sie sie unter Einstellungen › Lesen ein und lassen Sie einen Tab offen.

## Mein E-Mail-Programm lehnt das Passwort ab

Erstellen Sie ein [App-Passwort](apps). Prüfen Sie IMAP `{host}` Port 993 TLS, SMTP Port 587 STARTTLS und dass der Benutzername die vollständige Adresse ist.

## Ein verbundenes Postfach öffnet sich nicht mehr

Sein Passwort hat sich geändert, oder sein Anbieter verlangt jetzt ein App-Passwort. Einstellungen › Postfächer › Bearbeiten.

## „Der Server existiert nicht“ beim Verbinden eines Postfachs

Prüfen Sie bei Ihrem Anbieter die Schreibweise des IMAP-Servers. Ein Server in einem privaten Netzwerk lässt sich nicht verbinden.

## Eine Übertragung kommt nicht mehr voran

Siehe [Anderes Postfach abrufen](transfer). Manche Anbieter begrenzen die Menge pro Tag: Sie läuft von selbst weiter.

## Ich sehe eine Anmeldung, die ich nicht kenne

Einstellungen › Sicherheit: **Überall sonst abmelden**, Passwort ändern, unbekannte App-Passwörter und Tokens widerrufen, Bestätigung in zwei Schritten einschalten.

## Ich habe eine Nachricht erhalten, die von mir zu kommen scheint

Jeder kann Ihre Adresse in eine Nachricht schreiben. Ist das rote Banner zu sehen, handelt es sich um eine Fälschung. Prüfen Sie trotzdem Ihre angemeldeten Browser.

## Eine Nachricht bedroht mich oder verlangt Geld

Antworten Sie nicht, zahlen Sie nicht, öffnen Sie nichts. **Als Spam melden**. In Frankreich: signal-spam.fr, cybermalveillance.gouv.fr und 33700 für SMS.

## Die API antwortet mit 401

Das Token fehlt, ist falsch, abgelaufen oder widerrufen. Siehe die [API-Fehler](errors).

## Die API antwortet mit 429

Warten Sie die Anzahl Sekunden aus `Retry-After`.

## Mein KI-Assistent verbindet sich nicht

Für einen Online-Assistenten muss die Adresse aus dem Internet erreichbar sein. Prüfen Sie, dass sie auf `/mcp` endet und dass die API eingeschaltet ist. Siehe [KI-Assistenten](mcp).

## Die Website ist langsam oder wird falsch angezeigt

Laden Sie mit `Strg+Shift+R` neu. Schalten Sie Erweiterungen aus, die Seiten verändern. Die Website braucht einen aktuellen Browser.

## Ich möchte mein Konto löschen

Siehe [Ihre Daten](data).
