---
title: Szyfrowanie
description: Kto może czytać Twoje wiadomości, jak je odzyskać i jakie są ograniczenia.
---
# Szyfrowanie

## Jak to działa

Każde konto ma parę kluczy. Gdy wiadomość przychodzi, jest szyfrowana kluczem publicznym; otwiera ją tylko klucz prywatny, a ten jest zamknięty Twoim hasłem. Twoje [klucze dostępu](security), hasła aplikacji i tokeny mają każde własne zamknięcie.

Administratorzy nie mają żadnego z tych kluczy. Nie mogą ani czytać, ani odzyskać Twoich wiadomości, nawet na żądanie. Indeksy serwera nie przechowują tematu, nadawcy ani treści: wyszukiwanie odbywa się, gdy jesteś zalogowany.

## Klucz odzyskiwania

Utwórz go w Ustawienia › Bezpieczeństwo i zapisz z dala od komputera. Jeśli Twoje hasło zostanie zresetowane, wiadomości otworzy tylko ten klucz, dawne hasło lub klucz dostępu. Utworzenie nowego klucza unieważnia poprzedni.

## Zapomniane hasło

Administrator może nadać Ci nowe hasło, ale Twoje wiadomości pozostaną zamknięte. Po zalogowaniu masz trzy możliwości:

1. klucz odzyskiwania;
2. dawne hasło;
3. zacząć od nowa z nowymi kluczami: odbierasz i wysyłasz jak wcześniej, ale starych wiadomości nikt już nie będzie mógł przeczytać.

## Czego to nie obejmuje

- Serwer widzi wiadomość jawnym tekstem, gdy ją odbiera, filtruje spam i wysyła. To nie jest szyfrowanie end-to-end.
- Nadawca, adresat i godzina trafiają do dzienników technicznych.
- Kontakty, etykiety, filtry i ustawienia nie są szyfrowane w ten sposób.
- Zaplanowana wiadomość jest zapieczętowana przez serwer, który musi ją wysłać bez Ciebie.
- Skrzynka odbierana na bieżąco zostawia na serwerze zapieczętowane hasło, dopóki tego nie zatrzymasz.
- Ktoś, kto zmieniłby oprogramowanie serwera, mógłby przejąć hasła z przyszłych logowań.
