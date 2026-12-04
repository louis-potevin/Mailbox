<?php

declare(strict_types=1);

/* Demonstrační obsah v češtině. Stejné klíče jako v SeedData. */

return [
    'folders' => [
        'projects' => 'Projekty',
        'projects_sub' => 'Projekty/Mailbox',
        'invoices' => 'Faktury',
        'trips' => 'Cestování',
    ],

    'labels' => [
        'family' => 'Rodina',
        'work' => 'Práce',
        'topay' => 'K zaplacení',
    ],

    'external' => [
        'forge' => [
            'from' => 'The Forge',
            'subject' => '[mailbox] Pull request #12 merged',
            'text' => "camille merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it: https://forge.example/mailbox/pull/12",
        ],
        'courrier' => [
            'from' => 'Ranní kurýr',
            'subject' => 'Váš pondělní přehled tisku',
            'text' => "Dobrý den,\n\nDnes na programu: zima přichází dříve, než se čekalo, v Bordeaux se otevírá nové muzeum a naše tipy, jak se připravit na svátky.\n\nPříjemné čtení!",
        ],
        'rail' => [
            'from' => 'Rail Express',
            'subject' => 'Vaše e-jízdenka Paris → Angoulême',
            'text' => "Dobrý den,\n\nZde je vaše e-jízdenka na cestu Paris Montparnasse → Angoulême.\nOdjezd v pátek 6. prosince v 17:52, vagon 12, sedadlo 64.\n\nJízdenku předložte ve vlaku v telefonu nebo vytištěnou.\n\nŠťastnou cestu!",
            'attach' => ['e-jizdenka.pdf'],
        ],
        'mobile' => [
            'from' => 'Clear Mobile',
            'subject' => 'Vaše listopadové vyúčtování',
            'text' => "Dobrý den,\n\nVaše listopadové vyúčtování ve výši 249 Kč je k dispozici.\nČástka bude z vašeho účtu stržena 5. prosince.\n\nTým Clear Mobile",
            'attach' => ['faktura-listopad.pdf'],
        ],
        'pass' => [
            'from' => 'Trezor',
            'subject' => 'Nové přihlášení v systému Linux',
            'text' => "Zaznamenali jsme nové přihlášení k vašemu účtu z prohlížeče Firefox v systému Linux, ve Francii.\n\nPokud jste to byli vy, můžete tuto zprávu ignorovat. Pokud ne, okamžitě si změňte heslo.",
        ],
        'carnet' => [
            'from' => 'Zápisník',
            'subject' => 'Týdenní přehled: aktualizovány 3 stránky',
            'text' => "Zde je přehled dění ve vašem pracovním prostoru tento týden:\n\n- Produktový plán upravil Hugo\n- Plán na 1. čtvrtletí má 4 nové komentáře\n- Vytvořeny poznámky ze schůzky (pondělí)",
        ],
        'librairie' => [
            'from' => 'Ústřední knihkupectví',
            'subject' => 'Vaše objednávka č. 48213 je připravena',
            'text' => "Dobrý den,\n\nVaše objednávka dorazila na prodejnu:\n- „Umění jednoduchosti“, Dominique Loreau\n- „Clean Code“, Robert C. Martin\n\nVyzvednout si ji můžete od úterý do soboty, od 10 do 19 hodin.",
        ],
        'meteo' => [
            'from' => 'Počasí Angoulême',
            'subject' => 'Žlutá výstraha: silný vítr',
            'text' => "Žlutá výstraha před silným větrem v departementu Charente od dnešního večera 20:00.\nOčekávají se poryvy až 80 km/h. Buďte opatrní na silnicích.",
        ],
        'banque' => [
            'from' => 'Moje banka',
            'subject' => 'Váš výpis z účtu je k dispozici',
            'text' => "Dobrý den,\n\nVáš výpis z účtu za listopad je k dispozici ve vašem online prostoru a v příloze.",
            'attach' => ['vypis-listopad.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => 'Tmavý režim správně: 7 lekcí',
            'text' => 'Tento týden: jak navrhnout tmavý režim, který není jen prohozením barev, proč záleží na kontrastních poměrech, a sada ikon zdarma.',
        ],
        'photos' => [
            'from' => 'Moje fotky',
            'subject' => 'Vaše vzpomínky zpřed roku',
            'text' => 'Před rokem jste byli na horách. Oživte si ten okamžik s fotkami z loňského 30. listopadu.',
            'attach' => ['vzpominka.png'],
        ],
        'airline' => [
            'from' => 'Letecká společnost',
            'subject' => 'Potvrzení rezervace – Lisbon',
            'text' => "Váš let do Lisbonu je potvrzen.\nTam: 14. února, 7:35. Zpět: 18. února, 19:10.\nReferenční číslo rezervace: QX7P2L.",
            'attach' => ['rezervace-lisbon.pdf'],
        ],
        'superoffers' => [
            'from' => 'Super Nabídky',
            'subject' => 'VYHRÁLI jste telefon!!! Klikněte rychle',
            'text' => 'Gratulujeme! Byli jste vybráni. Klikněte na tento odkaz do 24 h a vyzvedněte si svůj dárek: http://super-offers.example/winner',
        ],
        'banksecurity' => [
            'from' => 'Bezpečnostní služba',
            'subject' => 'Váš účet bude pozastaven',
            'text' => 'Zjistili jsme neobvyklou aktivitu. Potvrďte své údaje do 48 h, abyste předešli pozastavení svého účtu.',
        ],
        'oldforum' => [
            'from' => 'Staré fórum',
            'subject' => 'Chybíte nám!',
            'text' => 'Už je to nějaký čas, co jste navštívili fórum. Zde jsou nejoblíbenější témata tohoto týdne.',
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => 'Čtvrtletní zpráva – finální verze',
            'text' => "Ahoj Bobe,\n\nTady je finální verze čtvrtletní zprávy s čísly, o kterých jsme mluvili v pondělí. Hlavní změny jsou v části o tržbách a v prognóze na příští rok.\n\nMohl by ses na to naposledy podívat do pátku? Jestli to bude v pořádku, pošlu to představenstvu.\n\nDíky!\nAlice",
            'attach' => ['zprava-Q4.pdf', 'cisla.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: Čtvrtletní zpráva – finální verze',
            'text' => "Díky Alice, je to velmi přehledné.\n\nJen jedna poznámka: na straně 4 nesouhlasí součet za třetí čtvrtletí s tabulkou v příloze. Mohla bys to zkontrolovat?\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: Čtvrtletní zpráva – finální verze',
            'text' => "Dobrý postřeh, byla to chyba zaokrouhlení v příloze. Je to opravené, večer to pošlu představenstvu.\n\nAlice",
        ],
        'dinner' => [
            'subject' => 'Večeře v sobotu?',
            'text' => "Ahoj!\n\nMysleli jsme, že bychom v sobotu večer kolem osmé zašli do té malé italské restaurace u nádraží. Máte čas?\n\nCamille",
        ],
        'review' => [
            'subject' => 'Poznámky z design review',
            'text' => "Ahoj Camille,\n\nCelkově rozvržení do tří panelů funguje dobře. Pár poznámek:\n- kompaktní hustota je na mobilu trochu natěsno;\n- štítky by byly v seznamu přehlednější obarvené;\n- tlačítko „Nová zpráva“ by mělo zůstat viditelné při posouvání.\n\nProbereme to zítra?\nBob",
        ],
        'hike' => [
            'subject' => 'Fotky z výletu',
            'text' => 'Tady jsou fotky z túry, ta z vrcholu je moje nejoblíbenější!',
            'attach' => ['vrchol.png'],
        ],
        'welcome' => [
            'subject' => 'Vítejte v Mailboxu',
            'text' => "Dobrý den všem,\n\nVaše nová schránka je připravena. Motiv si můžete zvolit v Nastavení › Vzhled a server uchovává vaše zprávy zcela důvěrně.\n\nPokud narazíte na jakýkoli problém, stačí na tuto zprávu odpovědět.\n\nSprávce",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => 'Výpověď z nájmu',
            'text' => "Vážená paní, vážený pane,\n\ntímto Vám oznamuji svůj úmysl opustit byt…",
        ],
        'gifts' => [
            'subject' => 'Nápady na dárky',
            'text' => 'K narozeninám pro Léu bychom mohli…',
        ],
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => 'Ranní kurýr',
            'image_alt' => 'Hlavní zpráva',
            'weather_label' => 'Počasí',
            'weather_text' => 'Angoulême: 6 °C, přeháňky',
            'agenda_label' => 'Program',
            'agenda_text' => 'Vánoční trhy od soboty',
            'footer' => 'Tuto zprávu dostáváte, protože jste přihlášeni k odběru.',
            'unsubscribe' => 'Odhlásit odběr',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => 'Tmavý režim správně',
            'cta' => 'Přečíst článek',
        ],
    ],
    'compose' => [
        'subject' => 'Sobota',
        'text' => 'Ahoj Camille, sobota ve 20:00 je ideální. Mám zarezervovat pro čtyři?',
    ],
];
