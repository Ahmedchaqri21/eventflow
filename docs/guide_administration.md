# EventFlow — Guide d'Administration & d'Exploitation

Ce guide est destiné aux administrateurs de la plateforme **EventFlow**. Il présente les procédures opérationnelles, les règles de gouvernance des comptes, les outils d'audit financier et les commandes d'exploitation courantes.

---

## 1. Gouvernance des Utilisateurs & Attribution des Rôles

La plateforme gère trois rôles distincts définis dans la colonne `role` de la table `users` :
1. `customer` : Spectateur régulier.
2. `organizer` : Organisateur certifié ayant accès à la création d'événements et au poste scanner.
3. `admin` : Super administrateur ayant accès à l'ensemble de la console de gouvernance.

### A. Élever un Utilisateur au Rang d'Organisateur ou d'Administrateur
En tant qu'administrateur, vous pouvez changer le rôle d'un utilisateur via la console interactive Tinker :

```bash
php artisan tinker
```
```php
// Passer un utilisateur en Organisateur
$user = App\Models\User::where('email', 'contact@agence-spectacle.ma')->first();
$user->role = 'organizer';
$user->save();

// Passer un utilisateur en Super Administrateur
$admin = App\Models\User::where('email', 'directeur@eventflow.ma')->first();
$admin->role = 'admin';
$admin->save();
```

### B. Désactivation Temporaire d'un Compte Suspect
Si un compte présente des activités anormales (ex: tentatives multiples de fraude ou de scan contrefait), désactivez-le immédiatement :
```php
$user = App\Models\User::where('email', 'suspect@example.com')->first();
$user->is_active = false;
$user->save();
```
> **Effet immédiat** : L'utilisateur est instantanément déconnecté par le middleware `RoleMiddleware` et toute nouvelle tentative de connexion est bloquée avec le message d'erreur approprié.

---

## 2. Surveillance des Flux Financiers & Réservations

L'administrateur dispose d'une console décisionnelle accessible à l'adresse `/admin/dashboard`.

### Indicateurs Clés de Surveillance :
- **Chiffre d'Affaires Global Encaissé** : Somme des transactions effectivement validées par la passerelle de paiement (exclut les montants annulés ou échoués).
- **Panier Moyen** : Montant moyen dépensé par réservation confirmée.
- **Taux d'Annulation** : Ratio entre les commandes annulées/expirées et le volume total des tentatives de réservation.
- **Top Événements les Plus Populaires** : Classement en temps réel des spectacles par recettes nettes et places occupées.
- **Ventilation par Univers** : Analyse des ventes entre Sports, Concerts, Festivals, Théâtre et Conférences.

### Export des Données de Ventes :
Les organisateurs et administrateurs peuvent générer des exports complets au format CSV compatible Microsoft Excel :
- Accès direct depuis l'espace organisateur : `/organizer/export/reservations`.
- L'export inclut la référence commande, le nom et contact du client, le titre du spectacle, les détails de chaque siège (rangée et numéro), le montant en MAD, le statut et l'identifiant de transaction bancaire.

---

## 3. Procédure de Sauvegarde & Reprise d'Activité (*Disaster Recovery*)

EventFlow est équipé de commandes Artisan dédiées pour garantir la continuité des services en cas d'incident matériel ou logiciel.

### A. Sauvegarde Manuelle ou Programmée
Pour déclencher un instantané complet de la base MySQL :
```bash
php artisan app:backup-database
```
- Les sauvegardes sont stockées par défaut dans `storage/app/backups/`.
- Format : Fichier JSON structuré horodaté contenant les métadonnées et l'intégralité des tables métier.

### B. Planification Automatique des Sauvegardes
Pour automatiser une sauvegarde quotidienne à 02h00 du matin, ajoutez la directive dans `routes/console.php` :
```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('app:backup-database')->dailyAt('02:00');
```

### C. Restauration d'Urgence à Partir d'une Sauvegarde
Pour restaurer la base de données après un incident :
```bash
php artisan app:restore-database eventflow_backup_eventflow_db_2026-11-17_012303.json
```
- La commande désactive temporairement les contraintes d'intégrité référentielle (`FOREIGN_KEY_CHECKS=0`), vide les tables concernées, réinjecte les données sauvegardées, puis réactive les clés étrangères (`FOREIGN_KEY_CHECKS=1`).

---

## 4. Maintenance & Gestion des Verrous de Sièges

### Libération Forcée des Places Abandonnées
En cas de coupure réseau ou d'arrêt inopiné du planificateur, vous pouvez déclencher manuellement la purge de toutes les places dont le délai de 10 minutes est expiré :
```bash
php artisan reservations:release-expired
```
Cette commande :
1. Recherche toutes les réservations au statut `pending` dont la date `expires_at` est dans le passé.
2. Bascule le statut de ces réservations à `expired`.
3. Réinitialise le statut des sièges associés à `available`, remettant immédiatement les places en vente.

---

## 5. Audit des Journaux d'Erreurs & Sécurité

- **Journal applicatif** : `storage/logs/laravel.log`.
- **Analyse des alertes de sécurité** :
  - Les tentatives de scan de billets avec signatures contrefaites génèrent un événement `INVALID_SIGNATURE` capturé dans les logs.
  - Les tentatives répétées d'authentification infructueuses sont automatiquement journalisées par l'événement `Illuminate\Auth\Events\Lockout`.
