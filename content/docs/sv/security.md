---
title: Säkerhet
description: Tvåstegsverifiering, applösenord, inloggade webbläsare och dina data.
---
# Säkerhet

Allt finns under Inställningar › Säkerhet.

## Passkeys

En passkey loggar in dig med fingret, ansiktet eller enhetens kod, utan lösenord. Den fungerar bara på den här webbplatsen: en falsk webbplats får ingenting ut av den. Ingen kod efterfrågas efteråt, eftersom enheten redan har kontrollerat att det är du.

Skapa en under Inställningar › Säkerhet › Passkeys. Den låser också upp dina [krypterade meddelanden](encryption), vilket kräver en nyare webbläsare och enhet (WebAuthn-tillägget ”PRF”). Om enheten inte klarar det avvisas skapandet och inget ändras.

Behåll ditt lösenord och din återställningsnyckel: de hjälper om du tappar bort enheten.

## Tvåstegsverifiering

Efter ditt lösenord bevisar en kod att det är du. Tre metoder, som kan kombineras:

| Metod | Styrka |
| --- | --- |
| Autentiseringsapp | Bäst: fungerar utan uppkoppling, inget att avlyssna |
| Kod via e-post, till en annan adress | Lika säker som den andra brevlådan |
| Kod via SMS (om tjänsten erbjuder det) | Bättre än ingenting: sms kan kapas |

Förvara de tio **återställningskoderna** på ett säkert ställe: var och en öppnar ditt konto en gång om du tappar bort mobilen. En webbläsare du litar på kan hoppa över koden i 30 dagar.

## E-postprogram

Ett e-postprogram kan inte be om en kod. Tills du trycker på **Skydda e-postappar** kan det fortfarande ansluta med bara ditt lösenord. Efter det behöver varje program ett [applösenord](apps), och ditt eget lösenord fungerar bara på den här webbplatsen.

## Inloggade webbläsare

Listan visar varje webbläsare med dess adress och när den senast användes. Vilken som helst av dem kan loggas ut. Ett meddelande informerar dig om inloggningar från en ny enhet och om varje ändring av din säkerhet.

## Dina data

Inställningar › Dina data exporterar alla meddelanden och kontakter, och tar bort ditt konto. Ett borttaget konto raderas efter {days} dagar; loggar du in innan dess behålls det. Ingen kan registrera adressen igen.

Bara ett fingeravtryck av ditt lösenord sparas, av e-postservern som kontrollerar det. En öppen session förvarar det krypterat med en nyckel som bara din webbläsare har.
