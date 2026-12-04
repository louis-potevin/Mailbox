<?php

declare(strict_types=1);

/* Contenu de démonstration en français. Mêmes clés que SeedData. */

return [
    'folders' => [
        'projects' => 'Projets',
        'projects_sub' => 'Projets/Mailbox',
        'invoices' => 'Factures',
        'trips' => 'Voyages',
    ],

    'labels' => [
        'family' => 'Famille',
        'work' => 'Travail',
        'topay' => 'À payer',
    ],

    'external' => [
        'forge' => [
            'from' => 'La Forge',
            'subject' => '[mailbox] Pull request #12 merged',
            'text' => "camille merged 4 commits into main from claude/webmail.\n\n- feat: read messages safely\n- feat: add design tokens, themes and user settings\n- feat: redesign the interface around three panes\n- feat: add appearance settings\n\nView it: https://forge.example/mailbox/pull/12",
        ],
        'courrier' => [
            'from' => 'Le Courrier du matin',
            'subject' => 'Votre revue de presse du lundi',
            'text' => "Bonjour,\n\nAu sommaire aujourd'hui : l'hiver arrive plus tôt que prévu, un nouveau musée ouvre à Bordeaux, et nos conseils pour bien préparer les fêtes.\n\nBonne lecture !",
        ],
        'rail' => [
            'from' => 'Rail Express',
            'subject' => 'Votre e-billet Paris → Angoulême',
            'text' => "Bonjour,\n\nVoici votre e-billet pour le trajet Paris Montparnasse → Angoulême.\nDépart vendredi 6 décembre à 17h52, voiture 12, place 64.\n\nPrésentez ce billet à bord, sur votre téléphone ou imprimé.\n\nBon voyage !",
            'attach' => ['e-billet.pdf'],
        ],
        'mobile' => [
            'from' => 'Mobile Clair',
            'subject' => 'Votre facture de novembre',
            'text' => "Bonjour,\n\nVotre facture de novembre d'un montant de 9,99 € est disponible.\nElle sera prélevée le 5 décembre sur votre compte.\n\nL'équipe Mobile Clair",
            'attach' => ['facture-novembre.pdf'],
        ],
        'pass' => [
            'from' => 'Coffre',
            'subject' => 'Nouvelle connexion sur Linux',
            'text' => "Nous avons remarqué une nouvelle connexion à votre compte depuis Firefox sur Linux, en France.\n\nSi c'est bien vous, vous pouvez ignorer ce message. Sinon, changez votre mot de passe immédiatement.",
        ],
        'carnet' => [
            'from' => 'Carnet',
            'subject' => 'Résumé de la semaine : 3 pages modifiées',
            'text' => "Voici ce qui s'est passé dans votre espace cette semaine :\n\n- Le plan produit a été modifié par Hugo\n- La feuille de route T1 a 4 nouveaux commentaires\n- Les notes de réunion (lundi) ont été créées",
        ],
        'librairie' => [
            'from' => 'La Librairie du Centre',
            'subject' => 'Votre commande n°48213 est prête',
            'text' => "Bonjour,\n\nVotre commande est arrivée en magasin :\n- « L'Art de la simplicité », Dominique Loreau\n- « Clean Code », Robert C. Martin\n\nVous pouvez venir la retirer du mardi au samedi, de 10h à 19h.",
        ],
        'meteo' => [
            'from' => 'Météo Angoulême',
            'subject' => 'Alerte vigilance jaune : vent fort',
            'text' => "Vigilance jaune vent fort en Charente à partir de ce soir 20h.\nRafales attendues jusqu'à 80 km/h. Soyez prudents sur la route.",
        ],
        'banque' => [
            'from' => 'Ma Banque',
            'subject' => 'Votre relevé de compte est disponible',
            'text' => "Bonjour,\n\nVotre relevé de compte du mois de novembre est disponible dans votre espace client et en pièce jointe.",
            'attach' => ['releve-novembre.pdf'],
        ],
        'design' => [
            'from' => 'Design Weekly',
            'subject' => 'Le mode sombre, bien fait : 7 leçons',
            'text' => "Cette semaine : comment concevoir un mode sombre qui n'est pas qu'une inversion de couleurs, pourquoi les rapports de contraste comptent, et un jeu d'icônes gratuit.",
        ],
        'photos' => [
            'from' => 'Mes Photos',
            'subject' => "Vos souvenirs d'il y a un an",
            'text' => 'Il y a un an, vous étiez à la montagne. Revivez ce moment avec vos photos du 30 novembre dernier.',
            'attach' => ['souvenir.png'],
        ],
        'airline' => [
            'from' => 'Compagnie Aérienne',
            'subject' => 'Confirmation de réservation – Lisbonne',
            'text' => "Votre vol pour Lisbonne est confirmé.\nAller : 14 février, 7h35. Retour : 18 février, 19h10.\nRéférence de réservation : QX7P2L.",
            'attach' => ['reservation-lisbonne.pdf'],
        ],
        'superoffers' => [
            'from' => 'Super Offres',
            'subject' => 'VOUS AVEZ GAGNÉ un téléphone !!! Cliquez vite',
            'text' => 'Félicitations ! Vous avez été sélectionné. Cliquez sur ce lien dans les 24h pour réclamer votre cadeau : http://super-offres.example/gagnant',
        ],
        'banksecurity' => [
            'from' => 'Service Sécurité',
            'subject' => 'Votre compte va être suspendu',
            'text' => 'Nous avons détecté une activité inhabituelle. Confirmez vos informations sous 48h pour éviter la suspension de votre compte.',
        ],
        'oldforum' => [
            'from' => 'Vieux Forum',
            'subject' => 'Vous nous manquez !',
            'text' => "Cela fait longtemps que vous n'êtes pas venu sur le forum. Voici les sujets les plus populaires de la semaine.",
        ],
    ],

    'conversations' => [
        'report-1' => [
            'subject' => 'Rapport trimestriel – version finale',
            'text' => "Salut Bob,\n\nVoici la version finale du rapport trimestriel, avec les chiffres dont on a parlé lundi. Les principaux changements sont dans la partie chiffre d'affaires et dans les prévisions pour l'an prochain.\n\nTu peux jeter un dernier œil avant vendredi ? Si c'est bon pour toi, je l'envoie au conseil.\n\nMerci !\nAlice",
            'attach' => ['rapport-T4.pdf', 'chiffres.xlsx'],
        ],
        'report-2' => [
            'subject' => 'Re: Rapport trimestriel – version finale',
            'text' => "Merci Alice, c'est très clair.\n\nJuste une remarque : en page 4, le total du troisième trimestre ne correspond pas au tableau de l'annexe. Tu peux vérifier ?\n\nBob",
        ],
        'report-3' => [
            'subject' => 'Re: Rapport trimestriel – version finale',
            'text' => "Bien vu, c'était une erreur d'arrondi dans l'annexe. C'est corrigé, je l'envoie au conseil ce soir.\n\nAlice",
        ],
        'dinner' => [
            'subject' => 'Dîner samedi ?',
            'text' => "Coucou !\n\nOn pensait aller dans le petit italien près de la gare samedi soir, vers 20h. Vous êtes libres ?\n\nCamille",
        ],
        'review' => [
            'subject' => 'Notes de la revue de design',
            'text' => "Salut Camille,\n\nGlobalement la disposition en trois volets fonctionne bien. Quelques remarques :\n- la densité compacte est un peu serrée sur mobile ;\n- les libellés gagneraient à être colorés dans la liste ;\n- le bouton « Nouveau message » doit rester visible au défilement.\n\nOn en parle demain ?\nBob",
        ],
        'hike' => [
            'subject' => 'Photos de la rando',
            'text' => 'Voici les photos de la randonnée, celle du sommet est ma préférée !',
            'attach' => ['sommet.png'],
        ],
        'welcome' => [
            'subject' => 'Bienvenue sur Mailbox',
            'text' => "Bonjour à tous,\n\nVotre nouvelle messagerie est prête. Vous pouvez choisir votre thème dans Réglages › Apparence, et le serveur garde vos messages en toute confidentialité.\n\nEn cas de problème, répondez simplement à ce message.\n\nL'administrateur",
        ],
    ],

    'drafts' => [
        'notice' => [
            'subject' => 'Préavis de départ',
            'text' => "Madame, Monsieur,\n\nJe vous informe par la présente de mon intention de quitter le logement…",
        ],
        'gifts' => [
            'subject' => 'Idées cadeaux',
            'text' => "Pour l'anniversaire de Léa, on pourrait…",
        ],
    ],

    'compose' => [
        'subject' => 'Samedi',
        'text' => "Salut Camille, samedi 20h c'est parfait. Je réserve pour quatre ?",
    ],

    'newsletter' => [
        'courrier' => [
            'masthead' => 'Le Courrier du matin',
            'image_alt' => 'À la une',
            'weather_label' => 'Météo',
            'weather_text' => 'Angoulême : 6°C, averses',
            'agenda_label' => 'Agenda',
            'agenda_text' => 'Marché de Noël dès samedi',
            'footer' => 'Vous recevez ce message car vous êtes abonné.',
            'unsubscribe' => 'Se désabonner',
        ],
        'design' => [
            'logo_alt' => 'Design Weekly',
            'heading' => 'Le mode sombre, bien fait',
            'cta' => "Lire l'article",
        ],
    ],
];
