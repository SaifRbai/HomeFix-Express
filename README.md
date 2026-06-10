# HomeFix-Express 🛠️

**HomeFix-Express** est une marketplace web de services à domicile développée en **PHP / MySQL**. Elle met en relation des **clients** ayant besoin de services (plomberie, électricité, peinture, ménage, jardinage, mécanique, etc.) avec des **prestataires** qualifiés, le tout supervisé par un espace d'**administration** complet.

## ✨ Fonctionnalités

### 👤 Visiteur / Client
- Page d'accueil dynamique : catégories de services, top prestataires (triés par note moyenne)
- Recherche de prestataires avec **autocomplétion et résultats en temps réel** (AJAX)
- Consultation du profil public d'un prestataire (services, tarifs, avis)
- Inscription / connexion sécurisées
- Création et suivi de **demandes de service**
- **Messagerie / chat en temps réel** avec les prestataires
- Dépôt d'**avis et notes** après une prestation, possibilité de signaler un avis
- Formulaire de contact

### 🔧 Prestataire
- Tableau de bord dédié (statistiques, demandes reçues)
- Gestion de ses **services** (ajout, modification, suppression, activation)
- Acceptation / refus des demandes des clients
- Gestion de son profil (tarifs, localisation, description)
- Consultation des avis reçus

### 🛡️ Administrateur
- Tableau de bord avec statistiques globales
- **Validation / bannissement** des prestataires
- Activation / désactivation des comptes utilisateurs
- Gestion des catégories de services
- Modération des avis (blocage, suppression)
- Suivi des demandes et des messages de contact
- Journal des actions admin (`logs_admin`)

## 🗂️ Structure du projet

```
HomeFix-Express/
├── admin/          # Espace administrateur (dashboard, gestion users/prestataires/avis/catégories)
├── ajax/           # Endpoints AJAX (chat, recherche live, actions admin, signalements)
├── api/            # API du projet
├── assets/         # CSS / JS
├── auth/           # Authentification (login, register, logout)
├── client/         # Espace client (demandes, avis, profil, dashboard)
├── config/         # Connexion base de données (PDO)
├── database/       # Script SQL de la base homefix_express
├── includes/       # Composants partagés (nav, footer, sécurité, mailer, fonctions)
├── pages/          # Pages statiques (à propos, CGU, confidentialité, contact)
├── prestataire/    # Espace prestataire (services, demandes, profil, dashboard)
├── uploads/        # Fichiers uploadés
├── chat.php        # Messagerie client ↔ prestataire
├── recherche.php   # Recherche de prestataires
└── index.php       # Page d'accueil
```

## 🗄️ Base de données

11 tables principales : `utilisateurs`, `clients`, `prestataires`, `admins`, `categories`, `services`, `demandes`, `avis`, `messages`, `contacts`, `logs_admin`.

Le script complet se trouve dans [`database/homefix_express.sql`](database/homefix_express.sql).

## 🚀 Installation

1. Cloner le dépôt dans le dossier web de votre serveur (ex. `htdocs` de XAMPP) :
   ```bash
   git clone https://github.com/SaifRbai/HomeFix-Express.git
   ```
2. Créer la base de données et importer `database/homefix_express.sql` (via phpMyAdmin ou en ligne de commande) :
   ```bash
   mysql -u root -p < database/homefix_express.sql
   ```
3. Vérifier les identifiants de connexion dans `config/db.php`.
4. Accéder à l'application : `http://localhost/HomeFix-Express/`

## 🔑 Comptes de test

Mot de passe commun : `motdepasse123` (voir [`COMPTES_TEST.md`](COMPTES_TEST.md))

| Rôle | Email |
|---|---|
| Admin | `admin@homefix-express.tn` |
| Prestataire | `ahmed@prestataire.tn` |
| Client | `yassine@client.tn` |

## 🧰 Technologies

- **Backend :** PHP (PDO, sessions, architecture par espaces de rôles)
- **Base de données :** MySQL
- **Frontend :** HTML, CSS, JavaScript (AJAX pour le chat et la recherche en direct)
- **Sécurité :** requêtes préparées PDO, contrôle d'accès par rôle, module `includes/security.php`

## 📐 Conception

Le diagramme de cas d'utilisation est disponible dans `diag cas d'utilisation.mdj` (StarUML).
