# EventFlow — Guide d'Installation & Déploiement en Production

Ce guide détaille la procédure standardisée et reproductible pour déployer la plateforme **EventFlow** sur un serveur dédié ou virtuel de production (ex: Ubuntu 22.04 / 24.04 LTS).

---

## 1. Prérequis Système & Paquets Serveur

### A. Paquets Système Nécessaires
Exécutez la mise à jour des dépôts et installez la pile logicielle recommandée :

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx mysql-server git curl unzip zip ufw certbot python3-certbot-nginx
```

### B. Installation de PHP 8.2 & Extensions Obligatoires
```bash
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
sudo apt install -y php8.2-fpm php8.2-cli php8.2-mysql php8.2-curl php8.2-mbstring \
                    php8.2-xml php8.2-bcmath php8.2-zip php8.2-intl php8.2-fileinfo
```

Vérifiez les versions installées :
```bash
php -v
mysql --version
nginx -v
```

### C. Installation de Composer
```bash
curl -sS https://getcomposer.org/installer | sudo php -- --install-dir=/usr/local/bin --filename=composer
composer --version
```

---

## 2. Configuration de la Base de Données MySQL 8

Connectez-vous au serveur MySQL et créez un utilisateur et une base de données dédiés :

```sql
sudo mysql -u root

-- Création de la base avec encodage universel UTF-8
CREATE DATABASE eventflow_prod CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Création de l'utilisateur dédié avec privilèges stricts
CREATE USER 'eventflow_user'@'localhost' IDENTIFIED BY 'VotreMotDePasseTresSecurise2026!';
GRANT ALL PRIVILEGES ON eventflow_prod.* TO 'eventflow_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

---

## 3. Déploiement de l'Application

### A. Cloner le Dépôt
Positionnez l'application dans le répertoire web standard :
```bash
sudo mkdir -p /var/www/eventflow
sudo chown -R $USER:$USER /var/www/eventflow
cd /var/www/eventflow

git clone https://github.com/votre-organisation/eventflow.git .
```

### B. Installer les Dépendances de Production
Installez les dépendances Composer sans les outils de développement :
```bash
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
```

### C. Configuration du Fichier `.env`
Copiez le modèle de production et renseignez les valeurs sensibles :
```bash
cp .env.example .env
nano .env
```

Paramètres indispensables pour la production :
```dotenv
APP_NAME="EventFlow"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://eventflow.ma

# Base de Données
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=eventflow_prod
DB_USERNAME=eventflow_user
DB_PASSWORD=VotreMotDePasseTresSecurise2026!

# Sessions & Sécurité
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

# Filesystem
FILESYSTEM_DISK=public

# Mode Paiement
PAYMENT_GATEWAY=stripe
STRIPE_KEY=pk_live_...
STRIPE_SECRET=your_stripe_secret_key
STRIPE_WEBHOOK_SECRET=whsec_...
```

### D. Clé de Chiffrement & Migrations
```bash
# Génération de la clé cryptographique de l'application
php artisan key:generate --force

# Exécution des migrations structurelles
php artisan migrate --force

# Création du lien symbolique de stockage public
php artisan storage:link
```

### E. Configuration des Permissions Unix
Assurez-vous que l'utilisateur du serveur web (`www-data`) possède les droits d'écriture nécessaires sur les dossiers de stockage et de cache :

```bash
sudo chown -R www-data:www-data /var/www/eventflow
sudo find /var/www/eventflow -type f -exec chmod 644 {} \;
sudo find /var/www/eventflow -type d -exec chmod 755 {} \;

# Permissions spécifiques sur storage et bootstrap/cache
sudo chmod -R 775 /var/www/eventflow/storage
sudo chmod -R 775 /var/www/eventflow/bootstrap/cache
```

---

## 4. Configuration du Serveur Web Nginx

Créez le bloc serveur Nginx pour EventFlow :
```bash
sudo nano /etc/nginx/sites-available/eventflow
```

Collez la configuration optimisée suivante :

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name eventflow.ma www.eventflow.ma;
    root /var/www/eventflow/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    add_header X-XSS-Protection "1; mode=block";
    add_header Referrer-Policy "strict-origin-when-cross-origin";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    # Bloquer l'accès aux fichiers cachés (.env, .git, etc.)
    location ~ /\.(?!well-known).* {
        deny all;
    }

    # Cache des ressources statiques (images, css, js)
    location ~* \.(jpg|jpeg|png|webp|svg|css|js|ico|woff2)$ {
        expires 30d;
        add_header Cache-Control "public, no-transform";
    }
}
```

Activez le site et rechargez Nginx :
```bash
sudo ln -s /etc/nginx/sites-available/eventflow /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

---

## 5. Activation du Certificat SSL Gratuit (HTTPS)

Générez et installez un certificat SSL sécurisé via Let's Encrypt :

```bash
sudo certbot --nginx -d eventflow.ma -d www.eventflow.ma
```
Sélectionnez l'option de redirection automatique de HTTP vers HTTPS.

---

## 6. Automatisation des Tâches Planifiées (Cron)

Le système de libération automatique des places temporairement réservées s'appuie sur le Scheduler de Laravel.

Éditez la table cron de l'utilisateur `www-data` :
```bash
sudo crontab -u www-data -e
```

Ajoutez la ligne suivante :
```bash
* * * * * php /var/www/eventflow/artisan schedule:run >> /dev/null 2>&1
```

---

## 7. Optimisation des Caches de Production

Avant d'ouvrir la plateforme au public, précompilez et mettez en cache les configurations, routes et vues Blade pour des performances maximales :

```bash
cd /var/www/eventflow
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

> **Astuce lors des futures mises à jour** : Exécutez `php artisan optimize:clear` avant de déployer du nouveau code, puis régénérez les caches avec les commandes ci-dessus.

---

## 8. Supervision & Santé de l'Application

- **Point de contrôle de santé (*Healthcheck*)** : L'URL `https://eventflow.ma/up` répond avec un statut HTTP 200 lorsque l'application fonctionne normalement.
- **Consultation des journaux d'erreurs** :
  ```bash
  tail -f /var/www/eventflow/storage/logs/laravel.log
  ```
- **Journaux Nginx** :
  ```bash
  tail -f /var/log/nginx/error.log
  ```
