---
title: Chiffrement
description: Qui peut lire vos messages, comment les récupérer, et les limites.
---
# Chiffrement

## Comment ça marche

Chaque compte a une paire de clés. À son arrivée, un message est chiffré avec la clé publique ; seule la clé privée l’ouvre, et elle est verrouillée par votre mot de passe. Vos [clés d’accès](security), mots de passe d’application et jetons ont chacun leur propre verrou.

Les administrateurs n’ont aucune de ces clés. Ils ne peuvent ni lire ni retrouver vos messages, même si on le leur demande. Les index du serveur ne gardent ni objet, ni expéditeur, ni texte : la recherche se fait quand vous êtes connecté.

## Clé de récupération

Créez-la dans Réglages › Sécurité, et notez-la loin de votre ordinateur. Si votre mot de passe est réinitialisé, elle seule, votre ancien mot de passe ou une clé d’accès ouvre vos messages. En créer une nouvelle annule l’ancienne.

## Mot de passe oublié

Un administrateur peut vous donner un nouveau mot de passe, mais vos messages restent verrouillés. À la connexion, trois choix :

1. la clé de récupération ;
2. l’ancien mot de passe ;
3. repartir avec de nouvelles clés : vous recevez et envoyez comme avant, mais les anciens messages ne sont plus lisibles, par personne.

## Ce qui n’est pas couvert

- Le serveur voit un message en clair le temps de le recevoir, de le filtrer contre le spam et de l’envoyer. Ce n’est pas un chiffrement de bout en bout.
- Expéditeur, destinataire et heure passent dans les journaux techniques.
- Contacts, libellés, filtres et réglages ne sont pas chiffrés de cette façon.
- Un message programmé est scellé par le serveur, qui doit pouvoir l’envoyer sans vous.
- Une boîte reçue en continu laisse au serveur un mot de passe scellé, jusqu’à ce que vous l’arrêtiez.
- Quelqu’un qui modifierait le logiciel du serveur pourrait prendre les mots de passe des connexions à venir.
