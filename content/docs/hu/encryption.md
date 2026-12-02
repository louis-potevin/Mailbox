---
title: Titkosítás
description: Ki olvashatja az üzeneteit, hogyan állíthatja helyre őket, és mik a korlátok.
---
# Titkosítás

## Hogyan működik

Minden fióknak van egy kulcspárja. Amikor egy üzenet megérkezik, a nyilvános kulccsal titkosítjuk; csak a titkos kulcs nyitja meg, azt pedig a jelszava zárja. A [hozzáférési kulcsainak](security), az alkalmazásjelszavainak és a tokenjeinek mind saját záruk van.

A rendszergazdáknál egyik kulcs sincs meg. Sem elolvasni, sem visszaszerezni nem tudják az üzeneteit, még kérésre sem. A kiszolgáló indexei nem tárolnak sem tárgyat, sem feladót, sem szöveget: a keresés akkor történik, amikor be van jelentkezve.

## Helyreállítási kulcs

Hozza létre a Beállítások › Biztonság menüben, és írja fel a számítógépétől távol. Ha a jelszavát visszaállítják, csak ez a kulcs, a korábbi jelszava vagy egy hozzáférési kulcs nyitja meg az üzeneteit. Új kulcs létrehozása érvényteleníti a korábbit.

## Elfelejtett jelszó

Egy rendszergazda adhat Önnek új jelszót, de az üzenetei zárva maradnak. Bejelentkezéskor három lehetősége van:

1. a helyreállítási kulcs;
2. a korábbi jelszó;
3. újrakezdés új kulcsokkal: ugyanúgy fogad és küld leveleket, mint korábban, de a régi üzeneteket már senki sem tudja elolvasni.

## Amire nem terjed ki

- A kiszolgáló titkosítatlanul látja az üzenetet, amikor fogadja, kiszűri belőle a kéretlen leveleket és elküldi. Ez nem végpontok közötti titkosítás.
- A feladó, a címzett és az időpont a műszaki naplókba kerül.
- A névjegyek, a címkék, a szűrők és a beállítások nincsenek így titkosítva.
- Az időzített üzenetet a kiszolgáló zárja le, mert Ön nélkül kell elküldenie.
- A folyamatosan fogadott postafiók egy lezárt jelszót hagy a kiszolgálón, amíg le nem állítja.
- Aki módosítja a kiszolgáló szoftverét, megszerezheti a jövőbeli bejelentkezések jelszavait.
