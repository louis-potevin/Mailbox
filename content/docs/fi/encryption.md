---
title: Salaus
description: Kuka voi lukea viestisi, miten saat ne takaisin ja mitkä ovat rajat.
---
# Salaus

## Miten se toimii

Jokaisella tilillä on avainpari. Kun viesti saapuu, se salataan julkisella avaimella; vain yksityinen avain avaa sen, ja se on lukittu salasanallasi. [Pääsyavaimillasi](security), sovellussalasanoillasi ja tunnisteillasi on kullakin oma lukkonsa.

Ylläpitäjillä ei ole yhtään näistä avaimista. He eivät voi lukea eivätkä noutaa viestejäsi, vaikka sitä pyydettäisiin. Palvelimen hakemistoihin ei tallennu aihetta, lähettäjää eikä tekstiä: haku tapahtuu, kun olet kirjautuneena.

## Palautusavain

Luo se kohdassa Asetukset › Turvallisuus ja kirjoita se muistiin muualle kuin tietokoneellesi. Jos salasanasi nollataan, vain tämä avain, entinen salasanasi tai pääsyavain avaa viestisi. Uuden luominen mitätöi edellisen.

## Unohtunut salasana

Ylläpitäjä voi antaa sinulle uuden salasanan, mutta viestisi pysyvät lukittuina. Kun kirjaudut sisään, sinulla on kolme vaihtoehtoa:

1. palautusavain;
2. entinen salasana;
3. aloita alusta uusilla avaimilla: vastaanotat ja lähetät kuten ennenkin, mutta vanhoja viestejä ei voi enää lukea kukaan.

## Mitä salaus ei kata

- Palvelin näkee viestin selväkielisenä, kun se vastaanottaa sen, suodattaa roskapostia ja lähettää sen. Tämä ei ole päästä päähän -salausta.
- Lähettäjä, vastaanottaja ja aika kulkevat teknisten lokien kautta.
- Yhteystietoja, tunnisteita, suodattimia ja asetuksia ei salata tällä tavalla.
- Ajastetun viestin sinetöi palvelin, jonka on lähetettävä se ilman sinua.
- Jatkuvasti vastaanotettava postilaatikko jättää sinetöidyn salasanan palvelimelle, kunnes lopetat sen.
- Joku, joka muuttaa palvelimen ohjelmistoa, voisi saada tulevien kirjautumisten salasanat.
