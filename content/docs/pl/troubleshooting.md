---
title: Rozwiązywanie problemów
description: Nie możesz się zalogować, wiadomość nie dotarła, wysyłanie odrzucone, zgubiony kod, pełna skrzynka i inne.
---
# Rozwiązywanie problemów

Poszukaj swojego problemu w polu u góry strony albo przejrzyj tę listę.

## Nie mogę się zalogować

Sprawdź pełny adres (`you@{domain}`), a potem hasło, klikając ikonę oka. Po pięciu próbach odczekaj 15 minut. Jeśli włączyłeś **Chroń aplikacje pocztowe**, Twoje hasło działa tylko w tym serwisie, a nie w programie.

## Nie pamiętam hasła

Nie jest nigdzie przechowywane: nikt nie może go odzyskać. Jeśli masz klucz dostępu, zaloguj się nim. W przeciwnym razie administrator może ustawić nowe hasło, gdy upewni się, że to Ty; Twoje wiadomości poproszą wtedy o [klucz odzyskiwania](encryption).

## Zgubiłem telefon (kod weryfikacyjny)

Na ekranie kodu wybierz **Użyj kodu odzyskiwania** albo inną metodę, jeśli ją skonfigurowałeś. Jeśli nie masz żadnej, skontaktuj się z administratorem.

## Kod z aplikacji jest odrzucany

Czas w telefonie musi być dokładny: włącz automatyczny czas. Kod działa tylko raz: poczekaj na następny.

## Nie dostaję kodu e-mailem ani SMS-em

Poczekaj minutę, zajrzyj do spamu na drugim adresie, a potem kliknij **Wyślij kolejny kod**. Powyżej ośmiu kodów na godzinę wysyłanie jest blokowane.

## Oczekiwana wiadomość nie dociera

Zajrzyj do Spamu, Kosza oraz do swoich filtrów i zablokowanych nadawców. Wyszukaj `from:sender` we wszystkich folderach. Sprawdź, czy skrzynka nie jest pełna. Zapytaj nadawcę, czy dostał komunikat o błędzie.

## Moja wiadomość wraca z błędem

Treść zwrotu podaje powód. „User unknown”: adres nie istnieje. „Mailbox full”: skrzynka adresata jest pełna. „Message too large”: załączniki są za duże. „Blocked” lub „spam”: serwer adresata odmawia; napisz do administratora.

## Moje wiadomości trafiają do spamu u innych

Unikaj tematów pisanych wielkimi literami i wiadomości zawierających tylko obraz lub link. Jeśli dotyczy to wszystkich, administrator musi sprawdzić [rekordy DNS](dns).

## Wysyłanie zablokowane: za dużo wiadomości

Każdy [plan](plans) ma swój limit na godzinę. Poczekaj chwilę.

## Załącznik jest odrzucany

25 MB na wiadomość. Większy plik umieść w serwisie do udostępniania plików i wyślij link.

## Moja skrzynka jest pełna

Opróżnij Kosz i Spam, a potem użyj **Porządkowanie › Większe niż 5 MB**.

## Usunąłem wiadomość przez pomyłkę

**Cofnij** od razu albo Kosz › Przywróć. Wiadomość usunięta z Kosza przepada.

## Obrazy się nie wyświetlają

Tak ma być: kliknij **Pokaż obrazy** w wiadomości. W Ustawienia › Czytanie możesz włączyć ich stałe wyświetlanie.

## Powiadomienia nie działają

Zezwól na nie dla tej strony w przeglądarce, włącz je w Ustawienia › Czytanie i trzymaj otwartą kartę.

## Mój program pocztowy odrzuca hasło

Utwórz [hasło aplikacji](apps). Sprawdź IMAP `{host}` port 993 TLS, SMTP port 587 STARTTLS oraz czy nazwą użytkownika jest pełny adres.

## Połączona skrzynka już się nie otwiera

Jej hasło się zmieniło albo jej dostawca wymaga teraz hasła aplikacji. Ustawienia › Skrzynki › Edytuj.

## „Serwer nie istnieje” przy łączeniu skrzynki

Sprawdź u swojego dostawcy pisownię serwera IMAP. Serwera w sieci prywatnej nie można połączyć.

## Przeniesienie stoi w miejscu

Zobacz [Odbieraj inną skrzynkę](transfer). Niektórzy dostawcy ograniczają ilość danych na dzień: przeniesienie wznowi się samo.

## Widzę logowanie, którego nie rozpoznaję

Ustawienia › Bezpieczeństwo: **Wyloguj wszędzie indziej**, zmień hasło, unieważnij nieznane hasła aplikacji i tokeny, włącz weryfikację dwuetapową.

## Dostałem wiadomość, która wygląda, jakby była ode mnie

Każdy może wpisać Twój adres w wiadomości. Jeśli widać czerwony pasek, to fałszywka. Mimo to sprawdź swoje zalogowane przeglądarki.

## Wiadomość mi grozi lub żąda pieniędzy

Nie odpowiadaj, nie płać, niczego nie otwieraj. Kliknij **Zgłoś jako spam**. We Francji: signal-spam.fr, cybermalveillance.gouv.fr i 33700 dla SMS-ów.

## API odpowiada 401

Brakuje tokenu albo jest on błędny, wygasły lub unieważniony. Zobacz [błędy API](errors).

## API odpowiada 429

Odczekaj liczbę sekund podaną w `Retry-After`.

## Mój asystent AI się nie łączy

Dla asystenta online adres musi być dostępny z internetu. Sprawdź, czy kończy się na `/mcp` i czy API jest włączone. Zobacz [Asystenci AI](mcp).

## Strona działa wolno lub źle się wyświetla

Przeładuj ją przez `Ctrl+Shift+R`. Wyłącz rozszerzenia, które zmieniają strony. Strona wymaga nowej przeglądarki.

## Chcę usunąć konto

Zobacz [Twoje dane](data).
