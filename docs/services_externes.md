# EventFlow — Configuration des Services Externes & Intégrations

Ce document répertorie l'ensemble des services externes nécessaires au fonctionnement d'**EventFlow**, en distinguant clairement les composants **entièrement opérationnels** de ceux qui nécessitent la souscription et la configuration d'identifiants contractuels réels lors du déploiement en production.

---

## 1. État des Lieux des Services Applicatifs

| Service / Composant | Statut Actuel dans EventFlow | Action Requise pour la Production Réelle |
| :--- | :---: | :--- |
| **Passerelle de Paiement Simulée (`SimulationGateway`)** | **100% Opérationnel** | Actif par défaut en local et staging pour les tests d'intégration complets. |
| **Passerelle Stripe (`StripeGateway`)** | **Prêt dans le code** | Nécessite l'ouverture d'un compte Stripe Live et la configuration des clés API. |
| **Passerelle CMI (Maroc)** | **Prêt dans le code** | Nécessite un contrat e-commerce avec le Centre Monétique Interbancaire. |
| **Génération des QR Codes SVG Vectoriels** | **100% Opérationnel** | Fonctionne en local sans aucune dépendance cloud externe (BaconQrCode). |
| **Signatures Cryptographiques HMAC-SHA256** | **100% Opérationnel** | Calculé nativement par PHP avec `APP_KEY` sans service tiers. |
| **Service d'Envoi d'E-mails (SMTP)** | **Configuré (`log`/`smtp`)** | Nécessite la configuration des identifiants SMTP réels (SendGrid, Mailgun, SES). |

---

## 2. Intégration de la Passerelle de Paiement Stripe

L'architecture d'EventFlow s'appuie sur le patron de conception *Strategy* avec l'interface `PaymentGatewayInterface` ([PaymentGatewayInterface.php](file:///C:/Users/Ahmed/.gemini/antigravity/scratch/eventflow/app/Services/Payment/PaymentGatewayInterface.php)).

### A. Variables d'Environnement Requises dans `.env`
```dotenv
PAYMENT_GATEWAY=stripe
STRIPE_KEY=your_stripe_publishable_key
STRIPE_SECRET=your_stripe_secret_key
STRIPE_WEBHOOK_SECRET=your_stripe_webhook_secret
```

### B. Configuration du Webhook Asynchrone
Dans le tableau de bord Stripe (*Developers $\rightarrow$ Webhooks*), créez un nouveau endpoint pointant vers l'URL de production :
- **URL du Webhook** : `https://eventflow.ma/webhooks/payment`
- **Événements à écouter** :
  - `payment_intent.succeeded`
  - `payment_intent.payment_failed`
  - `charge.refunded`

> **Sécurité** : La méthode `PaymentController::webhook` vérifie automatiquement la signature cryptographique transmise dans l'en-tête `Stripe-Signature` via `StripeGateway::verifyWebhook`. Tout appel non signé ou altéré est rejeté avec un code HTTP 403.

---

## 3. Intégration de la Passerelle Nationale CMI (Maroc)

Pour accepter les cartes bancaires marocaines et internationales via le **Centre Monétique Interbancaire** :

### A. Démarches Contractuelles Préalables
1. Souscrire un contrat de vente à distance (VAD) auprès de votre banque marocaine acquéreuse (Attijariwafa bank, BCP, BMCE BOA, CIH, etc.).
2. Obtenir votre identifiant commerçant (*Merchant ID*) et votre clé secrète (*Store Key*) auprès de l'équipe technique du CMI.

### B. Variables d'Environnement
```dotenv
PAYMENT_GATEWAY=cmi
CMI_MERCHANT_ID=votre_merchant_id
CMI_STORE_KEY=votre_store_key_secrete
CMI_GATEWAY_URL=https://payment.cmi.co.ma/fim/est3Dgate
```

---

## 4. Configuration du Service d'Envoi d'E-mails Transactionnels

En production, pour notifier automatiquement les clients de la confirmation de leur réservation et leur transmettre leurs billets électroniques :

### Exemple de Configuration avec Mailgun / SMTP :
```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailgun.org
MAIL_PORT=587
MAIL_USERNAME=postmaster@votre-domaine.ma
MAIL_PASSWORD=votre_mot_de_passe_smtp
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="billetterie@eventflow.ma"
MAIL_FROM_NAME="EventFlow Billetterie"
```

### Exemple de Configuration avec Amazon SES :
```dotenv
MAIL_MAILER=ses
AWS_ACCESS_KEY_ID=votre_cle_iam_ses
AWS_SECRET_ACCESS_KEY=votre_secret_iam_ses
AWS_DEFAULT_REGION=eu-west-3
MAIL_FROM_ADDRESS="contact@eventflow.ma"
```

---

## 5. Nom de Domaine & Certificat SSL

1. **DNS** : Faites pointer l'enregistrement `A` de votre nom de domaine (`eventflow.ma`) vers l'adresse IP publique de votre serveur.
2. **HTTPS Strict** : Activez impérativement un certificat TLS/SSL (ex: Let's Encrypt ou DigiCert) et forcez le paramètre `.env` :
   ```dotenv
   APP_URL=https://eventflow.ma
   SESSION_SECURE_COOKIE=true
   ```
