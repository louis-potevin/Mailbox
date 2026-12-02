---
title: Ongelman ratkaiseminen
description: Kirjautuminen ei onnistu, viesti ei tule perille, lähetys hylätään, koodi kadonnut, postilaatikko täynnä ja muuta.
---
# Ongelman ratkaiseminen

Etsi ongelmaasi sivun yläreunan kentällä tai selaa tätä luetteloa.

## En pääse kirjautumaan

Tarkista koko osoite (`you@{domain}`) ja sitten salasana silmäkuvakkeen avulla. Viiden yrityksen jälkeen odota 15 minuuttia. Jos otit käyttöön valinnan **Suojaa sähköpostisovellukset**, salasanasi toimii vain tällä sivustolla, ei ohjelmassa.

## Unohdin salasanani

Sitä ei ole tallennettu minnekään: kukaan ei voi palauttaa sitä. Jos sinulla on pääsyavain, kirjaudu sillä. Muuten ylläpitäjä voi asettaa uuden salasanan varmistettuaan, että kyse on sinusta; viestisi kysyvät silloin [palautusavaintasi](encryption).

## Kadotin puhelimeni (vahvistuskoodi)

Valitse koodinäkymässä **Käytä palautuskoodia** tai jokin muu tapa, jos olet ottanut sellaisen käyttöön. Jos sinulla ei ole mitään näistä, ota yhteyttä ylläpitäjään.

## Sovelluksen koodi hylätään

Puhelimesi kellonajan on oltava tarkka: ota automaattinen aika käyttöön. Koodi toimii vain kerran: odota seuraavaa.

## En saa koodia sähköpostilla tai tekstiviestillä

Odota minuutti, katso toisen osoitteen roskapostikansio ja valitse sitten **Lähetä uusi koodi**. Yli kahdeksan koodia tunnissa estää lähettämisen.

## Odotettu viesti ei tule

Katso roskaposti, roskakori sekä suodattimesi ja estetyt lähettäjät. Hae `from:sender` kaikista kansioista. Tarkista, ettei postilaatikkosi ole täynnä. Kysy lähettäjältä, saiko hän virheilmoituksen.

## Viestini palautuu virheen kanssa

Palautusviestin teksti kertoo syyn. ”User unknown”: osoitetta ei ole olemassa. ”Mailbox full”: vastaanottajan postilaatikko on täynnä. ”Message too large”: liitteet ovat liian suuria. ”Blocked” tai ”spam”: vastaanottajan palvelin hylkää viestin; kirjoita ylläpitäjälle.

## Viestini päätyvät muiden roskapostiin

Vältä isoilla kirjaimilla kirjoitettuja aiheita ja viestejä, joissa on vain kuva tai linkki. Jos ongelma koskee kaikkia, ylläpitäjän on tarkistettava [DNS-tietueet](dns).

## Lähetys on estetty: liian monta viestiä

Jokaisella [paketilla](plans) on tuntikohtainen raja. Odota hetki.

## Liite hylätään

25 Mt viestiä kohden. Suuremmille tiedostoille käytä jakopalvelua ja lähetä linkki.

## Postilaatikkoni on täynnä

Tyhjennä roskakori ja roskaposti ja valitse sitten **Siivoa › Yli 5 Mt**.

## Poistin viestin vahingossa

**Kumoa** heti perään tai Roskakori › Palauta. Roskakorista poistettu viesti on menetetty.

## Kuvat eivät näy

Näin on tarkoitus: valitse viestissä **Näytä kuvat**. Asetukset › Lukeminen näyttää ne aina.

## Ilmoitukset eivät toimi

Salli ne tälle sivustolle selaimessa, ota ne käyttöön kohdassa Asetukset › Lukeminen ja pidä välilehti auki.

## Sähköpostiohjelmani hylkää salasanan

Luo [sovellussalasana](apps). Tarkista IMAP `{host}` portti 993 TLS, SMTP portti 587 STARTTLS ja että käyttäjänimi on koko osoite.

## Yhdistetty postilaatikko ei enää aukea

Sen salasana on vaihtunut, tai palveluntarjoaja vaatii nyt sovellussalasanan. Asetukset › Postilaatikot › Muokkaa.

## ”Palvelinta ei ole olemassa” postilaatikkoa yhdistettäessä

Tarkista IMAP-palvelimen kirjoitusasu palveluntarjoajaltasi. Yksityisessä verkossa olevaa palvelinta ei voi yhdistää.

## Siirto ei enää etene

Katso [Vastaanota toinen postilaatikko](transfer). Jotkin palveluntarjoajat rajoittavat päivittäistä määrää: siirto jatkuu itsestään.

## Näen kirjautumisen, jota en tunnista

Asetukset › Turvallisuus: **Kirjaa ulos kaikkialta muualta**, vaihda salasanasi, peruuta tuntemattomat sovellussalasanat ja tunnisteet ja ota kaksivaiheinen todennus käyttöön.

## Sain viestin, joka näyttää tulevan itseltäni

Kuka tahansa voi kirjoittaa osoitteesi viestiin. Jos punainen palkki näkyy, viesti on väärennös. Tarkista silti kirjautuneet selaimesi.

## Viesti uhkailee minua tai pyytää rahaa

Älä vastaa, älä maksa, älä avaa mitään. **Ilmoita roskapostiksi**. Ranskassa: signal-spam.fr, cybermalveillance.gouv.fr ja tekstiviesteille 33700.

## API vastaa 401

Tunniste puuttuu, on väärä, vanhentunut tai peruttu. Katso [API-virheet](errors).

## API vastaa 429

Odota `Retry-After`-otsakkeen ilmoittama määrä sekunteja.

## Tekoälyavustajani ei saa yhteyttä

Verkossa toimivaa avustajaa varten osoitteen on oltava tavoitettavissa internetistä. Tarkista, että se päättyy `/mcp`, ja että API on käytössä. Katso [Tekoälyavustajat](mcp).

## Sivusto on hidas tai näkyy väärin

Lataa sivu uudelleen näppäimillä `Ctrl+Shift+R`. Poista käytöstä laajennukset, jotka muuttavat sivuja. Sivusto vaatii uuden selaimen.

## Haluan poistaa tilini

Katso [Tietosi](data).
