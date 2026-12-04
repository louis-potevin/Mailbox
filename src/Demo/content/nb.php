<?php

declare(strict_types=1);

/* Demoinnhold på norsk bokmål. Samme nøkler som i SeedData. */

return [
    'folders' => [
        'projects' => 'Prosjekter',
        'projects_sub' => 'Prosjekter/Mailbox',
        'invoices' => 'Fakturaer',
        'trips' => 'Reiser',
    ],

    'labels' => [
        'family' => 'Familie',
        'work' => 'Arbeid',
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
            'subject' => 'Din presseoversikt på mandag',
            'text' => "Hei,\n\nPå dagsordenen i dag: vinteren kommer tidligere enn ventet, et nytt museum åpner i Bordeaux, og tipsene våre for å gjøre deg klar til høytiden.\n\nGod lesing!",
        ],
        'rail' => [
            'from' => 'Rail Express',
            'subject' => 'Din e-billett Paris → Angoulême',
            'text' => "Hei,\n\nHer er e-billetten din for reisen Paris Montparnasse → Angoulême.\nAvgang fredag 6. desember kl. 17.52, vogn 12, plass 64.\n\nVis denne billetten om bord, på telefonen eller utskrevet.\n\nGod reise!",
            'attach' => ['e-billett.pdf'],
        ],
        'mobile' => [
            'from' => 'Clear Mobile',
            'subject' => 'Din regning for november',
            'text' => "Hei,\n\nNovemberregningen din på 9,99 € er klar.\nBeløpet trekkes fra kontoen din 5. desember.\n\nClear Mobile-teamet",
            'attach' => ['faktura-november.pdf'],
        ],
        'pass' => [
            'from' => 'Hvelv',
            'subject' => 'Ny innlogging på Linux',
            'text' => "Vi har registrert en ny innlogging på kontoen din fra Firefox på Linux, i Frankrike.\n\nHvis det var deg, kan du se bort fra denne meldingen. Hvis ikke, bytt passord med en gang.",
        ],
        'carnet' => [
            'from' => 'Notatbok',
            'subject' => 'Ukens oppsummering: 3 sider oppdatert',
            'text' => "Her er det som har skjedd i arbeidsområdet ditt denne uken:\n\n- Produktplanen ble redigert av Hugo\n- Veikartet Q1 har 4 nye kommentarer\n- Møtenotatene (mandag) ble opprettet",
        ],
        'librairie' => [
            'from' => 'Sentrumsbokhandelen',
            'subject' => 'Bestillingen din nr. 48213 er klar',
            'text' => "Hei,\n\nBestillingen din har kommet til butikken:\n- «Enkelhetens kunst», Dominique Loreau\n- «Clean Code», Robert C. Martin\n\nDu kan hente den tirsdag til lørdag, kl. 10 til 19.",
        ],
        'meteo' => [
            'from' => 'Været i Angoulême',
            'subject' => 'Gult farevarsel: sterk vind',
            'text' => "Gult farevarsel om sterk vind i Charente fra i kveld kl. 20.\nVindkast opp mot 80 km/t er ventet. Vær forsiktig på veien.",
        ],
        'banque' => [
            'from' => 'Min Bank',
            'subject' => 'Kontoutskriften din er klar',
            'text' => "Hei,\n\nKontoutskriften din for november er klar i nettløsningen din og vedlagt.",
            'attach' => ['kontoutskrift-november.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => 'Mørk modus gjort riktig: 7 lærdommer',
            'text' => 'Denne uken: hvordan du designer en mørk modus som ikke bare er inverterte farger, hvorfor kontrastforhold er viktige, og et gratis ikonsett.',
        ],
        'photos' => [
            'from' => 'Bildene Mine',
            'subject' => 'Minnene dine fra for ett år siden',
            'text' => 'For ett år siden var du i fjellet. Gjenopplev øyeblikket med bildene dine fra 30. november i fjor.',
            'attach' => ['minne.png'],
        ],
        'airline' => [
            'from' => 'Flyselskap',
            'subject' => 'Bekreftelse av bestilling – Lisboa',
            'text' => "Flyreisen din til Lisboa er bekreftet.\nUtreise: 14. februar, kl. 7.35. Hjemreise: 18. februar, kl. 19.10.\nBestillingsreferanse: QX7P2L.",
            'attach' => ['bestilling-lisboa.pdf'],
        ],
        'superoffers' => [
            'from' => 'Supertilbud',
            'subject' => 'Du har VUNNET en telefon!!! Klikk raskt',
            'text' => 'Gratulerer! Du er valgt ut. Klikk på denne lenken innen 24 timer for å hente gaven din: http://super-offers.example/winner',
        ],
        'banksecurity' => [
            'from' => 'Sikkerhetstjeneste',
            'subject' => 'Kontoen din vil bli sperret',
            'text' => 'Vi har oppdaget uvanlig aktivitet. Bekreft opplysningene dine innen 48 timer for å unngå at kontoen din sperres.',
        ],
        'oldforum' => [
            'from' => 'Gammelt Forum',
            'subject' => 'Vi savner deg!',
            'text' => 'Det er en stund siden du besøkte forumet. Her er ukens mest populære emner.',
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => 'Kvartalsrapport – endelig versjon',
            'text' => "Hei Bob,\n\nHer er den endelige versjonen av kvartalsrapporten, med tallene vi snakket om på mandag. De viktigste endringene er i inntektsdelen og i prognosen for neste år.\n\nKan du ta en siste titt før fredag? Hvis det passer for deg, sender jeg den til styret.\n\nTakk!\nAlice",
            'attach' => ['rapport-k4.pdf', 'tall.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: Kvartalsrapport – endelig versjon',
            'text' => "Takk Alice, det er veldig tydelig.\n\nBare én merknad: på side 4 stemmer ikke totalen for tredje kvartal med tabellen i vedlegget. Kan du sjekke det?\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: Kvartalsrapport – endelig versjon',
            'text' => "Godt fanget, det var en avrundingsfeil i vedlegget. Det er rettet, jeg sender den til styret i kveld.\n\nAlice",
        ],
        'dinner' => [
            'subject' => 'Middag på lørdag?',
            'text' => "Hei!\n\nVi tenkte å dra til den lille italienske restauranten ved stasjonen lørdag kveld, rundt kl. 20. Har dere tid?\n\nCamille",
        ],
        'review' => [
            'subject' => 'Notater fra designgjennomgangen',
            'text' => "Hei Camille,\n\nStort sett fungerer trepanelsoppsettet godt. Noen merknader:\n- den kompakte tettheten er litt trang på mobil;\n- etikettene ville blitt tydeligere med farge i listen;\n- knappen «Ny melding» bør forbli synlig når man blar.\n\nSkal vi snakke om det i morgen?\nBob",
        ],
        'hike' => [
            'subject' => 'Bilder fra turen',
            'text' => 'Her er bildene fra fotturen, det fra toppen er favoritten min!',
            'attach' => ['topp.png'],
        ],
        'welcome' => [
            'subject' => 'Velkommen til Mailbox',
            'text' => "Hei alle sammen,\n\nDen nye postkassen deres er klar. Dere kan velge tema under Innstillinger › Utseende, og serveren holder meldingene deres helt private.\n\nHvis dere støter på problemer, er det bare å svare på denne meldingen.\n\nAdministratoren",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => 'Oppsigelse',
            'text' => "Til den det måtte angå,\n\nJeg skriver for å informere om at jeg har til hensikt å flytte fra leiligheten …",
        ],
        'gifts' => [
            'subject' => 'Gavetips',
            'text' => 'Til Léas bursdag kunne vi …',
        ],
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => 'Morgenkureren',
            'image_alt' => 'Hovedsak',
            'weather_label' => 'Vær',
            'weather_text' => 'Angoulême: 6 °C, byger',
            'agenda_label' => 'Kalender',
            'agenda_text' => 'Julemarked fra lørdag',
            'footer' => 'Du mottar denne meldingen fordi du er abonnent.',
            'unsubscribe' => 'Meld av',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => 'Mørk modus gjort riktig',
            'cta' => 'Les artikkelen',
        ],
    ],
    'compose' => [
        'subject' => 'Lørdag',
        'text' => 'Hei Camille, lørdag kl. 20 passer perfekt. Skal jeg bestille bord til fire?',
    ],
];
