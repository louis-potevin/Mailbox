---
title: Rezolvă o problemă
description: Nu te poți autentifica, mesaj neprimit, trimitere refuzată, cod pierdut, căsuță plină și altele.
---
# Rezolvă o problemă

Caută-ți problema cu câmpul din partea de sus a paginii sau parcurge această listă.

## Nu mă pot autentifica

Verifică adresa completă (`you@{domain}`), apoi parola, cu pictograma ochi. După cinci încercări, așteaptă 15 minute. Dacă ai activat **Protejează aplicațiile de e-mail**, parola ta funcționează doar pe acest site, nu într-un program.

## Mi-am uitat parola

Nu este stocată nicăieri: nimeni nu o poate recupera. Dacă ai o cheie de acces, autentifică-te cu ea. Altfel, un administrator îți poate seta una nouă, după ce se asigură că ești tu; mesajele tale îți vor cere apoi [cheia de recuperare](encryption).

## Mi-am pierdut telefonul (codul de verificare)

Pe ecranul codului, **Folosește un cod de recuperare** sau o altă metodă, dacă ai configurat una. Fără niciuna dintre acestea, contactează un administrator.

## Codul din aplicație este refuzat

Ora telefonului trebuie să fie exactă: activează ora automată. Un cod funcționează o singură dată: așteaptă-l pe următorul.

## Nu primesc codul prin e-mail sau SMS

Așteaptă un minut, uită-te în dosarul de spam al celeilalte adrese, apoi **Trimite un alt cod**. Peste opt coduri pe oră, trimiterea este blocată.

## Un mesaj așteptat nu sosește

Uită-te în Junk, în Coșul de gunoi, în filtre și în expeditorii blocați. Caută `from:sender` în toate dosarele. Verifică dacă nu ai căsuța plină. Întreabă-l pe expeditor dacă a primit un mesaj de eroare.

## Mesajul meu revine cu o eroare

Textul mesajului returnat dă motivul. „User unknown”: adresa nu există. „Mailbox full”: căsuța destinatarului este plină. „Message too large”: atașamente prea mari. „Blocked” sau „spam”: serverul destinatarului refuză mesajul; scrie-i unui administrator.

## Mesajele mele ajung în spamul altora

Evită subiectele scrise cu majuscule și mesajele care conțin doar o imagine sau un link. Dacă toată lumea este afectată, administratorul trebuie să verifice [înregistrările DNS](dns).

## Trimiterea este blocată: prea multe mesaje

Fiecare [plan](plans) are limita lui pe oră. Așteaptă puțin.

## Un atașament este refuzat

25 MB pe mesaj. Pentru mai mult, pune fișierul pe un serviciu de partajare și trimite linkul.

## Căsuța mea este plină

Golește Coșul de gunoi și Junk, apoi **Curățare › Mai mari de 5 MB**.

## Am șters un mesaj din greșeală

**Anulează** imediat după, sau Coș de gunoi › Restaurează. Un mesaj șters din Coșul de gunoi este pierdut.

## Imaginile nu se afișează

Așa este conceput: **Afișează imaginile** în mesaj. Setări › Citire, ca să le afișezi mereu.

## Notificările nu funcționează

Permite-le pentru acest site în browser, activează-le în Setări › Citire și ține o filă deschisă.

## Programul meu de e-mail refuză parola

Creează o [parolă pentru aplicații](apps). Verifică IMAP `{host}` portul 993 TLS, SMTP portul 587 STARTTLS și că numele de utilizator este adresa completă.

## O căsuță poștală conectată nu se mai deschide

Parola ei s-a schimbat sau furnizorul cere acum o parolă pentru aplicații. Setări › Căsuțe poștale › Editează.

## „Serverul nu există” la conectarea unei căsuțe poștale

Verifică la furnizorul tău cum se scrie serverul IMAP. Un server dintr-o rețea privată nu poate fi conectat.

## Un transfer nu mai avansează

Vezi [Primește o altă căsuță poștală](transfer). Unii furnizori limitează volumul pe zi: transferul se reia singur.

## Văd o autentificare pe care nu o recunosc

Setări › Securitate: **Deconectează-te peste tot în rest**, schimbă-ți parola, revocă parolele pentru aplicații și token-urile necunoscute, activează verificarea în doi pași.

## Am primit un mesaj care pare să vină de la mine

Oricine îți poate scrie adresa într-un mesaj. Dacă apare banda roșie, este un fals. Verifică totuși browserele autentificate.

## Un mesaj mă amenință sau îmi cere bani

Nu răspunde, nu plăti, nu deschide nimic. **Raportează ca junk**. În Franța: signal-spam.fr, cybermalveillance.gouv.fr și 33700 pentru SMS-uri.

## API-ul răspunde 401

Token-ul lipsește, este greșit, expirat sau revocat. Vezi [erorile API](errors).

## API-ul răspunde 429

Așteaptă numărul de secunde din `Retry-After`.

## Asistentul meu AI nu se conectează

Pentru un asistent online, adresa trebuie să fie accesibilă de pe internet. Verifică dacă se termină cu `/mcp` și dacă API-ul este activat. Vezi [Asistenți AI](mcp).

## Site-ul este lent sau se afișează greșit

Reîncarcă cu `Ctrl+Shift+R`. Dezactivează extensiile care modifică paginile. Site-ul are nevoie de un browser recent.

## Vreau să-mi șterg contul

Vezi [Datele tale](data).
