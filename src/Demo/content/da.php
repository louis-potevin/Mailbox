<?php

declare(strict_types=1);

/* Demoindhold på dansk. Samme nøgler som i SeedData. */

return [
    'folders' => [
        'projects' => 'Projekter',
        'projects_sub' => 'Projekter/Mailbox',
        'invoices' => 'Fakturaer',
        'trips' => 'Rejser',
    ],

    'labels' => [
        'family' => 'Familie',
        'work' => 'Arbejde',
        'topay' => 'Skal betales',
    ],

    'external' => [
        'forge' => [
            'from' => 'The Forge',
            'subject' => '[mailbox] Pull request #12 merged',
            'text' => "camille merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it: https://forge.example/mailbox/pull/12",
        ],
        'courrier' => [
            'from' => 'Morgenkureren',
            'subject' => 'Din presseoversigt om mandagen',
            'text' => "Hej,\n\nPå programmet i dag: vinteren kommer tidligere end ventet, et nyt museum åbner i Bordeaux, og vores tips til at gøre dig klar til julen.\n\nGod fornøjelse med læsningen!",
        ],
        'rail' => [
            'from' => 'Rail Express',
            'subject' => 'Din e-billet Paris → Angoulême',
            'text' => "Hej,\n\nHer er din e-billet til rejsen Paris Montparnasse → Angoulême.\nAfgang fredag den 6. december kl. 17.52, vogn 12, plads 64.\n\nVis denne billet om bord, på din telefon eller udskrevet.\n\nGod rejse!",
            'attach' => ['e-billet.pdf'],
        ],
        'mobile' => [
            'from' => 'Clear Mobile',
            'subject' => 'Din regning for november',
            'text' => "Hej,\n\nDin regning for november på 9,99 € er klar.\nBeløbet trækkes fra din konto den 5. december.\n\nClear Mobile-teamet",
            'attach' => ['faktura-november.pdf'],
        ],
        'pass' => [
            'from' => 'Boks',
            'subject' => 'Ny login på Linux',
            'text' => "Vi har registreret en ny login på din konto fra Firefox på Linux i Frankrig.\n\nHvis det var dig, kan du ignorere denne besked. Ellers skal du ændre din adgangskode med det samme.",
        ],
        'carnet' => [
            'from' => 'Notesbog',
            'subject' => 'Ugens opsummering: 3 sider opdateret',
            'text' => "Her er, hvad der er sket i dit arbejdsområde denne uge:\n\n- Produktplanen blev redigeret af Hugo\n- Roadmap Q1 har 4 nye kommentarer\n- Mødenoterne (mandag) blev oprettet",
        ],
        'librairie' => [
            'from' => 'Den Centrale Boghandel',
            'subject' => 'Din ordre nr. 48213 er klar',
            'text' => "Hej,\n\nDin ordre er ankommet i butikken:\n- »Enkelhedens kunst«, Dominique Loreau\n- »Clean Code«, Robert C. Martin\n\nDu kan hente den fra tirsdag til lørdag, kl. 10 til 19.",
        ],
        'meteo' => [
            'from' => 'Vejret i Angoulême',
            'subject' => 'Gult varsel: kraftig vind',
            'text' => "Gult varsel om kraftig vind i Charente fra i aften kl. 20.\nVindstød op til 80 km/t forventes. Vær forsigtig på vejen.",
        ],
        'banque' => [
            'from' => 'Min Bank',
            'subject' => 'Din kontoudskrift er klar',
            'text' => "Hej,\n\nDin kontoudskrift for november er klar i dit onlineområde og vedhæftet.",
            'attach' => ['kontoudskrift-november.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => 'Mørk tilstand gjort rigtigt: 7 lektioner',
            'text' => 'Denne uge: hvordan man designer en mørk tilstand, der ikke bare er omvendte farver, hvorfor kontrastforhold betyder noget, og et gratis ikonsæt.',
        ],
        'photos' => [
            'from' => 'Mine Billeder',
            'subject' => 'Dine minder fra for et år siden',
            'text' => 'For et år siden var du i bjergene. Genoplev øjeblikket med dine billeder fra den 30. november sidste år.',
            'attach' => ['minde.png'],
        ],
        'airline' => [
            'from' => 'Flyselskab',
            'subject' => 'Bekræftelse af booking – Lissabon',
            'text' => "Din flyvning til Lissabon er bekræftet.\nUdrejse: 14. februar, kl. 7.35. Hjemrejse: 18. februar, kl. 19.10.\nBookingreference: QX7P2L.",
            'attach' => ['booking-lissabon.pdf'],
        ],
        'superoffers' => [
            'from' => 'Super Tilbud',
            'subject' => 'Du har VUNDET en telefon!!! Klik hurtigt',
            'text' => 'Tillykke! Du er blevet udvalgt. Klik på dette link inden for 24 timer for at hente din gave: http://super-offers.example/winner',
        ],
        'banksecurity' => [
            'from' => 'Sikkerhedstjeneste',
            'subject' => 'Din konto vil blive spærret',
            'text' => 'Vi har registreret usædvanlig aktivitet. Bekræft dine oplysninger inden for 48 timer for at undgå, at din konto spærres.',
        ],
        'oldforum' => [
            'from' => 'Gammelt Forum',
            'subject' => 'Vi savner dig!',
            'text' => 'Det er et stykke tid siden, du besøgte forummet. Her er ugens mest populære emner.',
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => 'Kvartalsrapport – endelig version',
            'text' => "Hej Bob,\n\nHer er den endelige version af kvartalsrapporten med de tal, vi talte om i mandags. De vigtigste ændringer er i omsætningsafsnittet og i prognosen for næste år.\n\nKan du kaste et sidste blik på den inden fredag? Hvis det er fint med dig, sender jeg den til bestyrelsen.\n\nTak!\nAlice",
            'attach' => ['rapport-k4.pdf', 'tal.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: Kvartalsrapport – endelig version',
            'text' => "Tak, Alice, det er meget tydeligt.\n\nKun én bemærkning: på side 4 stemmer totalen for tredje kvartal ikke overens med tabellen i bilaget. Kan du tjekke det?\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: Kvartalsrapport – endelig version',
            'text' => "Godt set, det var en afrundingsfejl i bilaget. Det er rettet, jeg sender den til bestyrelsen i aften.\n\nAlice",
        ],
        'dinner' => [
            'subject' => 'Middag på lørdag?',
            'text' => "Hej!\n\nVi tænkte på at tage på den lille italienske restaurant ved stationen lørdag aften omkring kl. 20. Har I tid?\n\nCamille",
        ],
        'review' => [
            'subject' => 'Noter fra designgennemgangen',
            'text' => "Hej Camille,\n\nOverordnet fungerer layoutet med tre ruder godt. Et par bemærkninger:\n- den kompakte tæthed er lidt trang på mobil;\n- etiketterne ville være tydeligere med farve i listen;\n- knappen »Ny besked« bør forblive synlig ved rulning.\n\nSkal vi tale om det i morgen?\nBob",
        ],
        'hike' => [
            'subject' => 'Billeder fra vandreturen',
            'text' => 'Her er billederne fra vandreturen, det fra toppen er min favorit!',
            'attach' => ['top.png'],
        ],
        'welcome' => [
            'subject' => 'Velkommen til Mailbox',
            'text' => "Hej alle sammen,\n\nJeres nye postkasse er klar. I kan vælge jeres tema under Indstillinger › Udseende, og serveren holder jeres beskeder fuldstændig private.\n\nHvis I løber ind i problemer, så svar blot på denne besked.\n\nAdministratoren",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => 'Opsigelse',
            'text' => "Til rette vedkommende,\n\nJeg skriver for at informere om, at jeg agter at fraflytte lejligheden…",
        ],
        'gifts' => [
            'subject' => 'Gaveidéer',
            'text' => 'Til Léas fødselsdag kunne vi…',
        ],
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => 'Morgenkureren',
            'image_alt' => 'Hovedhistorie',
            'weather_label' => 'Vejr',
            'weather_text' => 'Angoulême: 6 °C, byger',
            'agenda_label' => 'Kalender',
            'agenda_text' => 'Julemarked fra lørdag',
            'footer' => 'Du modtager denne besked, fordi du er tilmeldt.',
            'unsubscribe' => 'Afmeld',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => 'Mørk tilstand gjort rigtigt',
            'cta' => 'Læs artiklen',
        ],
    ],
    'compose' => [
        'subject' => 'Lørdag',
        'text' => 'Hej Camille, lørdag kl. 20 passer perfekt. Skal jeg bestille bord til fire?',
    ],
];
