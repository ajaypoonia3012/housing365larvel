# Deploying Housing365 to AWS EC2 (Ubuntu 24.04 LTS)

## 1. Launch EC2 Instance & Security Group
1. Launch an **Ubuntu 24.04 LTS** EC2 instance (`t3.small` or `t3.medium` recommended).
2. Download your `.pem` key pair (e.g. `housing365-ec2.pem`).
3. In the EC2 Security Group **Inbound rules**, allow:
   - **SSH (22)** from **My IP**
   - **HTTP (80)** from `0.0.0.0/0`
   - **HTTPS (443)** from `0.0.0.0/0`
4. Point your domain DNS `A` record(s) (and optional `cms.`, `crm.`, `portal.` subdomains) to your EC2 Elastic IP / Public IPv4.

## 2. Server Setup on EC2 (First Time Only)
Connect via SSH:
```bash
chmod 400 housing365-ec2.pem
ssh -i housing365-ec2.pem ubuntu@YOUR_EC2_PUBLIC_IP
```

Install Nginx, PHP 8.3 + extensions, Composer, Node.js 20 LTS, Git, and Supervisor:
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx git unzip curl supervisor certbot python3-certbot-nginx \
  php8.3-fpm php8.3-cli php8.3-common php8.3-mbstring php8.3-xml php8.3-bcmath \
  php8.3-curl php8.3-zip php8.3-intl php8.3-gd php8.3-sqlite3 php8.3-mysql php8.3-pgsql

# Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Node.js 20 LTS
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs
```

## 3. Clone Repository & Configure `.env`
```bash
sudo mkdir -p /var/www/housing365
sudo chown -R ubuntu:www-data /var/www/housing365
git clone https://github.com/ajaypoonia3012/housing365larvel.git /var/www/housing365
cd /var/www/housing365

cp .env.example .env
nano .env
```

Set at minimum in `.env`:
```env
APP_NAME="Housing365"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://housing365.ca

# Optional subdomain routing (leave blank for /admin, /crm, /portal paths)
APP_WEBSITE_DOMAIN=
APP_CMS_DOMAIN=
APP_CRM_DOMAIN=
APP_PORTAL_DOMAIN=

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=housing365
DB_USERNAME=housing365_user
DB_PASSWORD=STRONG_DB_PASSWORD

QUEUE_CONNECTION=database
SESSION_DRIVER=database
```
*(If starting with SQLite on a single EC2 instance instead of MySQL/RDS, set `DB_CONNECTION=sqlite` and run `touch database/database.sqlite`.)*

Install dependencies, build assets, generate key, migrate, and set permissions:
```bash
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
npm ci && npm run build
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force   # First deploy only on an empty DB
php artisan storage:link
php artisan filament:assets
php artisan filament:optimize
php artisan optimize

sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

## 4. Configure Nginx & HTTPS (Let's Encrypt)
```bash
sudo cp /var/www/housing365/deploy/nginx-housing365.conf.example /etc/nginx/sites-available/housing365
# Edit server_name to match your domain/IP:
sudo nano /etc/nginx/sites-available/housing365

sudo ln -sf /etc/nginx/sites-available/housing365 /etc/nginx/sites-enabled/housing365
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx

# Optional HTTPS once DNS points to EC2:
sudo certbot --nginx -d housing365.ca -d www.housing365.ca
```

## 5. Enable Queue Worker (LinkedIn Auto-Post, Emails & PDFs) & Scheduler
Create `/etc/supervisor/conf.d/housing365-worker.conf`:
```ini
[program:housing365-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/housing365/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/housing365/storage/logs/worker.log
```
Reload Supervisor and add Laravel Scheduler cron:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start housing365-worker:*

(sudo crontab -u www-data -l 2>/dev/null; echo "* * * * * cd /var/www/housing365 && php artisan schedule:run >> /dev/null 2>&1") | sudo crontab -u www-data -
```

## 6. Future Updates (One-Command Deploy on EC2)
```bash
cd /var/www/housing365 && sudo -u www-data bash deploy/ec2-deploy.sh
```
*(Or grant deploy user git access and run `bash deploy/ec2-deploy.sh` then re-verify `storage/` permissions.)*
