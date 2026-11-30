---
title: Installer le service
description: Héberger Mailbox sur son propre serveur - prérequis, installation, certificat, SMS, paiements.
---
# Installer le service

## Ce qu’il faut

- Un serveur avec une adresse publique, Docker ou Podman avec compose.
- Un domaine, et le port 25 ouvert dans les deux sens. Beaucoup d’hébergeurs le bloquent au départ : demandez son ouverture.
- Un serveur web inverse avec HTTPS (Caddy, nginx, Traefik).

## Configurer

```sh
cp .env.compose.example .env.compose
openssl rand -hex 32   # pour APP_SECRET, puis pour AGENT_TOKEN
```

Remplissez le domaine, le nom du serveur, les administrateurs et `URL`. Laissez `MAIL_OUTBOUND=no` au début : rien ne peut sortir.

**Gardez une copie de `.env.compose` ailleurs** : `APP_SECRET` ne peut pas être remplacé.

## Démarrer

```sh
docker compose --env-file .env.compose up -d
echo 'un-long-mot-de-passe' | docker compose --env-file .env.compose exec -T mail mailbox-user add admin@{domain}
```

## Certificat du serveur mail

```sh
docker compose --env-file .env.compose cp fullchain.pem mail:/var/lib/mailbox/tls/fullchain.pem
docker compose --env-file .env.compose cp privkey.pem mail:/var/lib/mailbox/tls/privkey.pem
docker compose --env-file .env.compose restart mail
```

À refaire à chaque renouvellement. Mettez ensuite `TLS_VERIFY=1`.

## Serveur web inverse

```
mail.example.org {
	reverse_proxy 127.0.0.1:8000
}
```

Donnez son adresse dans `TRUSTED_PROXIES`, sinon tous les visiteurs partagent les mêmes limites.

## Ouvrir vers l’extérieur

Quand les [enregistrements DNS](dns) sont verts, mettez `MAIL_OUTBOUND=yes` et relancez `up -d`. Testez avec une adresse ailleurs.

## SMS

`SMS_DSN` : `ovhcloud://…` ou `twilio://…`. Sans fournisseur, la vérification par SMS n’est pas proposée.

## Paiements (Stripe)

1. Créez vos produits et prix dans Stripe, en mode test d’abord.
2. `STRIPE_SECRET_KEY` : la clé secrète.
3. Ajoutez un webhook vers `{base}/webhooks/stripe` avec `checkout.session.completed`, `customer.subscription.created`, `customer.subscription.updated`, `customer.subscription.deleted` et `invoice.payment_failed`. Sa clé de signature va dans `STRIPE_WEBHOOK_SECRET`.
4. Activez le portail client dans Stripe.
5. Administration › Offres : activez-les, et collez l’identifiant `price_…` de chaque prix.

Remplissez Administration › Juridique avant de vendre quoi que ce soit.

## Utiliser un fournisseur existant

Lancez seulement `web`, avec `MAILBOX_IMAP_HOST` et `MAILBOX_SMTP_HOST`, sans `MAILBOX_AGENT_URL`. Les comptes, filtres, transferts et l’API demandent le serveur de mail fourni.
