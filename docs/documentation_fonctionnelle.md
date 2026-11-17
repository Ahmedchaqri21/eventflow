# EventFlow — Documentation Fonctionnelle

Cette documentation détaille l'ensemble des règles métier, des rôles d'utilisateurs et des parcours fonctionnels implémentés au sein de la plateforme **EventFlow**.

---

## 1. Modèle des Rôles & Permissions (RBAC)

La plateforme EventFlow distingue trois profils d'utilisateurs avec des prérogatives rigoureusement cloisonnées :

```mermaid
flowchart TD
    User["Utilisateur"] --> Client["Spectateur / Client"]
    User --> Organizer["Organisateur"]
    User --> Admin["Super Administrateur"]

    Client --> C1["Catalogue & Réservation sur Plan"]
    Client --> C2["Paiement Sécurisé & Idempotent"]
    Client --> C3["Consultation & Impression Billets QR"]
    Client --> C4["Historique des Commandes"]

    Organizer --> O1["CRUD Événements & Zones de Sièges"]
    Organizer --> O2["Suivi des Jauges & Taux de Remplissage"]
    Organizer --> O3["Poste Scanner de Contrôle à l'Entrée"]
    Organizer --> O4["Export CSV des Réservations"]

    Admin --> A1["Gouvernance Globale de la Plateforme"]
    Admin --> A2["Surveillance des Flux Financiers"]
    Admin --> A3["Analytics & Séries Temporelles"]
    Admin --> A4["Accès Universel d'Arbitrage"]
```

### A. Rôle Spectateur / Client (`customer`)
- **Découverte** : Consultation du catalogue public des événements avec filtres par catégorie, métropole marocaine, plage horaire et fourchette tarifaire.
- **Sélection sur Plan** : Interaction dynamique sur le plan vectoriel des salles, choix précis des rangées et numéros de siège (jusqu'à 6 places par commande).
- **Verrouillage temporaire** : Blocage exclusif des places pendant 10 minutes avec décompte visuel en temps réel.
- **Règlement sécurisé** : Paiement par carte bancaire avec clé d'idempotence et chiffrement TLS.
- **Accès aux billets** : Consultation immédiate des billets électroniques au format *Boarding Pass* avec QR code vectoriel SVG, et impression A4 / PDF.

### B. Rôle Organisateur (`organizer`)
- **Gestion des Événements** :
  - Création de spectacles avec programmation (date début, fin, ouverture des portes) et téléversement sécurisé de l'affiche officielle.
  - Définition des zones de la salle (nom, couleur, rangées, sièges par rangée, tarif unitaire en MAD).
  - Génération automatique du maillage des sièges en base de données.
  - Bascule instantanée de statut entre *Brouillon* (`draft`) et *Publié* (`published`).
- **Isolation des Données (Multi-Tenant Organisateur)** :
  - Chaque organisateur ne peut consulter, modifier ou supprimer que ses propres événements.
  - Tentative d'accès à l'événement d'un pair sanctionnée d'un refus HTTP 403.
- **Pilotage des Ventes** :
  - Dashboard opérationnel avec taux de remplissage en temps réel, places vendues vs disponibles, et recettes encaissées.
  - Graphique d'évolution des ventes sur 30 jours et comparaison d'occupation par salle.
  - Export CSV formaté pour Excel avec détails des spectateurs et des sièges.
- **Poste de Contrôle d'Accès (Scanner)** :
  - Poste d'émargement en direct pour filtrer les arrivées aux portes de la salle.
  - Détection instantanée des QR codes valides, réutilisés ou falsifiés.
  - Enregistrement horodaté de l'agent ayant validé chaque entrée.

### C. Rôle Super Administrateur (`admin`)
- **Supervision Générale** : Indicateurs macroéconomiques de la plateforme (chiffre d'affaires global, volume total de transactions, panier moyen, taux d'annulation).
- **Pilotage Analytique** : Sélecteur de période dynamique (7, 14, 30, 90 jours) pour l'analyse des tendances de vente.
- **Top Événements** : Classement en direct des 5 spectacles les plus rentables et les plus fréquentés.
- **Répartition Sectorielle** : Analyse des ventes et des billets délivrés par univers (Sports, Concerts, Théâtre, etc.).
- **Droit d'Arbitrage** : Capacité d'inspecter l'ensemble des commandes et billets émis sur la plateforme.

---

## 2. Parcours Utilisateur Détaillé

### A. Cycle de Réservation de Places
1. **Sélection de l'Événement** : Le spectateur sélectionne un événement depuis la page d'accueil ou le catalogue.
2. **Accès au Plan de Salle** : Le plan interactif SVG affiche en direct l'état des sièges :
   - *Vert* : Disponible.
   - *Ambre avec cadenas* : Bloqué temporairement par un autre spectateur.
   - *Gris barré* : Vendu ou indisponible.
   - *Indigo* : Sélectionné par l'utilisateur courant.
3. **Verrouillage Pessimiste ACID** :
   - Clic sur *"Bloquer mes places (10 min)"*.
   - Déclenchement d'une transaction SQL avec `SELECT ... FOR UPDATE` triée de façon déterministe.
   - Si un des sièges a été pris entre temps, rejet propre avec code 409 et mise à jour de la carte.
   - Si les sièges sont libres, attribution du verrou exclusif pour 10 minutes (`locked_until = now() + 10 min`).
4. **Tunnel de Récapitulatif (Checkout)** :
   - Présentation du récapitulatif détaillé : rangée, numéro, catégorie, prix unitaire, total TTC.
   - Compte à rebours dynamique haute visibilité (changement d'état visuel à 5 minutes et à 2 minutes).
   - Possibilité d'annulation immédiate qui libère les sièges pour les autres utilisateurs.

### B. Cycle de Paiement & Émission de Billetterie
1. **Écran de Paiement Sécurisé** :
   - Saisie des coordonnées de carte bancaire avec visualiseur dynamique interactif.
   - Génération d'une clé d'idempotence unique côté serveur.
2. **Exécution de la Transaction** :
   - Traitement par la passerelle de paiement active (simulateur en test, Stripe ou CMI en production).
   - Interception immédiate des clics multiples côté client et vérification de la clé d'idempotence côté serveur.
3. **Confirmation & Émission Automatique des Billets** :
   - Dès validation de la transaction :
     - La réservation passe à l'état `confirmed`.
     - Les sièges associés passent définitivement à l'état `booked`.
     - Un billet électronique est généré pour chaque siège.
     - Une signature cryptographique **HMAC-SHA256** est calculée avec la clé secrète de l'application.

---

## 3. Sécurité Cryptographique des Billets Électroniques

Chaque billet électronique généré par EventFlow est protégé contre la falsification et la duplication :

```text
Payload QR Code JSON :
{
  "uuid": "550e8400-e29b-41d4-a716-446655440000",
  "num": "TKT-2026-AB12-CD34",
  "seat": 142,
  "event": 18,
  "sig": "3a7b9c1d... (Empreinte HMAC-SHA256 sur 64 caractères hexadécimaux)"
}
```

### Mécanisme de Validation à l'Entrée :
1. L'organisateur scanne le QR code via le poste scanner.
2. Le serveur recalcule instantanément l'empreinte HMAC-SHA256 avec la clé secrète serveur :
   $$\text{Signature} = \text{hash\_hmac}('sha256', \text{uuid} \parallel \text{num} \parallel \text{seat} \parallel \text{event}, \text{APP\_KEY})$$
3. Si la signature transmise diffère de la signature calculée : rejet immédiat avec statut `INVALID_SIGNATURE`.
4. Si le billet a déjà été scanné précédemment : rejet immédiat avec statut `ALREADY_USED` et affichage de la date et de l'heure du premier passage.
5. Si le billet appartient à l'événement d'un autre organisateur : rejet immédiat avec statut `UNAUTHORIZED_ORGANIZER`.
6. Si tout est conforme : validation instantanée avec code `VALID`, marquage à `checked_in`, enregistrement de l'horodatage et de l'agent de contrôle.
