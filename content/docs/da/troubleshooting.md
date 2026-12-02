---
title: Løs et problem
description: Kan ikke logge ind, besked ikke modtaget, afsendelse afvist, mistet kode, fuld postkasse og mere.
---
# Løs et problem

Søg efter dit problem i feltet øverst på siden, eller gennemse denne liste.

## Jeg kan ikke logge ind

Kontrollér hele adressen (`you@{domain}`) og derefter adgangskoden med øje-ikonet. Efter fem forsøg skal du vente 15 minutter. Hvis du har slået **Beskyt mailapps** til, virker din adgangskode kun på dette websted, ikke i et program.

## Jeg har glemt min adgangskode

Den er ikke gemt nogen steder: ingen kan finde den frem. Hvis du har en adgangsnøgle, så log ind med den. Ellers kan en administrator give dig en ny, efter at have sikret sig, at det er dig; dine beskeder vil derefter bede om din [gendannelsesnøgle](encryption).

## Jeg har mistet min telefon (bekræftelseskode)

På kodeskærmen: **Brug en gendannelseskode** eller en anden metode, hvis du har sat en op. Har du ingen af dem, så kontakt en administrator.

## Koden fra appen bliver afvist

Klokken på din telefon skal være præcis: slå automatisk tid til. En kode virker kun én gang: vent på den næste.

## Jeg får ikke koden via mail eller sms

Vent et minut, kig i uønsket post på den anden adresse, og vælg derefter **Send en ny kode**. Efter otte koder i timen blokeres afsendelsen.

## En besked, jeg venter på, kommer ikke

Kig i Uønsket post, Papirkurv og dine filtre og blokerede afsendere. Søg efter `from:sender` i alle mapper. Kontrollér, at din postkasse ikke er fuld. Spørg afsenderen, om vedkommende har fået en fejlmeddelelse.

## Min besked kommer retur med en fejl

Teksten i returbeskeden fortæller årsagen. "User unknown": adressen findes ikke. "Mailbox full": modtagerens postkasse er fuld. "Message too large": de vedhæftede filer er for store. "Blocked" eller "spam": modtagerens server afviser beskeden; skriv til en administrator.

## Mine beskeder havner i andres uønskede post

Undgå emner med store bogstaver og beskeder, der kun består af et billede eller et link. Hvis det gælder alle, skal administratoren kontrollere [DNS-posterne](dns).

## Afsendelse er blokeret: for mange beskeder

Hvert [abonnement](plans) har sin grænse pr. time. Vent lidt.

## En vedhæftet fil bliver afvist

25 MB pr. besked. Til større filer: læg filen på en delingstjeneste, og send linket.

## Min postkasse er fuld

Tøm Papirkurv og Uønsket post, og vælg derefter **Ryd op › Større end 5 MB**.

## Jeg har slettet en besked ved en fejl

**Fortryd** lige efter, eller Papirkurv › Gendan. En besked, der er slettet fra Papirkurv, er tabt.

## Billeder vises ikke

Det er meningen: **Vis billeder** i beskeden. Indstillinger › Læsning for altid at vise dem.

## Notifikationer virker ikke

Tillad dem for dette websted i browseren, slå dem til under Indstillinger › Læsning, og hold en fane åben.

## Mit mailprogram afviser adgangskoden

Opret en [app-adgangskode](apps). Kontrollér IMAP `{host}` port 993 TLS, SMTP port 587 STARTTLS, og at brugernavnet er hele adressen.

## En tilknyttet postkasse åbner ikke længere

Dens adgangskode er ændret, eller dens udbyder kræver nu en app-adgangskode. Indstillinger › Postkasser › Rediger.

## "Serveren findes ikke", når jeg tilknytter en postkasse

Kontrollér stavningen af IMAP-serveren hos din udbyder. En server på et privat netværk kan ikke tilknyttes.

## En overførsel står stille

Se [Modtag en anden postkasse](transfer). Nogle udbydere begrænser mængden pr. dag: den fortsætter af sig selv.

## Jeg ser et login, jeg ikke genkender

Indstillinger › Sikkerhed: **Log ud overalt andre steder**, skift din adgangskode, tilbagekald ukendte app-adgangskoder og tokens, og slå totrinsbekræftelse til.

## Jeg har fået en besked, der ser ud til at komme fra mig selv

Alle kan skrive din adresse i en besked. Hvis den røde bjælke er der, er det en forfalskning. Kontrollér alligevel dine browsere, der er logget ind.

## En besked truer mig eller kræver penge

Svar ikke, betal ikke, åbn ingenting. **Anmeld som uønsket**. I Frankrig: signal-spam.fr, cybermalveillance.gouv.fr og 33700 for sms'er.

## API'en svarer 401

Tokenet mangler, er forkert, udløbet eller tilbagekaldt. Se [API-fejlene](errors).

## API'en svarer 429

Vent det antal sekunder, der står i `Retry-After`.

## Min AI-assistent kan ikke oprette forbindelse

Adressen skal kunne nås fra internettet, hvis assistenten er online. Kontrollér, at den ender på `/mcp`, og at API'en er slået til. Se [AI-assistenter](mcp).

## Webstedet er langsomt eller vises forkert

Genindlæs med `Ctrl+Shift+R`. Slå udvidelser fra, der ændrer sider. Webstedet kræver en nyere browser.

## Jeg vil slette min konto

Se [Dine data](data).
