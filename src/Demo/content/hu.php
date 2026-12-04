<?php

declare(strict_types=1);

/* Bemutató tartalom magyarul. Ugyanazok a kulcsok, mint a SeedData osztályban. */

return [
    'folders' => [
        'projects' => 'Projektek',
        'projects_sub' => 'Projektek/Mailbox',
        'invoices' => 'Számlák',
        'trips' => 'Utazások',
    ],

    'labels' => [
        'family' => 'Család',
        'work' => 'Munka',
        'topay' => 'Fizetendő',
    ],

    'external' => [
        'forge' => [
            'from' => 'A Kovácsműhely',
            'subject' => '[mailbox] Pull request #12 merged',
            'text' => "camille merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it: https://forge.example/mailbox/pull/12",
        ],
        'courrier' => [
            'from' => 'A Reggeli Hírnök',
            'subject' => 'Hétfői sajtószemléje',
            'text' => "Üdvözöljük,\n\nA mai napirenden: a tél a vártnál korábban érkezik, új múzeum nyílik Bordeaux-ban, és tippjeink az ünnepekre való felkészüléshez.\n\nJó olvasást!",
        ],
        'rail' => [
            'from' => 'Rail Express',
            'subject' => 'E-jegye Paris → Angoulême',
            'text' => "Üdvözöljük,\n\nItt az e-jegye a Paris Montparnasse → Angoulême útvonalra.\nIndulás péntek, december 6. 17:52, 12. kocsi, 64. ülés.\n\nMutassa fel ezt a jegyet a fedélzeten, telefonján vagy kinyomtatva.\n\nJó utat!",
            'attach' => ['e-jegy.pdf'],
        ],
        'mobile' => [
            'from' => 'Tiszta Mobil',
            'subject' => 'Novemberi számlája',
            'text' => "Üdvözöljük,\n\nNovemberi számlája 9,99 € összegben elérhető.\nAz összeget december 5-én terheljük a számlájára.\n\nA Tiszta Mobil csapata",
            'attach' => ['szamla-november.pdf'],
        ],
        'pass' => [
            'from' => 'Széf',
            'subject' => 'Új bejelentkezés Linuxon',
            'text' => "Új bejelentkezést észleltünk a fiókjába Firefoxból Linuxon, Franciaországban.\n\nHa ez Ön volt, figyelmen kívül hagyhatja ezt az üzenetet. Ha nem, azonnal változtassa meg a jelszavát.",
        ],
        'carnet' => [
            'from' => 'Jegyzetfüzet',
            'subject' => 'Heti összefoglaló: 3 oldal frissült',
            'text' => "Íme, mi történt a munkaterületén ezen a héten:\n\n- A terméktervet Hugo szerkesztette\n- Az I. negyedéves ütemtervhez 4 új hozzászólás érkezett\n- Elkészültek a megbeszélés jegyzetei (hétfő)",
        ],
        'librairie' => [
            'from' => 'A Központi Könyvesbolt',
            'subject' => '48213. számú rendelése elkészült',
            'text' => "Üdvözöljük,\n\nRendelése megérkezett az üzletbe:\n- „Az egyszerűség művészete”, Dominique Loreau\n- „Clean Code”, Robert C. Martin\n\nKeddtől szombatig, 10 és 19 óra között veheti át.",
        ],
        'meteo' => [
            'from' => 'Angoulême Időjárás',
            'subject' => 'Sárga riasztás: erős szél',
            'text' => "Sárga szélriasztás Charente megyében ma estétől 20 órától.\nAkár 80 km/h-s széllökések várhatók. Vezessen óvatosan.",
        ],
        'banque' => [
            'from' => 'Az Én Bankom',
            'subject' => 'Számlakivonata elérhető',
            'text' => "Üdvözöljük,\n\nNovemberi számlakivonata elérhető az online felületén és a mellékletben.",
            'attach' => ['szamlakivonat-november.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => 'Jól megcsinált sötét mód: 7 lecke',
            'text' => 'Ezen a héten: hogyan tervezzünk olyan sötét módot, amely nem csupán a színek megfordítása, miért számítanak a kontrasztarányok, és egy ingyenes ikonkészlet.',
        ],
        'photos' => [
            'from' => 'Fényképeim',
            'subject' => 'Emlékei egy évvel ezelőttről',
            'text' => 'Egy évvel ezelőtt a hegyekben volt. Élje át újra a pillanatot a tavalyi november 30-i fényképeivel.',
            'attach' => ['emlek.png'],
        ],
        'airline' => [
            'from' => 'Légitársaság',
            'subject' => 'Foglalás visszaigazolása – Lisbon',
            'text' => "A Lisbonba tartó járata megerősítve.\nOda: február 14., 7:35. Vissza: február 18., 19:10.\nFoglalási azonosító: QX7P2L.",
            'attach' => ['foglalas-lisbon.pdf'],
        ],
        'superoffers' => [
            'from' => 'Szuper Ajánlatok',
            'subject' => 'NYERT egy telefont!!! Kattintson gyorsan',
            'text' => 'Gratulálunk! Önt választottuk ki. Kattintson erre a linkre 24 órán belül, hogy átvegye ajándékát: http://super-offers.example/winner',
        ],
        'banksecurity' => [
            'from' => 'Biztonsági Szolgálat',
            'subject' => 'Fiókját felfüggesztjük',
            'text' => 'Szokatlan tevékenységet észleltünk. Erősítse meg adatait 48 órán belül, hogy elkerülje fiókja felfüggesztését.',
        ],
        'oldforum' => [
            'from' => 'Régi Fórum',
            'subject' => 'Hiányzik nekünk!',
            'text' => 'Régen járt már a fórumon. Íme a hét legnépszerűbb témái.',
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => 'Negyedéves jelentés – végleges változat',
            'text' => "Szia Bob,\n\nItt a negyedéves jelentés végleges változata, a hétfőn megbeszélt számokkal. A fő változások a bevételi részben és a jövő évi előrejelzésben vannak.\n\nTudnál még egyszer ránézni péntek előtt? Ha neked megfelel, elküldöm az igazgatótanácsnak.\n\nKöszönöm!\nAlice",
            'attach' => ['jelentes-q4.pdf', 'szamok.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: Negyedéves jelentés – végleges változat',
            'text' => "Köszönöm Alice, nagyon érthető.\n\nCsak egy megjegyzés: a 4. oldalon a harmadik negyedév végösszege nem egyezik a függelék táblázatával. Meg tudnád nézni?\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: Negyedéves jelentés – végleges változat',
            'text' => "Jól észrevetted, kerekítési hiba volt a függelékben. Javítva, ma este elküldöm az igazgatótanácsnak.\n\nAlice",
        ],
        'dinner' => [
            'subject' => 'Vacsora szombaton?',
            'text' => "Szia!\n\nArra gondoltunk, hogy elmegyünk a kis olasz étterembe az állomás közelében szombat este, 20 óra körül. Ráértek?\n\nCamille",
        ],
        'review' => [
            'subject' => 'Tervezési áttekintés jegyzetei',
            'text' => "Szia Camille,\n\nÖsszességében a háromoszlopos elrendezés jól működik. Néhány megjegyzés:\n- a kompakt sűrűség kissé szűk mobilon;\n- a címkék jobban kivehetők lennének színezve a listában;\n- az „Új üzenet” gombnak görgetés közben is láthatónak kell maradnia.\n\nBeszéljünk holnap?\nBob",
        ],
        'hike' => [
            'subject' => 'Fényképek a túráról',
            'text' => 'Íme a fényképek a túráról, a csúcson készült a kedvencem!',
            'attach' => ['csucs.png'],
        ],
        'welcome' => [
            'subject' => 'Üdvözöljük a Mailboxban',
            'text' => "Üdvözlök mindenkit,\n\nAz új postafiókja készen áll. A témát a Beállítások › Megjelenés menüben választhatja ki, és a szerver teljesen bizalmasan kezeli üzeneteit.\n\nHa bármi problémája akad, egyszerűen válaszoljon erre az üzenetre.\n\nAz adminisztrátor",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => 'Felmondási értesítés',
            'text' => "Tisztelt Hölgyem/Uram!\n\nEzúton tájékoztatom, hogy szándékomban áll elhagyni a lakást…",
        ],
        'gifts' => [
            'subject' => 'Ajándékötletek',
            'text' => 'Léa születésnapjára vehetnénk neki…',
        ],
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => 'A Reggeli Hírnök',
            'image_alt' => 'Vezető hír',
            'weather_label' => 'Időjárás',
            'weather_text' => 'Angoulême: 6 °C, záporok',
            'agenda_label' => 'Programok',
            'agenda_text' => 'Karácsonyi vásár szombattól',
            'footer' => 'Azért kapja ezt az üzenetet, mert feliratkozott.',
            'unsubscribe' => 'Leiratkozás',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => 'Jól megcsinált sötét mód',
            'cta' => 'Olvassa el a cikket',
        ],
    ],
    'compose' => [
        'subject' => 'Szombat',
        'text' => 'Szia Camille, szombat este 8 tökéletes. Foglaljak asztalt négy főre?',
    ],
];
