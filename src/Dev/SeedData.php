<?php

declare(strict_types=1);

namespace App\Dev;

/**
 * Test data for the development environment: accounts and the messages of
 * their mailboxes. Every address is on the development domain (mail.test) or
 * on reserved example domains, so nothing can ever reach a real person.
 */
final class SeedData
{
    /**
     * Accounts created by `bin/dev seed`, with their passwords (development only).
     *
     * @return array<string, array{name: string, password: string, admin: bool}>
     */
    public static function accounts(): array
    {
        return [
            'alice@mail.test' => ['name' => 'Alice Martin', 'password' => 'alice-password-1', 'admin' => false],
            'bob@mail.test' => ['name' => 'Bob Lefèvre', 'password' => 'bob-password-12', 'admin' => false],
            'camille@mail.test' => ['name' => 'Camille Durand', 'password' => 'camille-password', 'admin' => false],
            'admin@mail.test' => ['name' => 'Admin Mailbox', 'password' => 'admin-password-1', 'admin' => true],
        ];
    }

    /** Labels of every account, with their hue. */
    public const array LABELS = ['Famille' => 5, 'Travail' => 8, 'À payer' => 1];

    /** Folders created in every mailbox, besides the special ones. */
    public const array FOLDERS = ['Projets', 'Projets/Mailbox', 'Factures', 'Voyages'];

    /**
     * Messages from outside senders, given to every account (the recipient
     * is filled in). Age in hours before now.
     *
     * @return list<array<string, mixed>>
     */
    public static function external(): array
    {
        return [
            ['from' => ['notifications@github.example', 'GitHub'], 'subject' => '[mailbox] Pull request #12 merged', 'age' => 1.2, 'folder' => 'INBOX',
                'text' => "louis-potevin merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it on GitHub: https://github.example/louis-potevin/mailbox/pull/12"],
            ['from' => ['newsletter@lecourrier.example', 'Le Courrier du matin'], 'subject' => 'Votre revue de presse du lundi', 'age' => 3, 'folder' => 'INBOX', 'html' => 'newsletter',
                'text' => "Bonjour,\n\nAu sommaire aujourd'hui : l'hiver arrive plus tôt que prévu, un nouveau musée ouvre à Bordeaux, et nos conseils pour bien préparer les fêtes.\n\nBonne lecture !"],
            ['from' => ['no-reply@sncf-connect.example', 'SNCF Connect'], 'subject' => 'Votre e-billet Paris → Angoulême', 'age' => 20, 'folder' => 'Voyages', 'seen' => true, 'attach' => ['e-billet.pdf'],
                'text' => "Bonjour,\n\nVoici votre e-billet pour le trajet Paris Montparnasse → Angoulême.\nDépart vendredi 6 décembre à 17h52, voiture 12, place 64.\n\nPrésentez ce billet à bord, sur votre téléphone ou imprimé.\n\nBon voyage !"],
            ['from' => ['factures@free-mobile.example', 'Free Mobile'], 'subject' => 'Votre facture de novembre', 'label' => 'À payer', 'age' => 52, 'folder' => 'Factures', 'seen' => true, 'attach' => ['facture-novembre.pdf'],
                'text' => "Bonjour,\n\nVotre facture de novembre d'un montant de 9,99 € est disponible.\nElle sera prélevée le 5 décembre sur votre compte.\n\nL'équipe Free Mobile"],
            ['from' => ['security@pass.example', 'Proton Pass'], 'subject' => 'Nouvelle connexion sur Linux', 'age' => 30, 'folder' => 'INBOX', 'seen' => true,
                'text' => "Nous avons remarqué une nouvelle connexion à votre compte depuis Firefox sur Linux, en France.\n\nSi c'est bien vous, vous pouvez ignorer ce message. Sinon, changez votre mot de passe immédiatement."],
            ['from' => ['digest@notion.example', 'Notion'], 'subject' => 'Weekly digest: 3 pages updated', 'label' => 'Travail', 'age' => 70, 'folder' => 'INBOX', 'seen' => true,
                'text' => "Here is what happened in your workspace this week:\n\n- Product plan was edited by Hugo\n- Roadmap Q1 has 4 new comments\n- Meeting notes (Monday) was created"],
            ['from' => ['commandes@librairie.example', 'La Librairie du Centre'], 'subject' => 'Votre commande n°48213 est prête', 'age' => 96, 'folder' => 'INBOX', 'seen' => true, 'flagged' => true,
                'text' => "Bonjour,\n\nVotre commande est arrivée en magasin :\n- « L'Art de la simplicité », Dominique Loreau\n- « Clean Code », Robert C. Martin\n\nVous pouvez venir la retirer du mardi au samedi, de 10h à 19h."],
            ['from' => ['hello@meteo.example', 'Météo Angoulême'], 'subject' => 'Alerte vigilance jaune : vent fort', 'age' => 120, 'folder' => 'INBOX', 'seen' => true,
                'text' => "Vigilance jaune vent fort en Charente à partir de ce soir 20h.\nRafales attendues jusqu'à 80 km/h. Soyez prudents sur la route."],
            ['from' => ['banque@credit.example', 'Ma Banque'], 'subject' => 'Votre relevé de compte est disponible', 'age' => 200, 'folder' => 'Factures', 'seen' => true, 'attach' => ['releve-novembre.pdf'],
                'text' => "Bonjour,\n\nVotre relevé de compte du mois de novembre est disponible dans votre espace client et en pièce jointe."],
            ['from' => ['newsletter@design.example', 'Design Weekly'], 'subject' => 'Dark mode done right: 7 lessons', 'age' => 150, 'folder' => 'INBOX', 'seen' => true, 'html' => 'design',
                'text' => 'This week: how to design a dark mode that is not just inverted colours, why contrast ratios matter, and a free icon set.'],
            ['from' => ['photos@cloud.example', 'Mes Photos'], 'subject' => 'Vos souvenirs d\'il y a un an', 'label' => 'Famille', 'age' => 260, 'folder' => 'INBOX', 'seen' => true, 'attach' => ['souvenir.png'],
                'text' => 'Il y a un an, vous étiez à la montagne. Revivez ce moment avec vos photos du 30 novembre dernier.'],
            ['from' => ['airfrance@voyage.example', 'Compagnie Aérienne'], 'subject' => 'Confirmation de réservation – Lisbonne', 'age' => 400, 'folder' => 'Voyages', 'seen' => true, 'flagged' => true, 'attach' => ['reservation-lisbonne.pdf'],
                'text' => "Votre vol pour Lisbonne est confirmé.\nAller : 14 février, 7h35. Retour : 18 février, 19h10.\nRéférence de réservation : QX7P2L."],
            ['from' => ['promo@super-offres.example', 'Super Offres'], 'subject' => 'VOUS AVEZ GAGNÉ un iPhone !!! Cliquez vite', 'age' => 5, 'folder' => 'Junk',
                'text' => 'Félicitations ! Vous avez été sélectionné. Cliquez sur ce lien dans les 24h pour réclamer votre cadeau : http://super-offres.example/gagnant'],
            ['from' => ['support@paypa1-securite.example', 'Service Sécurité'], 'subject' => 'Votre compte va être suspendu', 'age' => 28, 'folder' => 'Junk',
                'text' => 'Nous avons détecté une activité inhabituelle. Confirmez vos informations sous 48h pour éviter la suspension de votre compte.'],
            ['from' => ['info@vieux-forum.example', 'Vieux Forum'], 'subject' => 'Vous nous manquez !', 'age' => 600, 'folder' => 'Trash', 'seen' => true,
                'text' => "Cela fait longtemps que vous n'êtes pas venu sur le forum. Voici les sujets les plus populaires de la semaine."],
        ];
    }

    /**
     * Conversations between the test accounts: each message is delivered to
     * the recipients' inbox and kept in the sender's Sent folder.
     *
     * @return list<array<string, mixed>>
     */
    public static function conversations(): array
    {
        return [
            ['thread' => 'q4', 'from' => 'alice@mail.test', 'to' => ['bob@mail.test'], 'cc' => ['camille@mail.test'], 'age' => 49,
                'subject' => 'Rapport trimestriel – version finale', 'attach' => ['rapport-T4.pdf', 'chiffres.xlsx'],
                'text' => "Salut Bob,\n\nVoici la version finale du rapport trimestriel, avec les chiffres dont on a parlé lundi. Les principaux changements sont dans la partie chiffre d'affaires et dans les prévisions pour l'an prochain.\n\nTu peux jeter un dernier œil avant vendredi ? Si c'est bon pour toi, je l'envoie au conseil.\n\nMerci !\nAlice"],
            ['thread' => 'q4', 'from' => 'bob@mail.test', 'to' => ['alice@mail.test'], 'cc' => ['camille@mail.test'], 'age' => 46, 'subject' => 'Re: Rapport trimestriel – version finale',
                'text' => "Merci Alice, c'est très clair.\n\nJuste une remarque : en page 4, le total du troisième trimestre ne correspond pas au tableau de l'annexe. Tu peux vérifier ?\n\nBob"],
            ['thread' => 'q4', 'from' => 'alice@mail.test', 'to' => ['bob@mail.test'], 'cc' => ['camille@mail.test'], 'age' => 2, 'subject' => 'Re: Rapport trimestriel – version finale', 'unreadFor' => ['bob@mail.test'],
                'text' => "Bien vu, c'était une erreur d'arrondi dans l'annexe. C'est corrigé, je l'envoie au conseil ce soir.\n\nAlice"],
            ['thread' => 'diner', 'from' => 'camille@mail.test', 'to' => ['bob@mail.test', 'alice@mail.test'], 'age' => 6, 'subject' => 'Dîner samedi ?', 'unreadFor' => ['bob@mail.test', 'alice@mail.test'],
                'text' => "Coucou !\n\nOn pensait aller dans le petit italien près de la gare samedi soir, vers 20h. Vous êtes libres ?\n\nCamille"],
            ['thread' => 'review', 'from' => 'bob@mail.test', 'to' => ['camille@mail.test'], 'age' => 26, 'subject' => 'Notes de la revue de design', 'unreadFor' => ['camille@mail.test'],
                'text' => "Salut Camille,\n\nGlobalement la disposition en trois volets fonctionne bien. Quelques remarques :\n- la densité compacte est un peu serrée sur mobile ;\n- les libellés gagneraient à être colorés dans la liste ;\n- le bouton « Nouveau message » doit rester visible au défilement.\n\nOn en parle demain ?\nBob"],
            ['thread' => 'photos', 'from' => 'camille@mail.test', 'to' => ['alice@mail.test'], 'age' => 75, 'subject' => 'Photos de la rando', 'attach' => ['sommet.png'],
                'text' => 'Voici les photos de la randonnée, celle du sommet est ma préférée !'],
            ['thread' => 'admin', 'from' => 'admin@mail.test', 'to' => ['alice@mail.test', 'bob@mail.test', 'camille@mail.test'], 'age' => 170, 'subject' => 'Bienvenue sur Mailbox',
                'text' => "Bonjour à tous,\n\nVotre nouvelle messagerie est prête. Vous pouvez choisir votre thème dans Réglages › Apparence, et le serveur garde vos messages en toute confidentialité.\n\nEn cas de problème, répondez simplement à ce message.\n\nL'administrateur"],
        ];
    }

    /**
     * Drafts kept in each account's Drafts folder.
     *
     * @return list<array{to: string, subject: string, text: string}>
     */
    public static function drafts(): array
    {
        return [
            ['to' => 'proprietaire@immo.example', 'subject' => 'Préavis de départ', 'text' => "Madame, Monsieur,\n\nJe vous informe par la présente de mon intention de quitter le logement…"],
            ['to' => 'camille@mail.test', 'subject' => 'Idées cadeaux', 'text' => "Pour l'anniversaire de Léa, on pourrait…"],
        ];
    }
}
