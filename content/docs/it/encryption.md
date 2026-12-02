---
title: Cifratura
description: Chi può leggere i tuoi messaggi, come recuperarli e quali sono i limiti.
---
# Cifratura

## Come funziona

Ogni account ha una coppia di chiavi. Quando arriva un messaggio, viene cifrato con la chiave pubblica; solo la chiave privata lo apre, e questa è bloccata dalla tua password. Le tue [passkey](security), le password per app e i token hanno ciascuno il proprio lucchetto.

Gli amministratori non hanno nessuna di queste chiavi. Non possono né leggere né recuperare i tuoi messaggi, nemmeno se viene loro chiesto. Gli indici del server non conservano oggetto, mittente o testo: la ricerca avviene mentre hai effettuato l'accesso.

## Chiave di recupero

Creala in Impostazioni › Sicurezza e annotala lontano dal computer. Se la tua password viene reimpostata, solo questa chiave, la tua vecchia password o una passkey aprono i tuoi messaggi. Crearne una nuova annulla la precedente.

## Password dimenticata

Un amministratore può darti una nuova password, ma i tuoi messaggi restano bloccati. Quando accedi, hai tre scelte:

1. la chiave di recupero;
2. la vecchia password;
3. ripartire con nuove chiavi: ricevi e invii come prima, ma i vecchi messaggi non possono più essere letti da nessuno.

## Cosa non è coperto

- Il server vede un messaggio in chiaro mentre lo riceve, filtra lo spam e lo invia. Non è una cifratura end-to-end.
- Mittente, destinatario e ora passano nei log tecnici.
- Contatti, etichette, filtri e impostazioni non sono cifrati in questo modo.
- Un messaggio programmato viene sigillato dal server, che deve inviarlo senza di te.
- Una casella ricevuta in modo continuo lascia una password sigillata sul server, finché non la interrompi.
- Chi modificasse il software del server potrebbe prendere le password degli accessi futuri.
