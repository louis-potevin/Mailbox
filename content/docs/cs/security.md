---
title: Zabezpečení
description: Dvoufázové ověření, hesla aplikací, přihlášené prohlížeče a vaše data.
---
# Zabezpečení

Všechno najdete v Nastavení › Zabezpečení.

## Přístupové klíče

Přístupový klíč vás přihlásí otiskem prstu, obličejem nebo kódem zařízení, bez hesla. Funguje jen na tomto webu: falešný web z něj nic nezíská. Žádný další kód se potom nevyžaduje, protože zařízení už ověřilo, že jste to vy.

Vytvořte si ho v Nastavení › Zabezpečení › Přístupové klíče. Odemyká také vaše [šifrované zprávy](encryption), k čemuž je potřeba novější prohlížeč a zařízení (rozšíření WebAuthn „PRF“). Pokud to zařízení neumí, vytvoření se odmítne a nic se nezmění.

Heslo a klíč pro obnovení si ponechte: pomohou, pokud zařízení ztratíte.

## Dvoufázové ověření

Po zadání hesla prokáže kód, že jste to vy. K dispozici jsou tři metody, které lze kombinovat:

| Metoda | Síla |
| --- | --- |
| Ověřovací aplikace | Nejlepší: funguje offline, není co zachytit |
| Kód e-mailem na jinou adresu | Stejně bezpečné jako ta druhá schránka |
| Kód přes SMS (pokud ho služba nabízí) | Lepší než nic: textové zprávy lze odchytit |

Deset **záložních kódů** si uložte na bezpečné místo: každý jednou otevře váš účet, pokud ztratíte telefon. Prohlížeč, kterému důvěřujete, může kód 30 dní přeskakovat.

## Poštovní programy

Poštovní program nemůže o kód požádat. Dokud nestisknete **Chránit poštovní aplikace**, může se dál připojovat jen s vaším heslem. Potom každý program potřebuje [heslo aplikace](apps) a vaše vlastní heslo funguje jen na tomto webu.

## Přihlášené prohlížeče

Seznam ukazuje každý prohlížeč s jeho adresou a dobou posledního použití. Kterýkoli z nich můžete odhlásit. Zpráva vás upozorní na přihlášení z nového zařízení a na každou změnu zabezpečení.

## Vaše data

Nastavení › Vaše data exportuje všechny zprávy a kontakty a umožňuje smazat účet. Smazaný účet se odstraní po {days} dnech; když se do té doby přihlásíte, zůstane zachován. Adresu už nikdo nemůže znovu zaregistrovat.

Uchovává se jen otisk vašeho hesla, a to na poštovním serveru, který ho ověřuje. Otevřená relace ho drží zašifrovaný klíčem, který má jen váš prohlížeč.
