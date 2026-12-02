---
title: Bezpieczeństwo
description: Weryfikacja dwuetapowa, hasła aplikacji, zalogowane przeglądarki i Twoje dane.
---
# Bezpieczeństwo

Wszystko znajdziesz w Ustawienia › Bezpieczeństwo.

## Klucze dostępu

Klucz dostępu loguje Cię odciskiem palca, twarzą lub kodem urządzenia, bez hasła. Działa tylko w tym serwisie: fałszywa strona nic z niego nie uzyska. Potem nie jest wymagany żaden kod, bo urządzenie już sprawdziło, że to Ty.

Utwórz go w Ustawienia › Bezpieczeństwo › Klucze dostępu. Odblokowuje też Twoje [zaszyfrowane wiadomości](encryption), do czego potrzebna jest nowa przeglądarka i nowe urządzenie (rozszerzenie WebAuthn „PRF”). Jeśli urządzenie tego nie potrafi, utworzenie klucza zostanie odrzucone i nic się nie zmieni.

Zachowaj hasło i klucz odzyskiwania: pomogą, jeśli zgubisz urządzenie.

## Weryfikacja dwuetapowa

Po haśle kod potwierdza, że to Ty. Trzy metody, które można łączyć:

| Metoda | Siła |
| --- | --- |
| Aplikacja uwierzytelniająca | Najlepsza: działa offline, nie ma czego przechwycić |
| Kod e-mailem, na inny adres | Tak bezpieczna jak tamta skrzynka |
| Kod SMS-em (jeśli usługa go oferuje) | Lepsze niż nic: SMS-y można przechwycić |

Przechowuj dziesięć **kodów odzyskiwania** w bezpiecznym miejscu: każdy z nich raz otwiera Twoje konto, jeśli zgubisz telefon. Przeglądarka, której ufasz, może pomijać kod przez 30 dni.

## Programy pocztowe

Program pocztowy nie może poprosić o kod. Dopóki nie naciśniesz **Chroń aplikacje pocztowe**, może się nadal łączyć samym hasłem. Potem każdy program potrzebuje [hasła aplikacji](apps), a Twoje własne hasło działa tylko w tym serwisie.

## Zalogowane przeglądarki

Lista pokazuje każdą przeglądarkę z jej adresem i czasem ostatniego użycia. Każdą z nich można wylogować. Wiadomość informuje Cię o logowaniach z nowego urządzenia i o każdej zmianie zabezpieczeń.

## Twoje dane

Ustawienia › Twoje dane eksportuje wszystkie wiadomości i kontakty oraz usuwa konto. Usunięte konto jest kasowane po {days} dniach; zalogowanie się przed tym terminem je zachowuje. Nikt nie może ponownie zarejestrować tego adresu.

Przechowywany jest tylko odcisk Twojego hasła, przez serwer pocztowy, który je sprawdza. Otwarta sesja przechowuje je zaszyfrowane kluczem, który ma tylko Twoja przeglądarka.
