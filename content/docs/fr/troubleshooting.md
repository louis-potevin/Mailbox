---
title: Résoudre un problème
description: Connexion impossible, message non reçu, envoi refusé, code perdu, boîte pleine, et autres.
---
# Résoudre un problème

Cherchez votre problème avec le champ en haut de page, ou parcourez cette liste.

## Je ne peux pas me connecter

Vérifiez l’adresse complète (`vous@{domain}`), puis le mot de passe avec l’icône œil. Après cinq essais, attendez 15 minutes. Si vous avez activé **Protéger les applications mail**, votre mot de passe ne marche que sur ce site, pas dans un logiciel.

## J’ai oublié mon mot de passe

Il n’est stocké nulle part : personne ne peut le retrouver. Si vous avez une clé d’accès, connectez-vous avec elle. Sinon, un administrateur peut en définir un nouveau, après s’être assuré que c’est vous ; vos messages demanderont alors votre [clé de récupération](encryption).

## J’ai perdu mon téléphone (code de vérification)

Sur l’écran du code, **Utiliser un code de récupération**, ou une autre méthode si vous en avez configuré. Sans rien de cela, contactez un administrateur.

## Le code de l’application est refusé

L’heure de votre téléphone doit être exacte : activez l’heure automatique. Un code ne sert qu’une fois : attendez le suivant.

## Je ne reçois pas le code par mail ou SMS

Attendez une minute, regardez les indésirables de l’autre adresse, puis **Envoyer un autre code**. Au-delà de huit codes par heure, l’envoi est bloqué.

## Un message attendu n’arrive pas

Regardez Indésirables, Corbeille, et vos filtres et expéditeurs bloqués. Cherchez `from:expediteur` dans tous les dossiers. Vérifiez que votre boîte n’est pas pleine. Demandez à l’expéditeur s’il a reçu un message d’erreur.

## Mon message revient avec une erreur

Le texte du retour donne la raison. « User unknown » : l’adresse n’existe pas. « Mailbox full » : la boîte du destinataire est pleine. « Message too large » : pièces jointes trop lourdes. « Blocked » ou « spam » : le serveur du destinataire refuse ; écrivez à un administrateur.

## Mes messages arrivent dans les indésirables des autres

Évitez les objets en capitales et les messages avec seulement une image ou un lien. Si tout le monde est touché, l’administrateur doit vérifier les [enregistrements DNS](dns).

## L’envoi est bloqué : trop de messages

Chaque [offre](plans) a sa limite par heure. Attendez un peu.

## Une pièce jointe est refusée

25 Mo par message. Pour plus, déposez le fichier sur un service de partage et envoyez le lien.

## Ma boîte est pleine

Videz la corbeille et les indésirables, puis **Nettoyage › Plus gros que 5 Mo**.

## J’ai supprimé un message par erreur

**Annuler** juste après, ou Corbeille › Restaurer. Un message supprimé de la corbeille est perdu.

## Les images ne s’affichent pas

C’est voulu : **Afficher les images** dans le message. Réglages › Lecture pour toujours les afficher.

## Les notifications ne marchent pas

Autorisez-les pour ce site dans le navigateur, activez-les dans Réglages › Lecture, et gardez un onglet ouvert.

## Mon logiciel de mail refuse le mot de passe

Créez un [mot de passe d’application](apps). Vérifiez IMAP `{host}` port 993 TLS, SMTP port 587 STARTTLS, et que l’utilisateur est l’adresse complète.

## Une boîte connectée ne s’ouvre plus

Son mot de passe a changé, ou son fournisseur exige maintenant un mot de passe d’application. Réglages › Boîtes mail › Modifier.

## « Le serveur n’existe pas » en connectant une boîte

Vérifiez l’orthographe du serveur IMAP chez votre fournisseur. Un serveur sur un réseau privé ne peut pas être connecté.

## Un transfert n’avance plus

Voir [Transférer une autre boîte](transfer). Certains fournisseurs limitent le volume par jour : il reprend tout seul.

## Je vois une connexion que je ne reconnais pas

Réglages › Sécurité : **Déconnecter partout ailleurs**, changez votre mot de passe, révoquez les mots de passe d’application et les jetons inconnus, activez la double authentification.

## J’ai reçu un message qui semble venir de moi

N’importe qui peut écrire votre adresse dans un message. Si le bandeau rouge est là, c’est un faux. Vérifiez quand même vos navigateurs connectés.

## Un message me menace ou réclame de l’argent

Ne répondez pas, ne payez pas, n’ouvrez rien. **Signaler comme indésirable**. En France : signal-spam.fr, cybermalveillance.gouv.fr et 33700 pour les SMS.

## L’API répond 401

Le jeton manque, est faux, expiré ou révoqué. Voir les [erreurs de l’API](errors).

## L’API répond 429

Attendez le nombre de secondes de `Retry-After`.

## Mon assistant IA ne se connecte pas

L’adresse doit être joignable depuis internet pour un assistant en ligne. Vérifiez qu’elle finit par `/mcp`, et que l’API est activée. Voir [Assistants IA](mcp).

## Le site est lent ou mal affiché

Rechargez avec `Ctrl+Maj+R`. Désactivez les extensions qui modifient les pages. Le site demande un navigateur récent.

## Je veux supprimer mon compte

Voir [Vos données](data).
