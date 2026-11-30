---
title: Politique de confidentialité
description: Quelles données, pourquoi, combien de temps, et vos droits.
---
# Politique de confidentialité

Version du 30 novembre 2026.

## En bref

Nous conservons ce qu’il faut pour que votre courrier marche. Ni publicité, ni profilage, ni mesure d’audience, ni vente de données. Vos messages ne servent à entraîner aucune intelligence artificielle.

## Responsable

{operator}, {address}. Contact pour vos données : {support}.

## Les données et leurs raisons

| Donnée | Raison | Base | Durée |
| --- | --- | --- | --- |
| Messages, dossiers, brouillons | Fournir la boîte | Contrat | Jusqu’à leur suppression, ou celle du compte |
| Adresse, mot de passe (empreinte Argon2id) | Ouvrir la boîte | Contrat | Durée du compte |
| Contacts, libellés, filtres, réglages | Fournir le service | Contrat | Jusqu’à leur suppression, ou celle du compte |
| Double authentification : clé, autre adresse, téléphone | Protéger le compte | Contrat | Jusqu’à leur retrait |
| Navigateurs connectés : adresse IP, type | Sécurité, vous montrer vos connexions | Intérêt légitime | 90 jours |
| Clés d’accès : clé publique, nom, dernière utilisation | Vous connecter sans mot de passe | Contrat | Jusqu’à leur retrait |
| Messages programmés, scellés | Les envoyer à l’heure choisie | Contrat | Jusqu’à leur départ |
| Boîtes connectées : serveurs, mot de passe chiffré | Les ouvrir pour vous | Contrat | Jusqu’à leur retrait |
| Transferts : mots de passe chiffrés | Copier en votre absence | Contrat | Jusqu’à la fin du transfert |
| Jetons d’API : empreinte, dernière utilisation, adresse IP | Accès de vos programmes | Contrat | Jusqu’à leur révocation |
| Abonnement : offre, dates, identifiants Stripe | Facturer | Contrat, obligation comptable | Durée du contrat ; factures 10 ans |
| Journal d’administration | Sécurité, preuve | Intérêt légitime | 1 an |
| Journaux techniques du serveur de mail (expéditeur, destinataire, heure, adresse IP) | Acheminer, sécurité, obligations légales | Obligation légale, intérêt légitime | 1 an au plus |
| Empreinte des adresses supprimées | Empêcher leur réattribution | Intérêt légitime | Sans limite |

## Ce que nous ne pouvons pas lire

Vos messages enregistrés : ils sont chiffrés à leur arrivée avec une clé que seuls votre mot de passe, vos clés d’accès, vos mots de passe d’application et jetons, et votre clé de récupération ouvrent. Votre mot de passe. Les mots de passe de vos boîtes connectées en votre absence, sauf celles reçues en continu : le serveur en garde un, scellé, tant que la réception dure. Les jetons de vos programmes.

Ce n’est pas un chiffrement de bout en bout : le serveur voit un message en clair le temps de le recevoir, de le filtrer contre le spam, de le compresser, puis de l’envoyer. Contacts, libellés, filtres et réglages ne sont pas chiffrés de cette façon. Un message programmé est scellé avec une clé du serveur jusqu’à son départ. En cas de demande d’une autorité, nous ne pouvons donc remettre le contenu des messages enregistrés que sous sa forme chiffrée.

## Destinataires

- {host} : hébergement.
- Stripe Payments Europe, Ltd. (Irlande) : paiements, si vous vous abonnez.
- Le fournisseur de SMS, si vous choisissez cette méthode : votre numéro et le code.
- Mozilla (autoconfig.thunderbird.net) : seulement le nom de domaine, quand vous connectez une boîte d’un fournisseur inconnu.
- Les serveurs de mail de vos correspondants, forcément.
- Les applications et assistants que vous connectez, pour ce que vous autorisez.
- Les autorités, sur demande légale valide.

Stripe peut traiter des données hors de l’Union européenne, avec les garanties de la Commission européenne.

## Vos droits

Accès, rectification, effacement, limitation, opposition, portabilité. La plupart s’exercent seuls : Réglages › Vos données exporte et supprime tout. Sinon, écrivez à {support} : réponse sous un mois. Vous pouvez donner des directives pour après votre décès, et saisir la CNIL (cnil.fr).

## Sécurité

Transport chiffré, mots de passe en empreinte, jetons inutilisables depuis la base seule, politique stricte contre les scripts. En cas de violation présentant un risque, nous prévenons la CNIL sous 72 heures et vous si le risque est élevé.

## Mineurs

Le service est ouvert dès 15 ans, ou avec l’accord d’un parent.

## Changements

Un changement important est annoncé par mail un mois avant.
