---
title: Kryptering
description: Vem som kan läsa dina meddelanden, hur du återfår dem och vilka gränserna är.
---
# Kryptering

## Så fungerar det

Varje konto har ett nyckelpar. När ett meddelande kommer in krypteras det med den publika nyckeln; bara den privata nyckeln öppnar det, och den är låst med ditt lösenord. Dina [passkeys](security), applösenord och token har var sitt eget lås.

Administratörer har ingen av de här nycklarna. De kan varken läsa eller hämta ut dina meddelanden, inte ens om de blir ombedda. Serverns index sparar inget ämne, ingen avsändare och ingen text: sökningen sker medan du är inloggad.

## Återställningsnyckel

Skapa den under Inställningar › Säkerhet, och skriv ned den någonstans utanför datorn. Om ditt lösenord återställs är det bara den här nyckeln, ditt tidigare lösenord eller en passkey som öppnar dina meddelanden. När du skapar en ny slutar den tidigare att gälla.

## Glömt lösenord

En administratör kan ge dig ett nytt lösenord, men dina meddelanden förblir låsta. När du loggar in har du tre val:

1. återställningsnyckeln;
2. det tidigare lösenordet;
3. börja om med nya nycklar: du tar emot och skickar som förut, men de gamla meddelandena kan inte längre läsas av någon.

## Vad som inte omfattas

- Servern ser ett meddelande i klartext medan det tas emot, filtreras för skräppost och skickas. Det här är inte totalsträckskryptering.
- Avsändare, mottagare och tidpunkt passerar genom tekniska loggar.
- Kontakter, etiketter, filter och inställningar krypteras inte på det här sättet.
- Ett schemalagt meddelande förseglas av servern, som måste skicka det utan dig.
- En brevlåda som tas emot löpande lämnar ett förseglat lösenord på servern, tills du stoppar den.
- Någon som ändrar programvaran på servern skulle kunna komma åt lösenorden vid framtida inloggningar.
