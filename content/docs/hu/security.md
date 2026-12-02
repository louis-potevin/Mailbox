---
title: Biztonság
description: Kétlépéses azonosítás, alkalmazásjelszavak, bejelentkezett böngészők és az Ön adatai.
---
# Biztonság

Minden a Beállítások › Biztonság menüben található.

## Hozzáférési kulcsok

A hozzáférési kulcs jelszó nélkül jelentkezteti be az ujjával, az arcával vagy az eszköze kódjával. Csak ezen a webhelyen működik: egy hamis webhely semmit sem nyer vele. Utána nem kérünk kódot, mert az eszköz már ellenőrizte, hogy Ön az.

Hozzon létre egyet a Beállítások › Biztonság › Hozzáférési kulcsok menüben. A [titkosított üzeneteit](encryption) is feloldja, ehhez friss böngésző és eszköz kell (WebAuthn „PRF” bővítmény). Ha az eszköz erre nem képes, a létrehozás elutasításra kerül, és semmi sem változik.

Őrizze meg a jelszavát és a helyreállítási kulcsát: segítenek, ha elveszíti az eszközt.

## Kétlépéses azonosítás

A jelszava után egy kód igazolja, hogy Ön az. Három módszer van, amelyek kombinálhatók:

| Módszer | Erősség |
| --- | --- |
| Hitelesítő alkalmazás | A legjobb: offline is működik, nincs mit elfogni |
| Kód e-mailben, egy másik címre | Annyira biztonságos, mint az a másik postafiók |
| Kód SMS-ben (ha a szolgáltatás kínálja) | Jobb a semminél: a szöveges üzenetek eltéríthetők |

Tartsa biztonságos helyen a tíz **helyreállítási kódot**: ha elveszíti a telefonját, mindegyik egyszer nyitja meg a fiókját. Egy megbízható böngészőben 30 napig kihagyható a kód.

## Levelezőprogramok

A levelezőprogram nem tud kódot kérni. Amíg meg nem nyomja a **Levelezőalkalmazások védelme** gombot, a program továbbra is csatlakozhat csupán a jelszavával. Utána minden programnak [alkalmazásjelszó](apps) kell, a saját jelszava pedig csak ezen a webhelyen működik.

## Bejelentkezett böngészők

A lista minden böngészőt mutat a címével és azzal, mikor használták utoljára. Bármelyik kijelentkeztethető. Üzenetben értesítjük az új eszközről történő bejelentkezésekről és a biztonsági beállítások minden módosításáról.

## Az Ön adatai

A Beállítások › Az Ön adatai menüben exportálhatja az összes üzenetét és névjegyét, és törölheti a fiókját. A törölt fiók {days} nap után megszűnik; ha addig bejelentkezik, megmarad. A címet senki sem regisztrálhatja újra.

A jelszavából csak egy ujjlenyomatot őriz meg az azt ellenőrző levelezőkiszolgáló. A nyitott munkamenet egy olyan kulccsal titkosítva tárolja, amely csak az Ön böngészőjénél van meg.
