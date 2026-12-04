<?php

declare(strict_types=1);

/* Conținut demonstrativ în limba română. Aceleași chei ca în SeedData. */

return [
    'folders' => [
        'projects' => 'Proiecte',
        'projects_sub' => 'Proiecte/Mailbox',
        'invoices' => 'Facturi',
        'trips' => 'Călătorii',
    ],

    'labels' => [
        'family' => 'Familie',
        'work' => 'Serviciu',
        'topay' => 'De plată',
    ],

    'external' => [
        'forge' => [
            'from' => 'The Forge',
            'subject' => '[mailbox] Pull request #12 merged',
            'text' => "camille merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it: https://forge.example/mailbox/pull/12",
        ],
        'courrier' => [
            'from' => 'Curierul de Dimineață',
            'subject' => 'Revista presei de luni',
            'text' => "Bună ziua,\n\nAstăzi pe agendă: iarna sosește mai devreme decât era prevăzut, se deschide un nou muzeu la Bordeaux și sfaturile noastre pentru a vă pregăti de sărbători.\n\nLectură plăcută!",
        ],
        'rail' => [
            'from' => 'Rail Express',
            'subject' => 'Biletul dumneavoastră electronic Paris → Angoulême',
            'text' => "Bună ziua,\n\nIată biletul dumneavoastră electronic pentru traseul Paris Montparnasse → Angoulême.\nPlecare vineri, 6 decembrie, la ora 17:52, vagonul 12, locul 64.\n\nPrezentați acest bilet la bord, pe telefon sau tipărit.\n\nCălătorie plăcută!",
            'attach' => ['bilet-electronic.pdf'],
        ],
        'mobile' => [
            'from' => 'Clear Mobile',
            'subject' => 'Factura dumneavoastră pe noiembrie',
            'text' => "Bună ziua,\n\nFactura dumneavoastră pe noiembrie, în valoare de 9,99 €, este disponibilă.\nAceasta va fi debitată din contul dumneavoastră pe 5 decembrie.\n\nEchipa Clear Mobile",
            'attach' => ['factura-noiembrie.pdf'],
        ],
        'pass' => [
            'from' => 'Vault',
            'subject' => 'Autentificare nouă pe Linux',
            'text' => "Am observat o nouă autentificare în contul dumneavoastră din Firefox pe Linux, în Franța.\n\nDacă ați fost dumneavoastră, puteți ignora acest mesaj. În caz contrar, schimbați-vă parola imediat.",
        ],
        'carnet' => [
            'from' => 'Notebook',
            'subject' => 'Rezumatul săptămânii: 3 pagini actualizate',
            'text' => "Iată ce s-a întâmplat în spațiul dumneavoastră săptămâna aceasta:\n\n- Planul de produs a fost modificat de Hugo\n- Foaia de parcurs T1 are 4 comentarii noi\n- Au fost create notele de ședință (luni)",
        ],
        'librairie' => [
            'from' => 'Librăria Centrală',
            'subject' => 'Comanda dumneavoastră nr. 48213 este gata',
            'text' => "Bună ziua,\n\nComanda dumneavoastră a ajuns în magazin:\n- „Arta simplității”, Dominique Loreau\n- „Clean Code”, Robert C. Martin\n\nO puteți ridica de marți până sâmbătă, între orele 10:00 și 19:00.",
        ],
        'meteo' => [
            'from' => 'Vremea Angoulême',
            'subject' => 'Cod galben: vânt puternic',
            'text' => "Cod galben de vânt puternic în Charente începând de astă-seară, de la ora 20:00.\nSunt așteptate rafale de până la 80 km/h. Aveți grijă pe șosea.",
        ],
        'banque' => [
            'from' => 'Banca Mea',
            'subject' => 'Extrasul dumneavoastră de cont este disponibil',
            'text' => "Bună ziua,\n\nExtrasul dumneavoastră de cont pe luna noiembrie este disponibil în contul dumneavoastră online și atașat.",
            'attach' => ['extras-noiembrie.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => 'Modul întunecat făcut cum trebuie: 7 lecții',
            'text' => 'Săptămâna aceasta: cum să concepi un mod întunecat care nu este doar o inversare de culori, de ce contează rapoartele de contrast și un set de pictograme gratuit.',
        ],
        'photos' => [
            'from' => 'Fotografiile Mele',
            'subject' => 'Amintirile dumneavoastră de acum un an',
            'text' => 'Acum un an, erați la munte. Retrăiți momentul cu fotografiile dumneavoastră din 30 noiembrie anul trecut.',
            'attach' => ['amintire.png'],
        ],
        'airline' => [
            'from' => 'Compania Aeriană',
            'subject' => 'Confirmarea rezervării – Lisabona',
            'text' => "Zborul dumneavoastră spre Lisabona este confirmat.\nDus: 14 februarie, ora 7:35. Întors: 18 februarie, ora 19:10.\nNumăr de rezervare: QX7P2L.",
            'attach' => ['rezervare-lisabona.pdf'],
        ],
        'superoffers' => [
            'from' => 'Super Oferte',
            'subject' => 'Ați CÂȘTIGAT un telefon!!! Dați clic repede',
            'text' => 'Felicitări! Ați fost selectat. Dați clic pe acest link în următoarele 24 de ore pentru a vă revendica cadoul: http://super-offers.example/winner',
        ],
        'banksecurity' => [
            'from' => 'Serviciul de Securitate',
            'subject' => 'Contul dumneavoastră va fi suspendat',
            'text' => 'Am detectat o activitate neobișnuită. Confirmați-vă datele în următoarele 48 de ore pentru a evita suspendarea contului.',
        ],
        'oldforum' => [
            'from' => 'Forum Vechi',
            'subject' => 'Ne este dor de tine!',
            'text' => 'A trecut ceva timp de când nu ai mai vizitat forumul. Iată cele mai populare subiecte ale săptămânii.',
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => 'Raport trimestrial – versiunea finală',
            'text' => "Salut Bob,\n\nIată versiunea finală a raportului trimestrial, cu cifrele despre care am vorbit luni. Principalele modificări sunt în secțiunea de venituri și în previziunile pentru anul viitor.\n\nPoți arunca o ultimă privire înainte de vineri? Dacă e în regulă pentru tine, îl trimit consiliului.\n\nMulțumesc!\nAlice",
            'attach' => ['raport-T4.pdf', 'cifre.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: Raport trimestrial – versiunea finală',
            'text' => "Mulțumesc Alice, e foarte clar.\n\nDoar o observație: la pagina 4, totalul trimestrului al treilea nu corespunde cu tabelul din anexă. Poți verifica?\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: Raport trimestrial – versiunea finală',
            'text' => "Bine observat, era o eroare de rotunjire în anexă. Am corectat, îl trimit consiliului diseară.\n\nAlice",
        ],
        'dinner' => [
            'subject' => 'Cină sâmbătă?',
            'text' => "Salut!\n\nNe gândeam să mergem la micul restaurant italienesc de lângă gară sâmbătă seara, pe la ora 20:00. Sunteți liberi?\n\nCamille",
        ],
        'review' => [
            'subject' => 'Note de la analiza de design',
            'text' => "Salut Camille,\n\nÎn ansamblu, dispunerea pe trei panouri funcționează bine. Câteva observații:\n- densitatea compactă e cam înghesuită pe mobil;\n- etichetele ar fi mai clare colorate în listă;\n- butonul „Mesaj nou” ar trebui să rămână vizibil la derulare.\n\nVorbim mâine?\nBob",
        ],
        'hike' => [
            'subject' => 'Fotografii de la drumeție',
            'text' => 'Iată fotografiile de la drumeție, cea de pe vârf este preferata mea!',
            'attach' => ['varf.png'],
        ],
        'welcome' => [
            'subject' => 'Bine ați venit la Mailbox',
            'text' => "Bună ziua tuturor,\n\nNoua dumneavoastră căsuță poștală este gata. Puteți alege tema în Setări › Aspect, iar serverul vă păstrează mesajele în deplină confidențialitate.\n\nDacă întâmpinați vreo problemă, răspundeți pur și simplu la acest mesaj.\n\nAdministratorul",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => 'Preaviz de plecare',
            'text' => "Stimate domn/Stimată doamnă,\n\nPrin prezenta vă informez despre intenția mea de a părăsi locuința…",
        ],
        'gifts' => [
            'subject' => 'Idei de cadouri',
            'text' => 'Pentru ziua Léei, am putea…',
        ],
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => 'Curierul de Dimineață',
            'image_alt' => 'Pe prima pagină',
            'weather_label' => 'Vremea',
            'weather_text' => 'Angoulême: 6 °C, averse',
            'agenda_label' => 'Agendă',
            'agenda_text' => 'Târg de Crăciun de sâmbătă',
            'footer' => 'Primiți acest mesaj deoarece sunteți abonat.',
            'unsubscribe' => 'Dezabonare',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => 'Modul întunecat făcut cum trebuie',
            'cta' => 'Citește articolul',
        ],
    ],
    'compose' => [
        'subject' => 'Sâmbătă',
        'text' => 'Bună Camille, sâmbătă la 20 e perfect. Rezerv pentru patru?',
    ],
];
