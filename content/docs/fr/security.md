---
title: Sécurité
description: Double authentification, mots de passe d’application, navigateurs connectés et vos données.
---
# Sécurité

Tout est dans Réglages › Sécurité.

## Clés d’accès

Une clé d’accès (*passkey*) vous connecte avec votre doigt, votre visage ou le code de votre appareil, sans mot de passe. Elle ne marche que sur ce site : un faux site ne peut rien en tirer. Aucun code n’est demandé ensuite, car l’appareil a déjà vérifié que c’est vous.

Créez-la dans Réglages › Sécurité › Clés d’accès. Elle déverrouille aussi vos [messages chiffrés](encryption), ce qui demande un navigateur et un appareil récents (extension WebAuthn « PRF »). Si l’appareil ne sait pas le faire, la création est refusée et rien ne change.

Gardez votre mot de passe et votre clé de récupération : ils servent si vous perdez l’appareil.

## Double authentification

Après votre mot de passe, un code prouve que c’est vous. Trois méthodes, combinables :

| Méthode | Solidité |
| --- | --- |
| Application d’authentification | La meilleure : marche hors ligne, rien à intercepter |
| Code par mail, vers une autre adresse | Aussi sûre que cette autre boîte |
| Code par SMS (si le service le propose) | Mieux que rien : les SMS peuvent être détournés |

Gardez les dix **codes de secours** en lieu sûr : chacun ouvre votre compte une fois si vous perdez votre téléphone. Un navigateur de confiance peut se passer du code pendant 30 jours.

## Logiciels de mail

Un logiciel de mail ne sait pas demander de code. Tant que vous n’avez pas cliqué sur **Protéger les applications mail**, il peut encore se connecter avec votre seul mot de passe. Ensuite, chaque logiciel a besoin d’un [mot de passe d’application](apps), et le vôtre ne marche plus que sur ce site.

## Navigateurs connectés

La liste montre chaque navigateur, son adresse et sa dernière utilisation. Chacun peut être déconnecté. Un message vous prévient des connexions depuis un nouvel appareil et de chaque changement de sécurité.

## Vos données

Réglages › Vos données exporte tous vos messages et contacts, et supprime votre compte. Un compte supprimé est effacé au bout de {days} jours ; se connecter avant permet de le garder. Personne ne peut réenregistrer l’adresse.

Seule une empreinte de votre mot de passe est gardée, par le serveur de mail qui le vérifie. Une session ouverte le garde chiffré avec une clé que seul votre navigateur possède.
