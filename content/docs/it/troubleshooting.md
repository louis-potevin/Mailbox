---
title: Risolvere un problema
description: Accesso impossibile, messaggio non ricevuto, invio rifiutato, codice perso, casella piena e altro.
---
# Risolvere un problema

Cerca il tuo problema con il campo in cima alla pagina, o scorri questo elenco.

## Non riesco ad accedere

Controlla l'indirizzo completo (`you@{domain}`), poi la password con l'icona a forma di occhio. Dopo cinque tentativi, attendi 15 minuti. Se hai attivato **Proteggi le app di posta**, la tua password funziona solo su questo sito, non in un programma.

## Ho dimenticato la password

Non è salvata da nessuna parte: nessuno può recuperarla. Se hai una passkey, accedi con quella. Altrimenti un amministratore può impostarne una nuova, dopo aver verificato che sei tu; i tuoi messaggi ti chiederanno poi la [chiave di recupero](encryption).

## Ho perso il telefono (codice di verifica)

Nella schermata del codice, **Usa un codice di recupero**, o un altro metodo se ne hai configurato uno. Senza nessuno di questi, contatta un amministratore.

## Il codice dell'app viene rifiutato

L'ora del telefono deve essere esatta: attiva l'ora automatica. Un codice funziona una sola volta: attendi il successivo.

## Non ricevo il codice via email o SMS

Attendi un minuto, guarda nello spam dell'altro indirizzo, poi **Invia un altro codice**. Oltre otto codici all'ora, l'invio viene bloccato.

## Un messaggio atteso non arriva

Guarda in Spam, nel Cestino, nei tuoi filtri e nei mittenti bloccati. Cerca `from:sender` in tutte le cartelle. Controlla che la tua casella non sia piena. Chiedi al mittente se ha ricevuto un messaggio di errore.

## Il mio messaggio torna indietro con un errore

Il testo del messaggio di ritorno indica il motivo. "User unknown": l'indirizzo non esiste. "Mailbox full": la casella del destinatario è piena. "Message too large": allegati troppo pesanti. "Blocked" o "spam": il server del destinatario rifiuta il messaggio; scrivi a un amministratore.

## I miei messaggi finiscono nello spam degli altri

Evita oggetti in maiuscolo e messaggi con solo un'immagine o un link. Se il problema riguarda tutti, l'amministratore deve controllare i [record DNS](dns).

## Invio bloccato: troppi messaggi

Ogni [piano](plans) ha il suo limite orario. Attendi un po'.

## Un allegato viene rifiutato

25 MB per messaggio. Per file più grandi, caricali su un servizio di condivisione e invia il link.

## La mia casella è piena

Svuota il Cestino e lo Spam, poi **Pulizia › Più grandi di 5 MB**.

## Ho eliminato un messaggio per errore

**Annulla** subito dopo, oppure Cestino › Ripristina. Un messaggio eliminato dal Cestino è perso.

## Le immagini non si vedono

È voluto: **Mostra immagini** nel messaggio. Impostazioni › Lettura per mostrarle sempre.

## Le notifiche non funzionano

Consentile per questo sito nel browser, attivale in Impostazioni › Lettura e tieni aperta una scheda.

## Il mio programma di posta rifiuta la password

Crea una [password per app](apps). Controlla IMAP `{host}` porta 993 TLS, SMTP porta 587 STARTTLS, e che il nome utente sia l'indirizzo completo.

## Una casella collegata non si apre più

La sua password è cambiata, oppure il suo provider ora richiede una password per app. Impostazioni › Caselle di posta › Modifica.

## "Il server non esiste" quando collego una casella

Verifica con il tuo provider come si scrive il server IMAP. Un server su una rete privata non può essere collegato.

## Un trasferimento non avanza più

Vedi [Ricevi un'altra casella](transfer). Alcuni provider limitano il volume giornaliero: riprende da solo.

## Vedo un accesso che non riconosco

Impostazioni › Sicurezza: **Esci da tutti gli altri**, cambia la password, revoca le password per app e i token sconosciuti, attiva la verifica in due passaggi.

## Ho ricevuto un messaggio che sembra arrivare da me

Chiunque può scrivere il tuo indirizzo in un messaggio. Se c'è il banner rosso, è un falso. Controlla comunque i tuoi browser connessi.

## Un messaggio mi minaccia o mi chiede soldi

Non rispondere, non pagare, non aprire nulla. **Segnala come spam**. In Francia: signal-spam.fr, cybermalveillance.gouv.fr e il 33700 per gli SMS.

## L'API risponde 401

Il token manca, è sbagliato, scaduto o revocato. Vedi gli [errori dell'API](errors).

## L'API risponde 429

Attendi il numero di secondi indicato in `Retry-After`.

## Il mio assistente IA non si collega

Per un assistente online, l'indirizzo deve essere raggiungibile da internet. Controlla che finisca con `/mcp` e che l'API sia attiva. Vedi [Assistenti IA](mcp).

## Il sito è lento o si vede male

Ricarica con `Ctrl+Shift+R`. Disattiva le estensioni che modificano le pagine. Il sito richiede un browser recente.

## Voglio eliminare il mio account

Vedi [I tuoi dati](data).
