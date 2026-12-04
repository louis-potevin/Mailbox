<?php

declare(strict_types=1);

/* Demoinnehåll på svenska. Samma nycklar som i SeedData. */

return [
    'folders' => [
        'projects' => 'Projekt',
        'projects_sub' => 'Projekt/Mailbox',
        'invoices' => 'Fakturor',
        'trips' => 'Resor',
    ],

    'labels' => [
        'family' => 'Familj',
        'work' => 'Arbete',
        'topay' => 'Att betala',
    ],

    'external' => [
        'forge' => [
            'from' => 'The Forge',
            'subject' => '[mailbox] Pull request #12 merged',
            'text' => "camille merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it: https://forge.example/mailbox/pull/12",
        ],
        'courrier' => [
            'from' => 'Morgonkuriren',
            'subject' => 'Din pressöversikt på måndag',
            'text' => "Hej,\n\nPå agendan i dag: vintern kommer tidigare än väntat, ett nytt museum öppnar i Bordeaux, och våra tips för att göra dig redo för helgerna.\n\nTrevlig läsning!",
        ],
        'rail' => [
            'from' => 'Rail Express',
            'subject' => 'Din e-biljett Paris → Angoulême',
            'text' => "Hej,\n\nHär är din e-biljett för resan Paris Montparnasse → Angoulême.\nAvgång fredag den 6 december kl. 17.52, vagn 12, plats 64.\n\nVisa biljetten ombord, på din telefon eller utskriven.\n\nTrevlig resa!",
            'attach' => ['e-biljett.pdf'],
        ],
        'mobile' => [
            'from' => 'Clear Mobile',
            'subject' => 'Din faktura för november',
            'text' => "Hej,\n\nDin novemberfaktura på 9,99 € är tillgänglig.\nBeloppet dras från ditt konto den 5 december.\n\nTeamet på Clear Mobile",
            'attach' => ['faktura-november.pdf'],
        ],
        'pass' => [
            'from' => 'Valv',
            'subject' => 'Ny inloggning på Linux',
            'text' => "Vi har upptäckt en ny inloggning på ditt konto från Firefox på Linux, i Frankrike.\n\nOm det var du kan du ignorera det här meddelandet. Annars bör du byta lösenord direkt.",
        ],
        'carnet' => [
            'from' => 'Anteckningsbok',
            'subject' => 'Veckans sammanfattning: 3 sidor uppdaterade',
            'text' => "Så här har det gått till i din arbetsyta den här veckan:\n\n- Produktplanen redigerades av Hugo\n- Roadmap Q1 har 4 nya kommentarer\n- Mötesanteckningarna (måndag) skapades",
        ],
        'librairie' => [
            'from' => 'Centrala Bokhandeln',
            'subject' => 'Din beställning nr 48213 är klar',
            'text' => "Hej,\n\nDin beställning har kommit till butiken:\n- ”Enkelhetens konst”, Dominique Loreau\n- ”Clean Code”, Robert C. Martin\n\nDu kan hämta den tisdag till lördag, kl. 10 till 19.",
        ],
        'meteo' => [
            'from' => 'Vädret i Angoulême',
            'subject' => 'Gul varning: kraftig vind',
            'text' => "Gul varning för kraftig vind i Charente från i kväll kl. 20.\nVindbyar upp till 80 km/h väntas. Var försiktig på vägarna.",
        ],
        'banque' => [
            'from' => 'Min Bank',
            'subject' => 'Ditt kontoutdrag är tillgängligt',
            'text' => "Hej,\n\nDitt kontoutdrag för november finns tillgängligt i din onlinetjänst och som bilaga.",
            'attach' => ['kontoutdrag-november.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => 'Mörkt läge gjort rätt: 7 lärdomar',
            'text' => 'Den här veckan: hur man designar ett mörkt läge som inte bara är inverterade färger, varför kontrastförhållanden spelar roll, och en gratis ikonuppsättning.',
        ],
        'photos' => [
            'from' => 'Mina Foton',
            'subject' => 'Dina minnen från ett år sedan',
            'text' => 'För ett år sedan var du i bergen. Återupplev stunden med dina foton från den 30 november förra året.',
            'attach' => ['minne.png'],
        ],
        'airline' => [
            'from' => 'Flygbolag',
            'subject' => 'Bokningsbekräftelse – Lissabon',
            'text' => "Din flygning till Lissabon är bekräftad.\nUtresa: 14 februari, kl. 7.35. Hemresa: 18 februari, kl. 19.10.\nBokningsreferens: QX7P2L.",
            'attach' => ['bokning-lissabon.pdf'],
        ],
        'superoffers' => [
            'from' => 'Supererbjudanden',
            'subject' => 'Du har VUNNIT en telefon!!! Klicka snabbt',
            'text' => 'Grattis! Du har blivit utvald. Klicka på den här länken inom 24 timmar för att hämta din present: http://super-offers.example/winner',
        ],
        'banksecurity' => [
            'from' => 'Säkerhetstjänst',
            'subject' => 'Ditt konto kommer att spärras',
            'text' => 'Vi har upptäckt ovanlig aktivitet. Bekräfta dina uppgifter inom 48 timmar för att undvika att ditt konto spärras.',
        ],
        'oldforum' => [
            'from' => 'Gammalt Forum',
            'subject' => 'Vi saknar dig!',
            'text' => 'Det var ett tag sedan du besökte forumet. Här är veckans mest populära ämnen.',
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => 'Kvartalsrapport – slutversion',
            'text' => "Hej Bob,\n\nHär är slutversionen av kvartalsrapporten, med siffrorna vi pratade om i måndags. De viktigaste ändringarna finns i intäktsavsnittet och i prognosen för nästa år.\n\nKan du ta en sista titt innan fredag? Om det är okej för dig skickar jag den till styrelsen.\n\nTack!\nAlice",
            'attach' => ['rapport-k4.pdf', 'siffror.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: Kvartalsrapport – slutversion',
            'text' => "Tack Alice, det är väldigt tydligt.\n\nBara en anmärkning: på sidan 4 stämmer inte summan för tredje kvartalet med tabellen i bilagan. Kan du kontrollera det?\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: Kvartalsrapport – slutversion',
            'text' => "Bra fångat, det var ett avrundningsfel i bilagan. Det är åtgärdat, jag skickar den till styrelsen i kväll.\n\nAlice",
        ],
        'dinner' => [
            'subject' => 'Middag på lördag?',
            'text' => "Hej!\n\nVi tänkte gå till den lilla italienska restaurangen nära stationen på lördag kväll, runt kl. 20. Har ni tid?\n\nCamille",
        ],
        'review' => [
            'subject' => 'Anteckningar från designgenomgången',
            'text' => "Hej Camille,\n\nPå det hela taget fungerar trepanelslayouten bra. Några anmärkningar:\n- den kompakta tätheten är lite trång på mobilen;\n- etiketterna skulle bli tydligare med färg i listan;\n- knappen ”Nytt meddelande” bör förbli synlig vid scrollning.\n\nSka vi prata om det i morgon?\nBob",
        ],
        'hike' => [
            'subject' => 'Foton från vandringen',
            'text' => 'Här är fotona från vandringen, det från toppen är min favorit!',
            'attach' => ['topp.png'],
        ],
        'welcome' => [
            'subject' => 'Välkommen till Mailbox',
            'text' => "Hej allihop,\n\nEr nya brevlåda är klar. Ni kan välja tema under Inställningar › Utseende, och servern håller era meddelanden helt privata.\n\nOm ni stöter på problem är det bara att svara på det här meddelandet.\n\nAdministratören",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => 'Uppsägning',
            'text' => "Till den det berör,\n\nJag skriver för att meddela min avsikt att flytta från lägenheten…",
        ],
        'gifts' => [
            'subject' => 'Presenttips',
            'text' => 'Till Léas födelsedag skulle vi kunna…',
        ],
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => 'Morgonkuriren',
            'image_alt' => 'Huvudnyhet',
            'weather_label' => 'Väder',
            'weather_text' => 'Angoulême: 6 °C, skurar',
            'agenda_label' => 'Kalender',
            'agenda_text' => 'Julmarknad från lördag',
            'footer' => 'Du får det här meddelandet eftersom du är prenumerant.',
            'unsubscribe' => 'Avprenumerera',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => 'Mörkt läge gjort rätt',
            'cta' => 'Läs artikeln',
        ],
    ],
    'compose' => [
        'subject' => 'Lördag',
        'text' => 'Hej Camille, lördag kl. 20 passar perfekt. Ska jag boka för fyra?',
    ],
];
