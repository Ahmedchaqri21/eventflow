# EventFlow — Plateforme SaaS de Billetterie & Réservation de Places en Direct

[![Laravel 12](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel)](https://laravel.com)
[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php)](https://php.net)
[![MySQL 8](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?style=for-the-badge&logo=mysql)](https://mysql.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.x-38B2AC?style=for-the-badge&logo=tailwind-css)](https://tailwindcss.com)
[![Tests Passing](https://img.shields.io/badge/PHPUnit-89%20Passed-10b981?style=for-the-badge&logo=php)](https://phpunit.de)

**EventFlow** est une plateforme web moderne et hautement sécurisée de billetterie électronique et de réservation de places numérotées sur plan interactif. Conçue pour les événements culturels, artistiques et sportifs de premier ordre au Maroc et à l'international, elle garantit l'intégrité financière des transactions, prévient formellement les doubles réservations (*double-booking*) grâce aux verrous pessimistes ACID, et génère des billets électroniques infalsifiables signés cryptographiquement par **HMAC-SHA256**.

---

## Sommaire

1. [Fonctionnalités Principales](#fonctionnalités-principales)
2. [Architecture Technique & Stack](#architecture-technique--stack)
3. [Prérequis Logiciels](#prérequis-logiciels)
4. [Installation & Démarrage en Local](#installation--démarrage-en-local)
5. [Configuration de l'Environnement (.env)](#configuration-de-lenvironnement-env)
6. [Gestion de la Base de Données (Migrations & Seeders)](#gestion-de-la-base-de-données-migrations--seeders)
7. [Tâches Planifiées & Scheduler](#tâches-planifiées--scheduler)
8. [Sauvegarde & Restauration (Disaster Recovery)](#sauvegarde--restauration-disaster-recovery)
9. [Exécution de la Suite de Tests](#exécution-de-la-suite-de-tests)
10. [Rôles & Comptes Démo Préconfigurés](#rôles--comptes-démo-préconfigurés)
11. [Documentation Détaillée](#documentation-détaillée)

---

## Fonctionnalités Principales

- **Plan Interactif Vectoriel des Sièges** :
  - Visualisation des zones (VIP, Tribune, Parterre) avec codes couleurs dédiés.
  - Disponibilité des places en temps réel (Disponible, Verrouillé, Vendu, Sélectionné).
  - Contrôles de zoom (+ / - / reset) et infobulles tarifaires au survol.
  - Sélection jusqu'à 6 places par commande avec calcul instantané du montant en Dirhams marocains (MAD).
- **Verrouillage Pessimiste ACID (Pessimistic Locking)** :
  - Empêche les doubles réservations grâce à `SELECT ... FOR UPDATE` sous MySQL InnoDB.
  - Verrou temporaire de 10 minutes avec décompte visuel dynamique.
  - Libération automatique des places à l'expiration par le Scheduler Laravel (`reservations:release-expired`).
- **Système de Paiement Extensible & Idempotent** :
  - Architecture modulaire par interface (`PaymentGatewayInterface`) supportant le simulateur de test, Stripe et le CMI (Centre Monétique Interbancaire).
  - Clé d'idempotence unique garantissant l'absence de double débit en cas de clics répétés ou requêtes concurrentes.
  - Vérification cryptographique des webhooks asynchrones.
- **Billetterie Électronique Sécurisée** :
  - Génération automatique des billets après confirmation effective du paiement.
  - Signature numérique **HMAC-SHA256** unique par billet (UUID, n° billet, place, événement).
  - QR Code vectoriel SVG haute résolution embarqué.
  - Billet format *Boarding Pass* en ligne et version d'impression papier A4 / PDF dédiée.
- **Poste Scanner de Contrôle à l'Entrée** :
  - Interface dédiée pour les organisateurs certifiés (compatible douchettes USB, caméra ou saisie manuelle).
  - Validation instantanée en direct avec détection des faux billets et prévention stricte de la réutilisation (*Anti-Replay*).
  - Isolation stricte RBAC : un organisateur ne peut scanner que les billets de ses propres événements.
- **Tableaux de Bord & Analytics Avancés** :
  - *Spectateur* : Historique des commandes, suivi des paiements, accès rapide aux billets valides.
  - *Organisateur* : Jauges en temps réel, taux de remplissage, recettes encaissées, graphiques Chart.js et export CSV.
  - *Administrateur* : Supervision globale de la plateforme, ventilation par catégorie, Top 5 des événements les plus rentables.

---

## Architecture Technique & Stack

| Composant | Technologie Utilisée | Rôle dans EventFlow |
| :--- | :--- | :--- |
| **Backend Framework** | Laravel 12.72.0 | Architecture MVC, injection de dépendances, middleware RBAC, ORM Eloquent |
| **Langage** | PHP 8.2.12 | Typage strict, exécution asynchrone, fonctions cryptographiques natives |
| **Base de Données** | MySQL 8.0 (Moteur InnoDB) | Transactions ACID, verrous de lignes `FOR UPDATE`, contraintes d'unicité |
| **Frontend & UI** | Blade + Tailwind CSS | Thème sombre *Slate 950*, effets *Glassmorphism*, micro-interactions fluides |
| **Icônes** | FontAwesome 6 Free | Signalétique visuelle moderne |
| **Graphiques** | Chart.js 4.4.2 | Visualisation dynamique des séries temporelles et jauges d'occupation |
| **Génération QR Code** | BaconQrCode 3.0 | Moteur vectoriel SVG natif PHP sans dépendances externes lourdes |
| **Tests Automatisés** | PHPUnit 11 | 89 tests fonctionnels, unitaires, d'intégration E2E et de sécurité |

---

## Prérequis Logiciels

Pour exécuter EventFlow dans des conditions optimales, assurez-vous de disposer des prérequis suivants :

- **PHP** : Version `>= 8.2.0` avec les extensions obligatoires :
  - `pdo_mysql`, `openssl`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `curl`, `fileinfo`.
- **Base de données** : MySQL `>= 8.0` ou MariaDB `>= 10.5` avec le moteur **InnoDB** activé.
- **Gestionnaire de dépendances** : Composer `>= 2.5`.
- **Serveur web (local ou production)** : Apache 2.4+ (avec `mod_rewrite`), Nginx 1.20+, ou le serveur interne PHP CLI.

---

## Installation & Démarrage en Local

### 1. Cloner ou naviguer vers le projet
```bash
cd "C:\Users\Ahmed\.gemini\antigravity\scratch\eventflow"
```

### 2. Installer les dépendances Composer
```bash
composer install --no-interaction --prefer-dist --optimize-autoloader
```

### 3. Créer le fichier d'environnement
Copiez le modèle d'environnement de production/développement :
```bash
cp .env.example .env
```

### 4. Générer la clé d'application chiffrée
```bash
php artisan key:generate
```

### 5. Configurer la base de données
Assurez-vous que le serveur MySQL est démarré et que la base de données `eventflow_db` existe :
```sql
CREATE DATABASE IF NOT EXISTS eventflow_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Dans votre fichier `.env`, ajustez les accès MySQL :
```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=eventflow_db
DB_USERNAME=root
DB_PASSWORD=
```

### 6. Exécuter les migrations et le jeu d'essai
Exécutez l'ensemble des migrations et amorcez la base de données avec des catégories, salles, spectacles et utilisateurs de test :
```bash
php artisan migrate:fresh --seed
```

### 7. Créer le lien symbolique pour les fichiers publics
Permet d'exposer les affiches téléversées dans le dossier public :
```bash
php artisan storage:link
```

### 8. Lancer le serveur local
```bash
php artisan serve
```
L'application est immédiatement accessible à l'adresse : **[http://127.0.0.1:8000](http://127.0.0.1:8000)**.

---

## Configuration de l'Environnement (.env)

Les variables fondamentales configurables dans le fichier `.env` :

```dotenv
APP_NAME="EventFlow"
APP_ENV=local               # Mettre 'production' sur serveur distant
APP_DEBUG=true              # Mettre 'false' en production impérativement
APP_URL=http://127.0.0.1:8000

# Base de Données
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=eventflow_db
DB_USERNAME=root
DB_PASSWORD=

# Sessions & Sécurité
SESSION_DRIVER=file         # 'database' recommandé en cluster de production
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=false # Passer à 'true' en production avec HTTPS actif

# Passerelle de Paiement
# Options disponibles : 'simulation', 'stripe', 'cmi'
PAYMENT_GATEWAY=simulation

# Paramètres Stripe (en cas d'activation du driver 'stripe')
STRIPE_KEY=pk_test_...
STRIPE_SECRET=sk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...
```

---

## Gestion de la Base de Données (Migrations & Seeders)

EventFlow structure ses données selon un schéma relationnel strict :
- `users` : Utilisateurs de la plateforme (clients, organisateurs, super-admins).
- `categories` : Univers des événements (sports, concerts, festivals, théâtre, etc.).
- `venues` : Lieux de spectacle avec adresses et capacités physiques d'accueil.
- `events` : Spectacles avec horaires, affiches et statuts (`draft`, `published`, `completed`, `cancelled`).
- `seating_sections` : Zones tarifaires d'une salle (nom, couleur, prix unitaire en MAD).
- `seats` : Sièges physiques modélisés (rangée, numéro, coordonnées X/Y, état `available`, `locked`, `booked`).
- `reservations` & `reservation_items` : Commandes avec minuteur d'expiration de 10 minutes.
- `payments` : Historique des transactions bancaires avec empreintes d'idempotence.
- `tickets` : Titres d'accès électroniques avec UUID unique et signature cryptographique HMAC-SHA256.

```bash
# Vérifier le statut des migrations
php artisan migrate:status

# Réinitialiser entièrement la base et réamorcer les comptes
php artisan migrate:fresh --seed
```

---

## Tâches Planifiées & Scheduler

Le système d'expiration des places réservées temporairement s'appuie sur le Scheduler de Laravel.

Pour activer l'exécution automatique en local ou en développement :
```bash
php artisan schedule:work
```

En environnement de production Linux, configurez une tâche **Cron** système :
```bash
* * * * * cd /chemin-vers-eventflow && php artisan schedule:run >> /dev/null 2>&1
```

Pour exécuter manuellement et immédiatement la libération des places expirées :
```bash
php artisan reservations:release-expired
```

---

## Sauvegarde & Restauration (Disaster Recovery)

EventFlow intègre deux commandes Artisan pour la continuité d'activité :

### Sauvegarde instantanée de la base de données
```bash
php artisan app:backup-database
```
- Exporte un instantané JSON complet et horodaté de toutes les tables dans `storage/app/backups/`.
- Respecte l'intégrité référentielle des données.

### Restauration d'urgence
```bash
php artisan app:restore-database eventflow_backup_eventflow_db_YYYY-MM-DD_HHMMSS.json
```
- Réinsère l'ensemble des enregistrements avec désactivation temporaire sécurisée des clés étrangères (`FOREIGN_KEY_CHECKS`).

---

## Exécution de la Suite de Tests

EventFlow est couvert par une suite de **89 tests automatisés** garantissant la non-régression et la sécurité :

```bash
php artisan test
```

### Répartition des 89 Tests :
- **Authentification & Rôles** : 21 tests (Inscription, Connexion, Contrôle RBAC, Profil).
- **Gestion des Événements** : 13 tests (Catalogue public, CRUD organisateur, Isolation multi-tenant).
- **Système de Réservation & Verrouillage ACID** : 10 tests (Double réservation rejetée, limite de 6 places, expiration, annulation).
- **Paiement & Idempotence** : 8 tests (Règlement réussi, rejet de fonds insuffisants, double soumission interceptée, webhooks).
- **Billetterie & Scanner QR** : 12 tests (Génération HMAC, QR SVG, scan d'accès réussi, anti-replay, rejet des faux billets).
- **Tableaux de bord & Analytics** : 9 tests (Calculs SQL serveur, agrégations, export CSV).
- **Audit de Sécurité Avancé** : 9 tests (Rate limiting, IDOR, injection SQL, échappement XSS, protection upload d'images).
- **Intégration End-to-End** : 1 test complet du cycle de vie (Inscription $\rightarrow$ Réservation $\rightarrow$ Paiement $\rightarrow$ Billet $\rightarrow$ Scan d'entrée).

---

## Rôles & Comptes Démo Préconfigurés

Après exécution de `php artisan db:seed`, les comptes suivants sont prêts à l'emploi :

| Rôle | Adresse E-mail | Mot de passe | Espace Accessible |
| :--- | :--- | :--- | :--- |
| **Super Administrateur** | `admin@eventflow.ma` | `Password@2026!` | `/admin/dashboard` (Supervision générale, analytics globaux) |
| **Organisateur (Sport)** | `organizer.sport@eventflow.ma` | `Password@2026!` | `/organizer/dashboard` (Gestion de ses matchs, scanner d'entrée) |
| **Organisateur (Culture)** | `organizer.culture@eventflow.ma` | `Password@2026!` | `/organizer/dashboard` (Gestion de ses concerts, scanner d'entrée) |
| **Spectateur / Client** | `client@eventflow.ma` | `Password@2026!` | `/customer/orders` (Historique, e-billets QR code) |

---

## Documentation Détaillée

Pour approfondir l'exploitation et la maintenance de la plateforme, consultez les guides spécialisés dans le dossier `docs/` :

- [Documentation Fonctionnelle](docs/documentation_fonctionnelle.md) : Détail des cas d'usage par rôle et fonctionnalités métier.
- [Guide d'Installation & Déploiement](docs/guide_installation_deploiement.md) : Procédure pas-à-pas pour serveurs Linux de production (Nginx, PHP-FPM, SSL).
- [Guide d'Administration](docs/guide_administration.md) : Maintenance, gouvernance des comptes, sauvegardes et audits.
- [Configuration des Services Externes](docs/services_externes.md) : Intégration des passerelles Stripe/CMI, serveurs SMTP et webhooks.

---

## Licence

Le projet **EventFlow** est développé sous licence propriétaire pour le compte de son éditeur. Tous droits réservés &copy; 2026.
