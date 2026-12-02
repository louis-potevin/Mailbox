---
title: Løs et problem
description: Får ikke logget på, melding ikke mottatt, sending avvist, mistet kode, full postkasse og mer.
---
# Løs et problem

Søk etter problemet ditt i feltet øverst på siden, eller bla gjennom denne listen.

## Jeg får ikke logget på

Sjekk hele adressen (`you@{domain}`), og så passordet med øyeikonet. Etter fem forsøk må du vente 15 minutter. Hvis du har slått på **Beskytt e-postapper**, virker passordet ditt bare på dette nettstedet, ikke i et program.

## Jeg har glemt passordet

Det er ikke lagret noe sted: ingen kan hente det fram. Hvis du har en tilgangsnøkkel, logger du på med den. Ellers kan en administrator gi deg et nytt, etter å ha forsikret seg om at det er deg; meldingene dine vil da be om [gjenopprettingsnøkkelen](encryption).

## Jeg har mistet telefonen (verifiseringskode)

På kodeskjermen: **Bruk en gjenopprettingskode**, eller en annen metode hvis du har satt opp en. Har du ingen av dem, kontakter du en administrator.

## Koden fra appen blir avvist

Klokken på telefonen må gå riktig: slå på automatisk tid. En kode virker bare én gang: vent på den neste.

## Jeg får ikke koden på e-post eller SMS

Vent et minutt, se i søppelposten på den andre adressen, og velg så **Send en ny kode**. Etter åtte koder i timen blokkeres sendingen.

## En melding jeg venter på, kommer ikke

Se i Søppelpost, Papirkurv, filtrene dine og blokkerte avsendere. Søk etter `from:sender` i alle mapper. Sjekk at postkassen din ikke er full. Spør avsenderen om de har fått en feilmelding.

## Meldingen min kommer i retur med en feil

Teksten i returmeldingen gir årsaken. «User unknown»: adressen finnes ikke. «Mailbox full»: postkassen til mottakeren er full. «Message too large»: vedleggene er for store. «Blocked» eller «spam»: serveren til mottakeren avviser meldingen; skriv til en administrator.

## Meldingene mine havner i søppelposten hos andre

Unngå emner med store bokstaver og meldinger med bare et bilde eller en lenke. Hvis det gjelder alle, må administratoren sjekke [DNS-oppføringene](dns).

## Sending er blokkert: for mange meldinger

Hver [plan](plans) har sin grense per time. Vent litt.

## Et vedlegg blir avvist

25 MB per melding. For mer: legg filen på en delingstjeneste og send lenken.

## Postkassen min er full

Tøm Papirkurv og Søppelpost, og velg så **Rydd opp › Større enn 5 MB**.

## Jeg slettet en melding ved en feil

**Angre** rett etterpå, eller Papirkurv › Gjenopprett. En melding som er slettet fra Papirkurv, er borte.

## Bilder vises ikke

Det er meningen: **Vis bilder** i meldingen. Innstillinger › Lesing for å alltid vise dem.

## Varsler fungerer ikke

Tillat dem for dette nettstedet i nettleseren, slå dem på under Innstillinger › Lesing, og hold en fane åpen.

## E-postprogrammet mitt avviser passordet

Opprett et [appassord](apps). Sjekk IMAP `{host}` port 993 TLS, SMTP port 587 STARTTLS, og at brukernavnet er hele adressen.

## En tilkoblet postkasse åpnes ikke lenger

Passordet til den er endret, eller leverandøren krever nå et appassord. Innstillinger › Postkasser › Rediger.

## «Serveren finnes ikke» når jeg kobler til en postkasse

Sjekk stavemåten til IMAP-serveren hos leverandøren din. En server på et privat nettverk kan ikke kobles til.

## En overføring står stille

Se [Hent en annen postkasse](transfer). Noen leverandører begrenser mengden per døgn: den fortsetter av seg selv.

## Jeg ser en pålogging jeg ikke kjenner igjen

Innstillinger › Sikkerhet: **Logg av overalt ellers**, endre passordet, trekk tilbake ukjente appassord og tokens, og slå på totrinnsverifisering.

## Jeg har fått en melding som ser ut til å komme fra meg selv

Hvem som helst kan skrive adressen din i en melding. Hvis det røde banneret vises, er den falsk. Sjekk likevel de påloggede nettleserne dine.

## En melding truer meg eller krever penger

Ikke svar, ikke betal, ikke åpne noe. **Rapporter som søppelpost**. I Frankrike: signal-spam.fr, cybermalveillance.gouv.fr og 33700 for SMS-er.

## API-et svarer 401

Tokenet mangler, er feil, utløpt eller trukket tilbake. Se [API-feilene](errors).

## API-et svarer 429

Vent det antallet sekunder som står i `Retry-After`.

## AI-assistenten min kobler ikke til

Adressen må kunne nås fra internett for en assistent på nett. Sjekk at den slutter på `/mcp`, og at API-et er slått på. Se [AI-assistenter](mcp).

## Nettstedet er tregt eller vises feil

Last inn på nytt med `Ctrl+Shift+R`. Slå av utvidelser som endrer sider. Nettstedet krever en nyere nettleser.

## Jeg vil slette kontoen min

Se [Dataene dine](data).
