<?php

declare(strict_types=1);

/* Contenuto dimostrativo in italiano. Stesse chiavi di SeedData. */

return [
    'folders' => [
        'projects' => 'Progetti',
        'projects_sub' => 'Progetti/Mailbox',
        'invoices' => 'Fatture',
        'trips' => 'Viaggi',
    ],

    'labels' => [
        'family' => 'Famiglia',
        'work' => 'Lavoro',
        'topay' => 'Da pagare',
    ],

    'external' => [
        'forge' => [
            'from' => 'The Forge',
            'subject' => '[mailbox] Pull request #12 merged',
            'text' => "camille merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it: https://forge.example/mailbox/pull/12",
        ],
        'courrier' => [
            'from' => 'Il Corriere del Mattino',
            'subject' => 'La tua rassegna stampa del lunedì',
            'text' => "Ciao,\n\nOggi in programma: l'inverno arriva prima del previsto, apre un nuovo museo a Bordeaux e i nostri consigli per prepararsi alle feste.\n\nBuona lettura!",
        ],
        'rail' => [
            'from' => 'Rail Express',
            'subject' => 'Il tuo biglietto elettronico Paris → Angoulême',
            'text' => "Ciao,\n\nEcco il tuo biglietto elettronico per la tratta Paris Montparnasse → Angoulême.\nPartenza venerdì 6 dicembre alle 17:52, carrozza 12, posto 64.\n\nMostra questo biglietto a bordo, sul telefono o stampato.\n\nBuon viaggio!",
            'attach' => ['biglietto-elettronico.pdf'],
        ],
        'mobile' => [
            'from' => 'Clear Mobile',
            'subject' => 'La tua fattura di novembre',
            'text' => "Ciao,\n\nLa tua fattura di novembre per un importo di 9,99 € è disponibile.\nVerrà addebitata sul tuo conto il 5 dicembre.\n\nIl team di Clear Mobile",
            'attach' => ['fattura-novembre.pdf'],
        ],
        'pass' => [
            'from' => 'Vault',
            'subject' => 'Nuovo accesso su Linux',
            'text' => "Abbiamo rilevato un nuovo accesso al tuo account da Firefox su Linux, in Francia.\n\nSe sei stato tu, puoi ignorare questo messaggio. In caso contrario, cambia subito la password.",
        ],
        'carnet' => [
            'from' => 'Notebook',
            'subject' => 'Riepilogo della settimana: 3 pagine aggiornate',
            'text' => "Ecco cosa è successo nel tuo spazio questa settimana:\n\n- Il piano di prodotto è stato modificato da Hugo\n- La roadmap T1 ha 4 nuovi commenti\n- Sono state create le note della riunione (lunedì)",
        ],
        'librairie' => [
            'from' => 'La Libreria Centrale',
            'subject' => 'Il tuo ordine n. 48213 è pronto',
            'text' => "Ciao,\n\nIl tuo ordine è arrivato in negozio:\n- «L'arte della semplicità», Dominique Loreau\n- «Clean Code», Robert C. Martin\n\nPuoi ritirarlo dal martedì al sabato, dalle 10:00 alle 19:00.",
        ],
        'meteo' => [
            'from' => 'Meteo Angoulême',
            'subject' => 'Allerta gialla: vento forte',
            'text' => "Allerta gialla per vento forte nella Charente a partire da stasera alle 20:00.\nPreviste raffiche fino a 80 km/h. Prudenza alla guida.",
        ],
        'banque' => [
            'from' => 'La Mia Banca',
            'subject' => 'Il tuo estratto conto è disponibile',
            'text' => "Ciao,\n\nIl tuo estratto conto del mese di novembre è disponibile nella tua area personale e in allegato.",
            'attach' => ['estratto-conto-novembre.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => 'La modalità scura fatta bene: 7 lezioni',
            'text' => 'Questa settimana: come progettare una modalità scura che non sia solo un\'inversione di colori, perché contano i rapporti di contrasto e un set di icone gratuito.',
        ],
        'photos' => [
            'from' => 'Le Mie Foto',
            'subject' => 'I tuoi ricordi di un anno fa',
            'text' => 'Un anno fa eri in montagna. Rivivi quel momento con le tue foto dello scorso 30 novembre.',
            'attach' => ['ricordo.png'],
        ],
        'airline' => [
            'from' => 'Compagnia Aerea',
            'subject' => 'Conferma di prenotazione – Lisbon',
            'text' => "Il tuo volo per Lisbon è confermato.\nAndata: 14 febbraio, 7:35. Ritorno: 18 febbraio, 19:10.\nCodice di prenotazione: QX7P2L.",
            'attach' => ['prenotazione-lisbon.pdf'],
        ],
        'superoffers' => [
            'from' => 'Super Offerte',
            'subject' => 'Hai VINTO un telefono!!! Clicca subito',
            'text' => 'Congratulazioni! Sei stato selezionato. Clicca su questo link entro 24 ore per richiedere il tuo regalo: http://super-offers.example/winner',
        ],
        'banksecurity' => [
            'from' => 'Servizio Sicurezza',
            'subject' => 'Il tuo account sta per essere sospeso',
            'text' => 'Abbiamo rilevato un\'attività insolita. Conferma i tuoi dati entro 48 ore per evitare la sospensione del tuo account.',
        ],
        'oldforum' => [
            'from' => 'Vecchio Forum',
            'subject' => 'Ci manchi!',
            'text' => "È da un po' che non visiti il forum. Ecco gli argomenti più popolari della settimana.",
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => 'Report trimestrale – versione finale',
            'text' => "Ciao Bob,\n\nEcco la versione finale del report trimestrale, con i dati di cui abbiamo parlato lunedì. Le principali modifiche riguardano la sezione dei ricavi e le previsioni per l'anno prossimo.\n\nRiesci a dargli un'ultima occhiata entro venerdì? Se per te va bene, lo invio al consiglio.\n\nGrazie!\nAlice",
            'attach' => ['report-T4.pdf', 'dati.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: Report trimestrale – versione finale',
            'text' => "Grazie Alice, è molto chiaro.\n\nSolo un'osservazione: a pagina 4, il totale del terzo trimestre non corrisponde alla tabella in appendice. Puoi verificare?\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: Report trimestrale – versione finale',
            'text' => "Ben visto, era un errore di arrotondamento in appendice. È corretto, lo invio al consiglio stasera.\n\nAlice",
        ],
        'dinner' => [
            'subject' => 'Cena sabato?',
            'text' => "Ciao!\n\nStavamo pensando di andare nel piccolo ristorante italiano vicino alla stazione sabato sera, verso le 20:00. Siete liberi?\n\nCamille",
        ],
        'review' => [
            'subject' => 'Note della design review',
            'text' => "Ciao Camille,\n\nNel complesso il layout a tre pannelli funziona bene. Qualche osservazione:\n- la densità compatta è un po' stretta su mobile;\n- le etichette sarebbero più chiare colorate nell'elenco;\n- il pulsante «Nuovo messaggio» dovrebbe restare visibile durante lo scorrimento.\n\nNe parliamo domani?\nBob",
        ],
        'hike' => [
            'subject' => 'Foto dell\'escursione',
            'text' => 'Ecco le foto dell\'escursione, quella della vetta è la mia preferita!',
            'attach' => ['vetta.png'],
        ],
        'welcome' => [
            'subject' => 'Benvenuto su Mailbox',
            'text' => "Ciao a tutti,\n\nLa vostra nuova casella di posta è pronta. Potete scegliere il tema in Impostazioni › Aspetto, e il server mantiene i vostri messaggi in totale riservatezza.\n\nIn caso di problemi, rispondete semplicemente a questo messaggio.\n\nL'amministratore",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => 'Preavviso di disdetta',
            'text' => "Spettabile,\n\nCon la presente comunico la mia intenzione di lasciare l'alloggio…",
        ],
        'gifts' => [
            'subject' => 'Idee regalo',
            'text' => 'Per il compleanno di Léa, potremmo…',
        ],
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => 'Il Corriere del Mattino',
            'image_alt' => 'In primo piano',
            'weather_label' => 'Meteo',
            'weather_text' => 'Angoulême: 6 °C, rovesci',
            'agenda_label' => 'Agenda',
            'agenda_text' => 'Mercatino di Natale da sabato',
            'footer' => 'Ricevi questo messaggio perché sei iscritto.',
            'unsubscribe' => 'Annulla iscrizione',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => 'La modalità scura fatta bene',
            'cta' => 'Leggi l\'articolo',
        ],
    ],
    'compose' => [
        'subject' => 'Sabato',
        'text' => 'Ciao Camille, sabato alle 20 è perfetto. Prenoto per quattro?',
    ],
];
