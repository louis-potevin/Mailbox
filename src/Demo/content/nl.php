<?php

declare(strict_types=1);

/* Demo-inhoud in het Nederlands. Dezelfde sleutels als in SeedData. */

return [
    'folders' => [
        'projects' => 'Projecten',
        'projects_sub' => 'Projecten/Mailbox',
        'invoices' => 'Facturen',
        'trips' => 'Reizen',
    ],

    'labels' => [
        'family' => 'Familie',
        'work' => 'Werk',
        'topay' => 'Te betalen',
    ],

    'external' => [
        'forge' => [
            'from' => 'The Forge',
            'subject' => '[mailbox] Pull request #12 merged',
            'text' => "camille merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it: https://forge.example/mailbox/pull/12",
        ],
        'courrier' => [
            'from' => 'De Ochtendkoerier',
            'subject' => 'Uw persoverzicht van maandag',
            'text' => "Hallo,\n\nVandaag op de agenda: de winter komt eerder dan verwacht, een nieuw museum opent in Bordeaux, en onze tips om u voor te bereiden op de feestdagen.\n\nVeel leesplezier!",
        ],
        'rail' => [
            'from' => 'Rail Express',
            'subject' => 'Uw e-ticket Paris → Angoulême',
            'text' => "Hallo,\n\nHier is uw e-ticket voor de reis Paris Montparnasse → Angoulême.\nVertrek vrijdag 6 december om 17.52 uur, rijtuig 12, stoel 64.\n\nToon dit ticket aan boord, op uw telefoon of afgedrukt.\n\nGoede reis!",
            'attach' => ['e-ticket.pdf'],
        ],
        'mobile' => [
            'from' => 'Clear Mobile',
            'subject' => 'Uw factuur van november',
            'text' => "Hallo,\n\nUw factuur van november van € 9,99 is beschikbaar.\nHet bedrag wordt op 5 december van uw rekening afgeschreven.\n\nHet Clear Mobile-team",
            'attach' => ['factuur-november.pdf'],
        ],
        'pass' => [
            'from' => 'Kluis',
            'subject' => 'Nieuwe aanmelding op Linux',
            'text' => "We hebben een nieuwe aanmelding bij uw account opgemerkt via Firefox op Linux, in Frankrijk.\n\nAls u dit was, kunt u dit bericht negeren. Zo niet, wijzig dan meteen uw wachtwoord.",
        ],
        'carnet' => [
            'from' => 'Notitieboek',
            'subject' => 'Weekoverzicht: 3 pagina’s bijgewerkt',
            'text' => "Dit is er deze week in uw werkruimte gebeurd:\n\n- Het productplan is bewerkt door Hugo\n- De roadmap Q1 heeft 4 nieuwe reacties\n- De vergadernotities (maandag) zijn aangemaakt",
        ],
        'librairie' => [
            'from' => 'De Centrale Boekhandel',
            'subject' => 'Uw bestelling nr. 48213 is klaar',
            'text' => "Hallo,\n\nUw bestelling is in de winkel aangekomen:\n- ‘De kunst van de eenvoud’, Dominique Loreau\n- ‘Clean Code’, Robert C. Martin\n\nU kunt de bestelling van dinsdag tot zaterdag ophalen, van 10 tot 19 uur.",
        ],
        'meteo' => [
            'from' => 'Weer Angoulême',
            'subject' => 'Code geel: harde wind',
            'text' => "Code geel voor harde wind in de Charente vanaf vanavond 20 uur.\nWindstoten tot 80 km/u verwacht. Wees voorzichtig op de weg.",
        ],
        'banque' => [
            'from' => 'Mijn Bank',
            'subject' => 'Uw rekeningafschrift is beschikbaar',
            'text' => "Hallo,\n\nUw rekeningafschrift van november is beschikbaar in uw online omgeving en als bijlage.",
            'attach' => ['afschrift-november.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => 'Donkere modus goed gedaan: 7 lessen',
            'text' => 'Deze week: hoe u een donkere modus ontwerpt die niet gewoon omgekeerde kleuren is, waarom contrastverhoudingen belangrijk zijn, en een gratis iconenset.',
        ],
        'photos' => [
            'from' => 'Mijn Foto’s',
            'subject' => 'Uw herinneringen van een jaar geleden',
            'text' => 'Een jaar geleden was u in de bergen. Beleef het moment opnieuw met uw foto’s van 30 november vorig jaar.',
            'attach' => ['herinnering.png'],
        ],
        'airline' => [
            'from' => 'Luchtvaartmaatschappij',
            'subject' => 'Boekingsbevestiging – Lissabon',
            'text' => "Uw vlucht naar Lissabon is bevestigd.\nHeenreis: 14 februari, 7.35 uur. Terugreis: 18 februari, 19.10 uur.\nBoekingsreferentie: QX7P2L.",
            'attach' => ['boeking-lissabon.pdf'],
        ],
        'superoffers' => [
            'from' => 'Super Aanbiedingen',
            'subject' => 'U heeft een telefoon GEWONNEN!!! Klik snel',
            'text' => 'Gefeliciteerd! U bent geselecteerd. Klik binnen 24 uur op deze link om uw cadeau op te eisen: http://super-offers.example/winner',
        ],
        'banksecurity' => [
            'from' => 'Beveiligingsdienst',
            'subject' => 'Uw account wordt geblokkeerd',
            'text' => 'We hebben ongebruikelijke activiteit vastgesteld. Bevestig uw gegevens binnen 48 uur om blokkering van uw account te voorkomen.',
        ],
        'oldforum' => [
            'from' => 'Oud Forum',
            'subject' => 'We missen u!',
            'text' => 'Het is alweer een tijdje geleden dat u het forum bezocht. Hier zijn de populairste onderwerpen van de week.',
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => 'Kwartaalrapport – definitieve versie',
            'text' => "Hoi Bob,\n\nHier is de definitieve versie van het kwartaalrapport, met de cijfers waar we maandag over hebben gesproken. De belangrijkste wijzigingen zitten in het omzetgedeelte en in de prognose voor volgend jaar.\n\nKun je er vóór vrijdag nog een laatste blik op werpen? Als het goed is voor jou, stuur ik het naar het bestuur.\n\nBedankt!\nAlice",
            'attach' => ['rapport-k4.pdf', 'cijfers.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: Kwartaalrapport – definitieve versie',
            'text' => "Bedankt Alice, het is heel duidelijk.\n\nSlechts één opmerking: op pagina 4 komt het totaal van het derde kwartaal niet overeen met de tabel in de bijlage. Kun je dat controleren?\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: Kwartaalrapport – definitieve versie',
            'text' => "Goed gezien, het was een afrondingsfout in de bijlage. Het is opgelost, ik stuur het vanavond naar het bestuur.\n\nAlice",
        ],
        'dinner' => [
            'subject' => 'Etentje op zaterdag?',
            'text' => "Hoi!\n\nWe dachten eraan om zaterdagavond rond 20 uur naar het kleine Italiaanse restaurantje bij het station te gaan. Hebben jullie tijd?\n\nCamille",
        ],
        'review' => [
            'subject' => 'Notities van de designreview',
            'text' => "Hoi Camille,\n\nOver het geheel genomen werkt de indeling met drie panelen goed. Een paar opmerkingen:\n- de compacte dichtheid is op mobiel wat krap;\n- de labels zouden duidelijker zijn met kleur in de lijst;\n- de knop ‘Nieuw bericht’ moet zichtbaar blijven bij het scrollen.\n\nZullen we er morgen over praten?\nBob",
        ],
        'hike' => [
            'subject' => 'Foto’s van de wandeling',
            'text' => 'Hier zijn de foto’s van de wandeling, die van de top is mijn favoriet!',
            'attach' => ['top.png'],
        ],
        'welcome' => [
            'subject' => 'Welkom bij Mailbox',
            'text' => "Hallo allemaal,\n\nJullie nieuwe mailbox is klaar. Je kunt je thema kiezen bij Instellingen › Weergave, en de server houdt je berichten volledig privé.\n\nAls je ergens tegenaan loopt, beantwoord dan gewoon dit bericht.\n\nDe beheerder",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => 'Opzegging',
            'text' => "Geachte heer, mevrouw,\n\nHierbij informeer ik u over mijn voornemen om de woning te verlaten…",
        ],
        'gifts' => [
            'subject' => 'Cadeau-ideeën',
            'text' => 'Voor Léa’s verjaardag zouden we…',
        ],
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => 'De Ochtendkoerier',
            'image_alt' => 'Hoofdartikel',
            'weather_label' => 'Weer',
            'weather_text' => 'Angoulême: 6 °C, buien',
            'agenda_label' => 'Agenda',
            'agenda_text' => 'Kerstmarkt vanaf zaterdag',
            'footer' => 'U ontvangt dit bericht omdat u geabonneerd bent.',
            'unsubscribe' => 'Afmelden',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => 'Donkere modus goed gedaan',
            'cta' => 'Lees het artikel',
        ],
    ],
    'compose' => [
        'subject' => 'Zaterdag',
        'text' => 'Hoi Camille, zaterdag om 20.00 uur is perfect. Zal ik voor vier reserveren?',
    ],
];
