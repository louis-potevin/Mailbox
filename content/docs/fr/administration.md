---
title: Administrer
description: Comptes, accès, offres, antispam, blocages, journal d’audit.
---
# Administrer

L’administration est dans le menu de l’avatar, pour les adresses de `MAILBOX_ADMINS`.

## Comptes

Créer, désactiver, changer le mot de passe ou l’espace, supprimer. **Désactiver** bloque la connexion mais pas la réception. Un compte dont le propriétaire a demandé la suppression porte une étiquette, et peut être gardé.

## Aider quelqu’un qui a perdu ses codes

Comptes › ⋯ › **Désactiver la double authentification**. Assurez-vous que c’est bien lui : c’est la ruse préférée des voleurs de comptes. Il est prévenu par mail.

## Accès

Inscription (fermée, sur invitation, libre), double authentification obligatoire, pages publiques, limites de l’API.

## Offres

Sans offres, chaque compte peut tout faire. Avec, vous fixez espace, boîtes connectées et transferts. Une offre peut être donnée à une adresse, jusqu’à une date.

## Serveur

Taille des messages, limites d’envoi, antispam, relais SMTP.

## Blocage

Refuser une adresse ou un domaine pour tous, dès la connexion.

## Journal d’audit

Chaque action d’administration : qui, quoi, quand, d’où. Conservé un an.

## Réputation d’envoi

Un compte volé qui envoie du spam fait bloquer tout le serveur. Gardez les limites d’envoi basses, surveillez la file, et traitez les plaintes reçues à `abuse@{domain}`.

## Chiffrement et mots de passe

Les messages sont chiffrés pour leur propriétaire : réinitialiser un mot de passe ne les ouvre pas. La personne a besoin de sa clé de récupération, de son ancien mot de passe ou d’une clé d’accès. Prévenez-la avant. La recherche dans les messages d’un autre, ou leur copie lisible, n’est pas possible.

À chaque livraison, Dovecot écrit une erreur « Private key not available … header Subject » : elle est sans effet, le message est bien enregistré. Il essaie de noter l’objet dans son journal et n’a pas la clé.

## Notes de version

Administration › Notes de version : écrivez des notes courtes, avec un titre, une description et une date. Une date à venir les montre ce jour-là.

## Outils expérimentaux et API

Administration › Accès fixe, pour chaque outil expérimental, s’il est désactivé pour tous, disponible, ou actif par défaut. Les limites de l’API par minute y sont aussi ; celles par heure, jour et mois sont dans chaque offre.
