---
title: Turvallisuus
description: Kaksivaiheinen todennus, sovellussalasanat, kirjautuneet selaimet ja tietosi.
---
# Turvallisuus

Kaikki löytyy kohdasta Asetukset › Turvallisuus.

## Pääsyavaimet

Pääsyavaimella kirjaudut sisään sormenjäljellä, kasvoilla tai laitteesi koodilla ilman salasanaa. Se toimii vain tällä sivustolla: väärennetty sivusto ei saa siitä mitään. Koodia ei kysytä jälkikäteen, koska laite on jo tarkistanut, että se olet sinä.

Luo pääsyavain kohdassa Asetukset › Turvallisuus › Pääsyavaimet. Se avaa myös [salatut viestisi](encryption), mikä vaatii uuden selaimen ja laitteen (WebAuthn-laajennus ”PRF”). Jos laite ei pysty siihen, luominen estetään eikä mikään muutu.

Säilytä salasanasi ja palautusavaimesi: niistä on apua, jos menetät laitteen.

## Kaksivaiheinen todennus

Salasanan jälkeen koodi todistaa, että se olet sinä. Tapoja on kolme, ja niitä voi yhdistää:

| Tapa | Vahvuus |
| --- | --- |
| Todennussovellus | Paras: toimii ilman verkkoyhteyttä, ei mitään siepattavaa |
| Koodi sähköpostilla toiseen osoitteeseen | Yhtä turvallinen kuin se toinen postilaatikko |
| Koodi tekstiviestillä (jos palvelu tarjoaa sen) | Parempi kuin ei mitään: tekstiviestejä voidaan kaapata |

Säilytä kymmenen **palautuskoodia** turvallisessa paikassa: kukin avaa tilisi kerran, jos menetät puhelimesi. Luotettu selain voi ohittaa koodin 30 päivän ajan.

## Sähköpostiohjelmat

Sähköpostiohjelma ei voi kysyä koodia. Kunnes painat **Suojaa sähköpostisovellukset**, se voi yhä muodostaa yhteyden pelkällä salasanallasi. Sen jälkeen jokainen ohjelma tarvitsee [sovellussalasanan](apps), ja oma salasanasi toimii vain tällä sivustolla.

## Kirjautuneet selaimet

Luettelossa näkyy jokainen selain, sen osoite ja milloin sitä viimeksi käytettiin. Minkä tahansa niistä voi kirjata ulos. Saat viestin kirjautumisista uudelta laitteelta ja jokaisesta turvallisuuteesi tehdystä muutoksesta.

## Tietosi

Asetukset › Tietosi vie kaikki viestit ja yhteystiedot sekä poistaa tilisi. Poistettu tili tuhotaan {days} päivän kuluttua; jos kirjaudut sisään sitä ennen, tili säilyy. Kukaan ei voi rekisteröidä osoitetta uudelleen.

Salasanastasi säilytetään vain sormenjälki, ja sen säilyttää postipalvelin, joka tarkistaa salasanan. Avoin istunto säilyttää sen salattuna avaimella, joka on vain selaimellasi.
