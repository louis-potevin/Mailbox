<?php

declare(strict_types=1);

/* Demo-Inhalte auf Deutsch. Gleiche Schlüssel wie in SeedData. */

return [
    'folders' => [
        'projects' => 'Projekte',
        'projects_sub' => 'Projekte/Mailbox',
        'invoices' => 'Rechnungen',
        'trips' => 'Reisen',
    ],

    'labels' => [
        'family' => 'Familie',
        'work' => 'Arbeit',
        'topay' => 'Zu zahlen',
    ],

    'external' => [
        'forge' => [
            'from' => 'Die Schmiede',
            'subject' => '[mailbox] Pull request #12 merged',
            'text' => "camille merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it: https://forge.example/mailbox/pull/12",
        ],
        'courrier' => [
            'from' => 'Der Morgenkurier',
            'subject' => 'Ihre Presseschau am Montag',
            'text' => "Hallo,\n\nHeute auf dem Programm: Der Winter kommt früher als erwartet, in Bordeaux eröffnet ein neues Museum, und unsere Tipps für die Vorbereitung auf die Feiertage.\n\nViel Spaß beim Lesen!",
        ],
        'rail' => [
            'from' => 'Rail Express',
            'subject' => 'Ihr Online-Ticket Paris → Angoulême',
            'text' => "Hallo,\n\nhier ist Ihr Online-Ticket für die Fahrt Paris Montparnasse → Angoulême.\nAbfahrt Freitag, 6. Dezember um 17:52 Uhr, Wagen 12, Platz 64.\n\nZeigen Sie dieses Ticket an Bord vor, auf Ihrem Handy oder ausgedruckt.\n\nGute Reise!",
            'attach' => ['online-ticket.pdf'],
        ],
        'mobile' => [
            'from' => 'Clear Mobile',
            'subject' => 'Ihre Rechnung für November',
            'text' => "Hallo,\n\nIhre Novemberrechnung über 9,99 € ist verfügbar.\nSie wird am 5. Dezember von Ihrem Konto abgebucht.\n\nIhr Clear-Mobile-Team",
            'attach' => ['rechnung-november.pdf'],
        ],
        'pass' => [
            'from' => 'Tresor',
            'subject' => 'Neue Anmeldung unter Linux',
            'text' => "Wir haben eine neue Anmeldung bei Ihrem Konto über Firefox unter Linux in Frankreich festgestellt.\n\nWenn Sie das waren, können Sie diese Nachricht ignorieren. Andernfalls ändern Sie sofort Ihr Passwort.",
        ],
        'carnet' => [
            'from' => 'Notizbuch',
            'subject' => 'Wochenrückblick: 3 Seiten aktualisiert',
            'text' => "Das ist diese Woche in Ihrem Arbeitsbereich passiert:\n\n- Der Produktplan wurde von Hugo bearbeitet\n- Die Roadmap Q1 hat 4 neue Kommentare\n- Die Besprechungsnotizen (Montag) wurden erstellt",
        ],
        'librairie' => [
            'from' => 'Die Zentralbuchhandlung',
            'subject' => 'Ihre Bestellung Nr. 48213 ist abholbereit',
            'text' => "Hallo,\n\nIhre Bestellung ist im Geschäft eingetroffen:\n- „Die Kunst der Einfachheit“, Dominique Loreau\n- „Clean Code“, Robert C. Martin\n\nSie können sie Dienstag bis Samstag von 10 bis 19 Uhr abholen.",
        ],
        'meteo' => [
            'from' => 'Wetter Angoulême',
            'subject' => 'Warnstufe Gelb: starker Wind',
            'text' => "Warnstufe Gelb wegen starkem Wind in der Charente ab heute Abend 20 Uhr.\nBöen bis zu 80 km/h werden erwartet. Seien Sie vorsichtig auf der Straße.",
        ],
        'banque' => [
            'from' => 'Meine Bank',
            'subject' => 'Ihr Kontoauszug ist verfügbar',
            'text' => "Hallo,\n\nIhr Kontoauszug für November ist in Ihrem Online-Bereich und im Anhang verfügbar.",
            'attach' => ['kontoauszug-november.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => 'Dark Mode richtig gemacht: 7 Lektionen',
            'text' => 'Diese Woche: Wie man einen Dark Mode gestaltet, der nicht nur aus invertierten Farben besteht, warum Kontrastverhältnisse wichtig sind, und ein kostenloses Icon-Set.',
        ],
        'photos' => [
            'from' => 'Meine Fotos',
            'subject' => 'Ihre Erinnerungen von vor einem Jahr',
            'text' => 'Vor einem Jahr waren Sie in den Bergen. Erleben Sie den Moment noch einmal mit Ihren Fotos vom 30. November letzten Jahres.',
            'attach' => ['erinnerung.png'],
        ],
        'airline' => [
            'from' => 'Fluggesellschaft',
            'subject' => 'Buchungsbestätigung – Lissabon',
            'text' => "Ihr Flug nach Lissabon ist bestätigt.\nHinflug: 14. Februar, 7:35 Uhr. Rückflug: 18. Februar, 19:10 Uhr.\nBuchungsreferenz: QX7P2L.",
            'attach' => ['buchung-lissabon.pdf'],
        ],
        'superoffers' => [
            'from' => 'Super Angebote',
            'subject' => 'Sie haben ein Handy GEWONNEN!!! Schnell klicken',
            'text' => 'Herzlichen Glückwunsch! Sie wurden ausgewählt. Klicken Sie innerhalb von 24 Stunden auf diesen Link, um Ihr Geschenk einzufordern: http://super-offers.example/winner',
        ],
        'banksecurity' => [
            'from' => 'Sicherheitsdienst',
            'subject' => 'Ihr Konto wird gesperrt',
            'text' => 'Wir haben ungewöhnliche Aktivitäten festgestellt. Bestätigen Sie Ihre Daten innerhalb von 48 Stunden, um die Sperrung Ihres Kontos zu vermeiden.',
        ],
        'oldforum' => [
            'from' => 'Altes Forum',
            'subject' => 'Wir vermissen Sie!',
            'text' => 'Es ist eine Weile her, seit Sie das Forum besucht haben. Hier sind die beliebtesten Themen der Woche.',
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => 'Quartalsbericht – finale Version',
            'text' => "Hallo Bob,\n\nhier ist die finale Version des Quartalsberichts, mit den Zahlen, über die wir am Montag gesprochen haben. Die wichtigsten Änderungen betreffen den Umsatzteil und die Prognose für das nächste Jahr.\n\nKönntest du vor Freitag noch einen letzten Blick darauf werfen? Wenn es für dich passt, schicke ich ihn an den Vorstand.\n\nDanke!\nAlice",
            'attach' => ['bericht-q4.pdf', 'zahlen.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: Quartalsbericht – finale Version',
            'text' => "Danke Alice, das ist sehr klar.\n\nNur eine Anmerkung: Auf Seite 4 stimmt die Summe des dritten Quartals nicht mit der Tabelle im Anhang überein. Könntest du das prüfen?\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: Quartalsbericht – finale Version',
            'text' => "Gut erkannt, das war ein Rundungsfehler im Anhang. Es ist behoben, ich schicke ihn heute Abend an den Vorstand.\n\nAlice",
        ],
        'dinner' => [
            'subject' => 'Abendessen am Samstag?',
            'text' => "Hallo ihr!\n\nWir dachten daran, am Samstagabend gegen 20 Uhr in das kleine italienische Lokal beim Bahnhof zu gehen. Habt ihr Zeit?\n\nCamille",
        ],
        'review' => [
            'subject' => 'Notizen zum Design-Review',
            'text' => "Hallo Camille,\n\ninsgesamt funktioniert das Drei-Spalten-Layout gut. Ein paar Anmerkungen:\n- die kompakte Dichte ist auf dem Handy etwas eng;\n- die Labels wären in der Liste farbig deutlicher;\n- der Button „Neue Nachricht“ sollte beim Scrollen sichtbar bleiben.\n\nSprechen wir morgen darüber?\nBob",
        ],
        'hike' => [
            'subject' => 'Fotos von der Wanderung',
            'text' => 'Hier sind die Fotos von der Wanderung, das vom Gipfel ist mein Favorit!',
            'attach' => ['gipfel.png'],
        ],
        'welcome' => [
            'subject' => 'Willkommen bei Mailbox',
            'text' => "Hallo zusammen,\n\nIhr neues Postfach ist bereit. Sie können Ihr Design unter Einstellungen › Darstellung wählen, und der Server hält Ihre Nachrichten vollständig privat.\n\nFalls es Probleme gibt, antworten Sie einfach auf diese Nachricht.\n\nDer Administrator",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => 'Kündigung',
            'text' => "Sehr geehrte Damen und Herren,\n\nhiermit teile ich Ihnen meine Absicht mit, die Wohnung zu verlassen …",
        ],
        'gifts' => [
            'subject' => 'Geschenkideen',
            'text' => 'Zu Léas Geburtstag könnten wir …',
        ],
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => 'Der Morgenkurier',
            'image_alt' => 'Titelthema',
            'weather_label' => 'Wetter',
            'weather_text' => 'Angoulême: 6 °C, Schauer',
            'agenda_label' => 'Termine',
            'agenda_text' => 'Weihnachtsmarkt ab Samstag',
            'footer' => 'Sie erhalten diese Nachricht, weil Sie abonniert sind.',
            'unsubscribe' => 'Abbestellen',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => 'Dark Mode richtig gemacht',
            'cta' => 'Artikel lesen',
        ],
    ],
    'compose' => [
        'subject' => 'Samstag',
        'text' => 'Hallo Camille, Samstag um 20 Uhr passt perfekt. Soll ich für vier reservieren?',
    ],
];
