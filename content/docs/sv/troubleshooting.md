---
title: Lös ett problem
description: Kan inte logga in, meddelande som inte kommer fram, sändning som avvisas, borttappad kod, full brevlåda med mera.
---
# Lös ett problem

Leta efter ditt problem med fältet högst upp på sidan, eller bläddra i listan.

## Jag kan inte logga in

Kontrollera hela adressen (`you@{domain}`) och sedan lösenordet med ögonikonen. Efter fem försök får du vänta 15 minuter. Om du har slagit på **Skydda e-postappar** fungerar ditt lösenord bara på den här webbplatsen, inte i ett program.

## Jag har glömt mitt lösenord

Det sparas ingenstans: ingen kan ta fram det. Om du har en passkey loggar du in med den. Annars kan en administratör ange ett nytt, efter att ha försäkrat sig om att det är du; dina meddelanden ber då om din [återställningsnyckel](encryption).

## Jag har tappat bort min mobil (verifieringskod)

På kodskärmen väljer du **Använd en återställningskod**, eller en annan metod om du har konfigurerat en. Om du inte har någon av dem kontaktar du en administratör.

## Appens kod avvisas

Tiden i din mobil måste vara exakt: slå på automatisk tid. En kod fungerar bara en gång: vänta på nästa.

## Jag får inte koden via e-post eller SMS

Vänta en minut, titta i skräpposten för den andra adressen och välj sedan **Skicka en ny kod**. Efter åtta koder per timme blockeras sändningen.

## Ett väntat meddelande kommer inte fram

Titta i Skräppost, Papperskorg och i dina filter och blockerade avsändare. Sök `from:sender` i alla mappar. Kontrollera att din brevlåda inte är full. Fråga avsändaren om hen fick ett felmeddelande.

## Mitt meddelande studsar med ett fel

Texten i studsmeddelandet anger orsaken. ”User unknown”: adressen finns inte. ”Mailbox full”: mottagarens brevlåda är full. ”Message too large”: bilagorna är för stora. ”Blocked” eller ”spam”: mottagarens server vägrar ta emot; skriv till en administratör.

## Mina meddelanden hamnar i andras skräppost

Undvik ämnen med versaler och meddelanden som bara innehåller en bild eller en länk. Om alla drabbas måste administratören kontrollera [DNS-posterna](dns).

## Sändningen är blockerad: för många meddelanden

Varje [abonnemang](plans) har sin gräns per timme. Vänta en stund.

## En bilaga avvisas

25 MB per meddelande. För större filer lägger du filen på en delningstjänst och skickar länken.

## Min brevlåda är full

Töm Papperskorg och Skräppost och välj sedan **Städa › Större än 5 MB**.

## Jag tog bort ett meddelande av misstag

**Ångra** direkt efteråt, eller Papperskorg › Återställ. Ett meddelande som tas bort från Papperskorg går förlorat.

## Bilder visas inte

Det är avsiktligt: **Visa bilder** i meddelandet. Inställningar › Läsning för att alltid visa dem.

## Aviseringar fungerar inte

Tillåt dem för den här webbplatsen i webbläsaren, slå på dem under Inställningar › Läsning och håll en flik öppen.

## Mitt e-postprogram avvisar lösenordet

Skapa ett [applösenord](apps). Kontrollera IMAP `{host}` port 993 TLS, SMTP port 587 STARTTLS, och att användaren är hela adressen.

## En ansluten brevlåda öppnas inte längre

Dess lösenord har ändrats, eller så kräver leverantören numera ett applösenord. Inställningar › Brevlådor › Redigera.

## ”Servern finns inte” när du ansluter en brevlåda

Kontrollera stavningen av IMAP-servern hos din leverantör. En server i ett privat nätverk kan inte anslutas.

## En överföring står still

Se [Ta emot en annan brevlåda](transfer). Vissa leverantörer begränsar mängden per dygn: den fortsätter av sig själv.

## Jag ser en inloggning som jag inte känner igen

Inställningar › Säkerhet: **Logga ut överallt annars**, byt lösenord, återkalla okända applösenord och token, och slå på tvåstegsverifiering.

## Jag har fått ett meddelande som verkar komma från mig själv

Vem som helst kan skriva din adress i ett meddelande. Om den röda banderollen visas är det en förfalskning. Kontrollera ändå dina inloggade webbläsare.

## Ett meddelande hotar mig eller kräver pengar

Svara inte, betala inte, öppna ingenting. **Rapportera som skräppost**. I Frankrike: signal-spam.fr, cybermalveillance.gouv.fr och 33700 för sms.

## API:t svarar 401

Token saknas, är fel, har gått ut eller har återkallats. Se [API-felen](errors).

## API:t svarar 429

Vänta det antal sekunder som anges i `Retry-After`.

## Min AI-assistent ansluter inte

Adressen måste gå att nå från internet för en assistent på nätet. Kontrollera att den slutar på `/mcp` och att API:t är påslaget. Se [AI-assistenter](mcp).

## Webbplatsen är långsam eller visas fel

Ladda om med `Ctrl+Shift+R`. Stäng av tillägg som ändrar sidor. Webbplatsen kräver en nyare webbläsare.

## Jag vill ta bort mitt konto

Se [Dina data](data).
