<?php

declare(strict_types=1);

/* Esittelysisältö suomeksi. Samat avaimet kuin SeedData-luokassa. */

return [
    'folders' => [
        'projects' => 'Projektit',
        'projects_sub' => 'Projektit/Mailbox',
        'invoices' => 'Laskut',
        'trips' => 'Matkat',
    ],

    'labels' => [
        'family' => 'Perhe',
        'work' => 'Työ',
        'topay' => 'Maksettavat',
    ],

    'external' => [
        'forge' => [
            'from' => 'Paja',
            'subject' => '[mailbox] Pull request #12 merged',
            'text' => "camille merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it: https://forge.example/mailbox/pull/12",
        ],
        'courrier' => [
            'from' => 'Aamun Kuriiri',
            'subject' => 'Maanantain lehdistökatsauksesi',
            'text' => "Hei,\n\nTänään ohjelmassa: talvi saapuu odotettua aikaisemmin, uusi museo avautuu Bordeaux'ssa, ja vinkkimme juhlapyhiin valmistautumiseen.\n\nMukavia lukuhetkiä!",
        ],
        'rail' => [
            'from' => 'Rail Express',
            'subject' => 'Sähköinen lippusi Paris → Angoulême',
            'text' => "Hei,\n\nTässä on sähköinen lippusi matkalle Paris Montparnasse → Angoulême.\nLähtö perjantaina 6. joulukuuta klo 17.52, vaunu 12, paikka 64.\n\nNäytä tämä lippu junassa, puhelimessasi tai tulostettuna.\n\nHyvää matkaa!",
            'attach' => ['sahkoinen-lippu.pdf'],
        ],
        'mobile' => [
            'from' => 'Selkeä Mobiili',
            'subject' => 'Marraskuun laskusi',
            'text' => "Hei,\n\nMarraskuun laskusi, suuruudeltaan 9,99 €, on saatavilla.\nSe veloitetaan tililtäsi 5. joulukuuta.\n\nSelkeä Mobiili -tiimi",
            'attach' => ['lasku-marraskuu.pdf'],
        ],
        'pass' => [
            'from' => 'Holvi',
            'subject' => 'Uusi kirjautuminen Linuxilla',
            'text' => "Havaitsimme uuden kirjautumisen tilillesi Firefoxilla Linuxilla, Ranskassa.\n\nJos se olit sinä, voit jättää tämän viestin huomiotta. Jos et, vaihda salasanasi heti.",
        ],
        'carnet' => [
            'from' => 'Muistikirja',
            'subject' => 'Viikkokooste: 3 sivua päivitetty',
            'text' => "Tältä näyttää työtilassasi tällä viikolla:\n\n- Hugo muokkasi tuotesuunnitelmaa\n- Tiekartta Q1 sai 4 uutta kommenttia\n- Kokousmuistiinpanot (maanantai) luotiin",
        ],
        'librairie' => [
            'from' => 'Keskustan Kirjakauppa',
            'subject' => 'Tilauksesi nro 48213 on valmis',
            'text' => "Hei,\n\nTilauksesi on saapunut myymälään:\n- ”Yksinkertaisuuden taito”, Dominique Loreau\n- ”Clean Code”, Robert C. Martin\n\nVoit noutaa sen tiistaista lauantaihin klo 10–19.",
        ],
        'meteo' => [
            'from' => 'Angoulêmen sää',
            'subject' => 'Keltainen varoitus: kova tuuli',
            'text' => "Keltainen tuulivaroitus Charentessa tästä illasta klo 20 alkaen.\nPuuskia odotetaan jopa 80 km/h. Ole varovainen tiellä.",
        ],
        'banque' => [
            'from' => 'Oma Pankki',
            'subject' => 'Tiliotteesi on saatavilla',
            'text' => "Hei,\n\nMarraskuun tiliotteesi on saatavilla verkkopalvelussasi ja liitteenä.",
            'attach' => ['tiliote-marraskuu.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => 'Tumma tila oikein tehtynä: 7 oppituntia',
            'text' => 'Tällä viikolla: miten suunnitella tumma tila, joka ei ole vain käänteiset värit, miksi kontrastisuhteilla on merkitystä, ja ilmainen kuvakesarja.',
        ],
        'photos' => [
            'from' => 'Omat Kuvat',
            'subject' => 'Muistosi vuoden takaa',
            'text' => 'Vuosi sitten olit vuoristossa. Koe hetki uudelleen kuvillasi viime marraskuun 30. päivältä.',
            'attach' => ['muisto.png'],
        ],
        'airline' => [
            'from' => 'Lentoyhtiö',
            'subject' => 'Varausvahvistus – Lisbon',
            'text' => "Lentosi Lisboniin on vahvistettu.\nMenomatka: 14. helmikuuta klo 7.35. Paluumatka: 18. helmikuuta klo 19.10.\nVarausviite: QX7P2L.",
            'attach' => ['varaus-lisbon.pdf'],
        ],
        'superoffers' => [
            'from' => 'Supertarjoukset',
            'subject' => 'VOITIT puhelimen!!! Klikkaa nopeasti',
            'text' => 'Onnittelut! Sinut on valittu. Klikkaa tätä linkkiä 24 tunnin sisällä lunastaaksesi lahjasi: http://super-offers.example/winner',
        ],
        'banksecurity' => [
            'from' => 'Turvapalvelu',
            'subject' => 'Tilisi suljetaan',
            'text' => 'Havaitsimme epätavallista toimintaa. Vahvista tietosi 48 tunnin sisällä välttääksesi tilisi sulkemisen.',
        ],
        'oldforum' => [
            'from' => 'Vanha Foorumi',
            'subject' => 'Kaipaamme sinua!',
            'text' => 'Viime käynnistäsi foorumilla on aikaa. Tässä viikon suosituimmat aiheet.',
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => 'Neljännesvuosiraportti – lopullinen versio',
            'text' => "Hei Bob,\n\nTässä on neljännesvuosiraportin lopullinen versio, maanantaina puhumillamme luvuilla. Tärkeimmät muutokset ovat liikevaihto-osiossa ja ensi vuoden ennusteessa.\n\nVoisitko vilkaista sitä vielä kerran ennen perjantaita? Jos se sopii sinulle, lähetän sen hallitukselle.\n\nKiitos!\nAlice",
            'attach' => ['raportti-q4.pdf', 'luvut.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: Neljännesvuosiraportti – lopullinen versio',
            'text' => "Kiitos Alice, se on hyvin selkeä.\n\nYksi huomio: sivulla 4 kolmannen neljänneksen summa ei täsmää liitteen taulukon kanssa. Voisitko tarkistaa?\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: Neljännesvuosiraportti – lopullinen versio',
            'text' => "Hyvä havainto, se oli pyöristysvirhe liitteessä. Korjattu, lähetän sen hallitukselle tänä iltana.\n\nAlice",
        ],
        'dinner' => [
            'subject' => 'Illallinen lauantaina?',
            'text' => "Hei!\n\nAjattelimme mennä pieneen italialaiseen ravintolaan aseman lähellä lauantai-iltana noin klo 20. Oletteko vapaana?\n\nCamille",
        ],
        'review' => [
            'subject' => 'Suunnittelukatselmuksen muistiinpanot',
            'text' => "Hei Camille,\n\nKaiken kaikkiaan kolmen paneelin asettelu toimii hyvin. Muutama huomio:\n- kompakti tiiviys on hieman ahdas mobiililaitteella;\n- tunnisteet erottuisivat selkeämmin värillisinä listassa;\n- ”Uusi viesti” -painikkeen tulisi pysyä näkyvissä vieritettäessä.\n\nJutellaanko huomenna?\nBob",
        ],
        'hike' => [
            'subject' => 'Kuvat vaelluksesta',
            'text' => 'Tässä kuvat vaelluksesta, huipulla otettu on suosikkini!',
            'attach' => ['huippu.png'],
        ],
        'welcome' => [
            'subject' => 'Tervetuloa Mailboxiin',
            'text' => "Hei kaikki,\n\nUusi postilaatikkosi on valmis. Voit valita teemasi kohdasta Asetukset › Ulkoasu, ja palvelin pitää viestisi täysin yksityisinä.\n\nJos kohtaat ongelmia, vastaa vain tähän viestiin.\n\nYlläpitäjä",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => 'Irtisanomisilmoitus',
            'text' => "Hyvä vastaanottaja,\n\nIlmoitan täten aikomuksestani muuttaa pois asunnosta…",
        ],
        'gifts' => [
            'subject' => 'Lahjaideoita',
            'text' => 'Léan syntymäpäivää varten voisimme…',
        ],
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => 'Aamun Kuriiri',
            'image_alt' => 'Pääuutinen',
            'weather_label' => 'Sää',
            'weather_text' => 'Angoulême: 6 °C, sadekuuroja',
            'agenda_label' => 'Tapahtumat',
            'agenda_text' => 'Joulutori lauantaista alkaen',
            'footer' => 'Saat tämän viestin, koska olet tilaaja.',
            'unsubscribe' => 'Peru tilaus',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => 'Tumma tila oikein tehtynä',
            'cta' => 'Lue artikkeli',
        ],
    ],
    'compose' => [
        'subject' => 'Lauantai',
        'text' => 'Hei Camille, lauantai klo 20 sopii täydellisesti. Varaanko pöydän neljälle?',
    ],
];
