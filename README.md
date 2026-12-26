# Levaro

Levaro aide les freelances à envoyer un devis à un client, à le faire accepter en ligne, puis à émettre la facture sans ressaisie.

Le freelance prépare le devis dans son tableau de bord. Le client reçoit un email avec un lien signé, ouvre une page sans créer de compte, puis accepte ou refuse en indiquant un motif. À l'acceptation, la facture est créée et envoyée par email au client. Au refus, le freelance reçoit le motif.

## Architecture

| Dossier | Rôle |
|---|---|
| `app/`, `routes/`, `database/` | API Laravel 13 (authentification par jetons Sanctum) |
| `resources/views/portal/` | Portail client : page du devis, acceptation, refus |
| `resources/views/emails/` | Emails : invitation, facture (résumé avec lien), devis refusé |
| `resources/views/invoices/` | Facture complète au format A4 (page en ligne et PDF) |
| `dashboard/` | Tableau de bord du freelance (pages HTML, Tailwind CSS, Vite), hébergé sur Firebase Hosting |
| `landing/` | Page de présentation du produit, hébergée sur Firebase Hosting |
| `tests/` | Tests automatisés (isolation entre utilisateurs, acceptation d'un devis) |

Services externes :

- Brevo envoie les emails (`app/Services/BrevoMailer.php`).
- Cloudinary stocke les logos des utilisateurs (`app/Services/LogoUploader.php`).
- L'API tourne dans un conteneur Docker (`Dockerfile`), avec PostgreSQL en production et SQLite en local.

## Installation en local

Prérequis : PHP 8.3 ou plus (le `Dockerfile` utilise la 8.4), Composer, Node.js.

```bash
git clone https://github.com/EVABAS02/levaro-devis.git
cd levaro-devis
composer run setup
```

La commande `composer run setup` installe les dépendances, crée le fichier `.env` à partir de `.env.example`, génère la clé de l'application, exécute les migrations et compile les ressources.

## Lancement

```bash
composer run dev
```

L'API démarre sur `http://localhost:8000`, avec le traitement des tâches en file et les logs. Pour lancer seulement le serveur : `php artisan serve`. Pour travailler sur le tableau de bord : `cd dashboard && npm run dev` (port 5174).

Les pages du tableau de bord appellent l'adresse définie dans la constante `API_BASE` en haut du script de chaque page (`dashboard/login.html`, par exemple). Elle pointe vers le serveur de production : remplace-la par `http://localhost:8000/api` pour travailler en local.

## Variables d'environnement

Elles se définissent dans `.env` en local et dans les réglages de l'hébergeur en production. Ne les versionne jamais.

| Variable | Usage |
|---|---|
| `APP_KEY` | Clé de chiffrement, générée par `php artisan key:generate` |
| `APP_URL` | Adresse publique de l'API, utilisée pour les liens signés |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Base de données (SQLite par défaut en local) |
| `BREVO_API_KEY` | Envoi des emails |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Expéditeur des emails |
| `CLOUDINARY_CLOUD_NAME`, `CLOUDINARY_API_KEY`, `CLOUDINARY_API_SECRET` | Envoi des logos |

En production, mets `APP_ENV=production` et `APP_DEBUG=false`.

## Tests

```bash
composer test
```

Les tests vérifient notamment qu'un utilisateur ne peut pas lire ni modifier les projets, les clients ou les devis d'un autre utilisateur, et que l'acceptation d'un devis crée la facture.

## API

Toutes les routes sont sous `/api`. Après `POST /api/register` ou `POST /api/login`, envoie le jeton reçu dans l'en-tête `Authorization: Bearer <jeton>`. Un jeton expire au bout de 7 jours.

| Route | Rôle |
|---|---|
| `POST /register`, `POST /login`, `POST /logout` | Compte et session |
| `GET /user`, `POST /user/branding` | Profil, nom de l'entreprise et logo |
| `/clients` | Gestion des clients |
| `/projects` | Gestion des projets |
| `/projects/{projet}/quotes` | Devis d'un projet |
| `POST /projects/{projet}/quotes/{devis}/invoice/resend` | Renvoi de la facture au client (10 par heure) |
| `POST /projects/{projet}/invitations` | Envoi du devis au client (lien valable 14 jours) |
| `POST /direct-invoices` | Facture directe : crée le client, le projet et la facture en une fois (10 par minute) |
| `POST /direct-invoices/preview` | Page de facture pour les données saisies, sans rien enregistrer |
| `GET /projects/{projet}/quotes/{devis}/invoice/link` | Lien signé vers la page de la facture (90 jours) |

Un devis peut être un simple montant (`amount`) ou un devis détaillé : `items` (description, quantité, unité, prix unitaire ; l'unité est un texte libre de 20 caractères au plus, laissée vide elle n'est affichée nulle part), `discount_type` (`percent` ou `fixed`) avec `discount_value`, et `tax_rate` (0 ou 18). Dans ce cas le serveur calcule le sous-total, la remise, la TVA (appliquée après la remise) et le total, et ignore tout montant envoyé. Un devis accepté ou refusé ne peut plus être modifié. Rouvrir le lien du portail après l'acceptation affiche « Ce devis a déjà été traité ».

Facture directe, pour un client sans téléphone qui veut une facture sur papier ou en PDF : `name`, `client_name` (le téléphone, l'e-mail et l'adresse sont facultatifs), `items`, remise et TVA comme pour un devis, `issued_on`, `due_days` (0, 7, 15 ou 30 ; 0 s'écrit « à réception »), `payment_methods` (liste fermée, celle du devis), `payment_terms`, `terms` (notes) et `deposit_received` (acompte déjà encaissé, déduit du « Solde dû » ; égal au total, la facture est marquée réglée ; supérieur au total, refusé). Le projet porte l'étiquette « Facture directe » dans la liste, avec un bouton pour rouvrir la facture. L'envoi par e-mail n'est possible que si le client a une adresse. La couleur de la facture se choisit parmi 20 couleurs (`InvoiceColors::PALETTE`) dont le texte reste lisible.

Conditions du devis, toutes facultatives : `valid_days` (30 par défaut), `delivery_delay`, `deposit_percent`, `payment_terms`, `terms` (réserves et exclusions). Elles s'affichent sur la page du client. La date de validité est affichée mais n'est pas appliquée à l'acceptation.

Identité de l'émetteur : `POST /api/user/branding` accepte `company_name`, `logo`, `legal_form`, `address`, `phone`, `tax_id` (IFU), `registration_number` (RCCM) et `payment_details`. Ces informations figurent sur le devis du client et sur la facture. Un champ absent de la requête n'est pas modifié.

Moyens de paiement : `payment_methods` (liste fermée, voir `App\Support\PaymentMethods`) indique ce que le freelance accepte. Si la liste n'est pas vide, le client doit en choisir un à l'acceptation ; le choix est enregistré dans `chosen_payment_method` et repris sur la facture.

Le client confirme l'acceptation en saisissant son nom (« Bon pour accord », `accepted_by_name`) et en dessinant sa signature dans le portail (`accepted_signature`, un PNG envoyé en data URL et contrôlé par `App\Support\SignatureImage`). Le dessin est obligatoire et ne sort pas dans les réponses JSON de l'API. Nom, signature et date constituent une trace, pas une signature électronique au sens légal. L'émetteur dessine sa propre signature une fois dans « Ma marque » (`users.signature`, lue par `GET /api/user/signature`, `has_signature` indique si elle existe) ; les deux signatures s'impriment sur la facture. Les mentions obligatoires d'un devis varient selon le pays, à faire valider par un comptable.

Le portail client utilise des liens signés : `/portal/{invitation}`, avec les actions `accept` et `decline`. La facture a aussi une page en ligne, `/facture/{facture}`, ouverte par un lien signé valable 90 jours (chaque renvoi en génère un nouveau), avec un bouton d'impression ou d'enregistrement en PDF.

Facture : l'email n'est qu'un résumé (montant, échéance, règlement, bouton). La facture complète est la page `/facture/{facture}`, mise en page pour une feuille A4 (`resources/views/invoices/show.blade.php`) : la couleur du projet (`App\Support\InvoiceColors`) pilote le bandeau, l'en-tête du tableau et le total, et le texte posé dessus est blanc ou foncé selon le contraste. L'échéance (`due_date`) est fixée à 30 jours à l'acceptation (`Invoice::DUE_DAYS`) ; une facture plus ancienne, sans échéance enregistrée, est calculée à partir de sa date d'envoi. Le client peut avoir une adresse (`address`, facultative), affichée sur la facture avec son téléphone.

## Déploiement

API : l'image Docker exécute les migrations au démarrage (`php artisan migrate --force`) puis lance le serveur. Le conteneur écoute sur le port 8000.

Tableau de bord et page de présentation (Firebase Hosting) :

```bash
npm install            # à la racine : Vite et Tailwind y sont déclarés
cd dashboard
npm run build          # génère le dossier dist
firebase deploy --only hosting:dashboard
```

Pour que le navigateur accepte les appels vers l'API, l'adresse de chaque front doit figurer dans `allowed_origins` de `config/cors.php`.

Les en-têtes de sécurité du tableau de bord (dont la politique de contenu) sont dans `dashboard/firebase.json`. Si une page appelle un nouveau domaine (API, images, polices), ajoute-le à la directive correspondante, sinon le navigateur le bloquera.

## Sécurité

- Chaque projet, client et devis est lié à un utilisateur, et les accès passent par des politiques d'autorisation (`app/Policies/`).
- Les routes de devis sont limitées au projet demandé (`scopeBindings`), et un projet ne peut être rattaché qu'à un client de son propriétaire.
- Les secrets ne figurent pas dans le dépôt. Si tu en publies un par erreur, change-le immédiatement chez le fournisseur.
