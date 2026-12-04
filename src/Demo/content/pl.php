<?php

declare(strict_types=1);

/* Treść demonstracyjna po polsku. Te same klucze co w SeedData. */

return [
    'folders' => [
        'projects' => 'Projekty',
        'projects_sub' => 'Projekty/Mailbox',
        'invoices' => 'Faktury',
        'trips' => 'Podróże',
    ],

    'labels' => [
        'family' => 'Rodzina',
        'work' => 'Praca',
        'topay' => 'Do zapłaty',
    ],

    'external' => [
        'forge' => [
            'from' => 'The Forge',
            'subject' => '[mailbox] Pull request #12 merged',
            'text' => "camille merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it: https://forge.example/mailbox/pull/12",
        ],
        'courrier' => [
            'from' => 'Poranny Kurier',
            'subject' => 'Twój poniedziałkowy przegląd prasy',
            'text' => "Dzień dobry,\n\nDziś w programie: zima nadchodzi wcześniej niż oczekiwano, w Bordeaux otwiera się nowe muzeum oraz nasze porady, jak przygotować się na święta.\n\nMiłej lektury!",
        ],
        'rail' => [
            'from' => 'Rail Express',
            'subject' => 'Twój e-bilet Paris → Angoulême',
            'text' => "Dzień dobry,\n\nOto Twój e-bilet na podróż Paris Montparnasse → Angoulême.\nOdjazd w piątek 6 grudnia o 17:52, wagon 12, miejsce 64.\n\nOkaż ten bilet w pociągu — na telefonie lub wydrukowany.\n\nUdanej podróży!",
            'attach' => ['e-bilet.pdf'],
        ],
        'mobile' => [
            'from' => 'Clear Mobile',
            'subject' => 'Twój rachunek za listopad',
            'text' => "Dzień dobry,\n\nTwój rachunek za listopad na kwotę 42,99 zł jest już dostępny.\nZostanie pobrany z Twojego konta 5 grudnia.\n\nZespół Clear Mobile",
            'attach' => ['faktura-listopad.pdf'],
        ],
        'pass' => [
            'from' => 'Sejf',
            'subject' => 'Nowe logowanie w systemie Linux',
            'text' => "Zauważyliśmy nowe logowanie do Twojego konta z przeglądarki Firefox w systemie Linux, we Francji.\n\nJeśli to byłeś Ty, możesz zignorować tę wiadomość. Jeśli nie, natychmiast zmień hasło.",
        ],
        'carnet' => [
            'from' => 'Notatnik',
            'subject' => 'Podsumowanie tygodnia: zaktualizowano 3 strony',
            'text' => "Oto co wydarzyło się w Twojej przestrzeni w tym tygodniu:\n\n- Plan produktu został zmieniony przez Hugo\n- Plan działań na I kwartał ma 4 nowe komentarze\n- Utworzono notatki ze spotkania (poniedziałek)",
        ],
        'librairie' => [
            'from' => 'Księgarnia Centralna',
            'subject' => 'Twoje zamówienie nr 48213 jest gotowe',
            'text' => "Dzień dobry,\n\nTwoje zamówienie dotarło do sklepu:\n- „Sztuka prostoty”, Dominique Loreau\n- „Clean Code”, Robert C. Martin\n\nMożesz je odebrać od wtorku do soboty, w godz. 10–19.",
        ],
        'meteo' => [
            'from' => 'Pogoda Angoulême',
            'subject' => 'Ostrzeżenie: silny wiatr',
            'text' => "Ostrzeżenie przed silnym wiatrem w regionie Charente od dziś wieczorem od 20:00.\nSpodziewane porywy do 80 km/h. Zachowaj ostrożność na drodze.",
        ],
        'banque' => [
            'from' => 'Mój Bank',
            'subject' => 'Twój wyciąg z konta jest dostępny',
            'text' => "Dzień dobry,\n\nTwój wyciąg z konta za listopad jest dostępny w Twojej strefie online oraz w załączniku.",
            'attach' => ['wyciag-listopad.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => 'Tryb ciemny zrobiony dobrze: 7 lekcji',
            'text' => 'W tym tygodniu: jak zaprojektować tryb ciemny, który nie jest tylko odwróceniem kolorów, dlaczego liczą się współczynniki kontrastu oraz darmowy zestaw ikon.',
        ],
        'photos' => [
            'from' => 'Moje Zdjęcia',
            'subject' => 'Twoje wspomnienia sprzed roku',
            'text' => 'Rok temu byłeś w górach. Przeżyj tę chwilę ponownie dzięki zdjęciom z 30 listopada zeszłego roku.',
            'attach' => ['wspomnienie.png'],
        ],
        'airline' => [
            'from' => 'Linie Lotnicze',
            'subject' => 'Potwierdzenie rezerwacji – Lisbon',
            'text' => "Twój lot do Lizbony został potwierdzony.\nTam: 14 lutego, 7:35. Powrót: 18 lutego, 19:10.\nNumer rezerwacji: QX7P2L.",
            'attach' => ['rezerwacja-lisbon.pdf'],
        ],
        'superoffers' => [
            'from' => 'Super Oferty',
            'subject' => 'WYGRAŁEŚ telefon!!! Kliknij szybko',
            'text' => 'Gratulacje! Zostałeś wybrany. Kliknij ten link w ciągu 24 godz., aby odebrać swój prezent: http://super-offers.example/winner',
        ],
        'banksecurity' => [
            'from' => 'Dział Bezpieczeństwa',
            'subject' => 'Twoje konto zostanie zawieszone',
            'text' => 'Wykryliśmy nietypową aktywność. Potwierdź swoje dane w ciągu 48 godz., aby uniknąć zawieszenia konta.',
        ],
        'oldforum' => [
            'from' => 'Stare Forum',
            'subject' => 'Tęsknimy za Tobą!',
            'text' => 'Minęło sporo czasu, odkąd odwiedziłeś forum. Oto najpopularniejsze tematy tygodnia.',
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => 'Raport kwartalny – wersja ostateczna',
            'text' => "Cześć Bob,\n\nOto ostateczna wersja raportu kwartalnego, z liczbami, o których rozmawialiśmy w poniedziałek. Główne zmiany są w części dotyczącej przychodów oraz w prognozie na przyszły rok.\n\nCzy mógłbyś rzucić na to okiem przed piątkiem? Jeśli wszystko będzie w porządku, wyślę to zarządowi.\n\nDzięki!\nAlice",
            'attach' => ['raport-Q4.pdf', 'liczby.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: Raport kwartalny – wersja ostateczna',
            'text' => "Dzięki Alice, wszystko jest bardzo jasne.\n\nTylko jedna uwaga: na stronie 4 suma za trzeci kwartał nie zgadza się z tabelą w załączniku. Czy mogłabyś to sprawdzić?\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: Raport kwartalny – wersja ostateczna',
            'text' => "Dobrze wychwycone, to był błąd zaokrąglenia w załączniku. Już poprawione, wyślę to zarządowi dziś wieczorem.\n\nAlice",
        ],
        'dinner' => [
            'subject' => 'Kolacja w sobotę?',
            'text' => "Cześć!\n\nMyśleliśmy, żeby w sobotę wieczorem wybrać się do tej małej włoskiej knajpki przy dworcu, około 20:00. Jesteście wolni?\n\nCamille",
        ],
        'review' => [
            'subject' => 'Notatki z przeglądu projektu',
            'text' => "Cześć Camille,\n\nOgólnie układ trzypanelowy sprawdza się dobrze. Kilka uwag:\n- kompaktowa gęstość jest na telefonie trochę za ciasna;\n- etykiety byłyby czytelniejsze, gdyby na liście miały kolory;\n- przycisk „Nowa wiadomość” powinien pozostawać widoczny podczas przewijania.\n\nPorozmawiamy jutro?\nBob",
        ],
        'hike' => [
            'subject' => 'Zdjęcia z wędrówki',
            'text' => 'Oto zdjęcia z wędrówki — to ze szczytu jest moim ulubionym!',
            'attach' => ['szczyt.png'],
        ],
        'welcome' => [
            'subject' => 'Witamy w Mailbox',
            'text' => "Dzień dobry wszystkim,\n\nWasza nowa skrzynka jest gotowa. Motyw możecie wybrać w Ustawieniach › Wygląd, a serwer przechowuje wasze wiadomości w pełni poufnie.\n\nW razie jakichkolwiek problemów wystarczy odpowiedzieć na tę wiadomość.\n\nAdministrator",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => 'Wypowiedzenie najmu',
            'text' => "Szanowni Państwo,\n\nniniejszym informuję o zamiarze opuszczenia mieszkania…",
        ],
        'gifts' => [
            'subject' => 'Pomysły na prezenty',
            'text' => 'Na urodziny Léi moglibyśmy…',
        ],
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => 'Poranny Kurier',
            'image_alt' => 'Na czołówce',
            'weather_label' => 'Pogoda',
            'weather_text' => 'Angoulême: 6°C, przelotne opady',
            'agenda_label' => 'Co się dzieje',
            'agenda_text' => 'Jarmark bożonarodzeniowy od soboty',
            'footer' => 'Otrzymujesz tę wiadomość, ponieważ jesteś subskrybentem.',
            'unsubscribe' => 'Zrezygnuj z subskrypcji',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => 'Tryb ciemny zrobiony dobrze',
            'cta' => 'Przeczytaj artykuł',
        ],
    ],
    'compose' => [
        'subject' => 'Sobota',
        'text' => 'Cześć Camille, sobota o 20:00 pasuje idealnie. Zarezerwować dla czterech osób?',
    ],
];
