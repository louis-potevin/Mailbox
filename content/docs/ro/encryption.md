---
title: Criptare
description: Cine îți poate citi mesajele, cum le recuperezi și care sunt limitele.
---
# Criptare

## Cum funcționează

Fiecare cont are o pereche de chei. Când sosește un mesaj, este criptat cu cheia publică; doar cheia privată îl deschide, iar aceasta este blocată de parola ta. [Cheile tale de acces](security), parolele pentru aplicații și token-urile au fiecare propriul lacăt.

Administratorii nu au niciuna dintre aceste chei. Nu îți pot nici citi, nici recupera mesajele, chiar dacă li se cere. Indexurile serverului nu păstrează niciun subiect, expeditor sau text: căutarea are loc cât timp ești autentificat.

## Cheia de recuperare

Creeaz-o în Setări › Securitate și noteaz-o undeva departe de calculator. Dacă parola îți este resetată, doar această cheie, fosta parolă sau o cheie de acces îți deschid mesajele. Crearea unei chei noi o anulează pe cea veche.

## Parolă uitată

Un administrator îți poate da o parolă nouă, dar mesajele tale rămân blocate. La autentificare ai trei variante:

1. cheia de recuperare;
2. fosta parolă;
3. o iei de la capăt cu chei noi: primești și trimiți ca înainte, dar mesajele vechi nu mai pot fi citite de nimeni.

## Ce nu este acoperit

- Serverul vede un mesaj necriptat în timp ce îl primește, filtrează spamul și îl trimite. Aceasta nu este criptare de la un capăt la altul.
- Expeditorul, destinatarul și ora trec prin jurnalele tehnice.
- Contactele, etichetele, filtrele și setările nu sunt criptate în acest fel.
- Un mesaj programat este sigilat de server, care trebuie să-l trimită fără tine.
- O căsuță poștală primită continuu lasă o parolă sigilată pe server, până când oprești transferul.
- Cineva care ar modifica software-ul serverului ar putea obține parolele de la autentificările viitoare.
