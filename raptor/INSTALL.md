# Raptor Studio 0.3.1 RC1 — fresh installation
This is a release candidate. Full source, dependency lockfiles, compiled frontend and the matched Blueprint layer are included. OS packages, Composer packages, Yarn packages and Wings require Internet access. No offline dependency claim is made. Use a fresh host/directory; never extract this over an existing panel. Existing installations use the update ZIP.

## Requirements
Ubuntu 22.04 or 24.04, PHP 8.3 CLI/FPM with bcmath, curl, gd, mbstring, PDO MySQL, openssl, sodium, XML and zip; Composer 2; MariaDB/MySQL; Redis; NGINX; cron; Python 3; curl; git; unzip. Node.js 22 and Yarn 1.22.22 are prepared by the installer for Blueprint. Install current patched packages using your supported OS repositories. PHP 8.3 on Ubuntu 22.04 requires an appropriate maintained repository. Wings additionally requires Docker-capable virtualisation. Size RAM, CPU and disk for the actual game workload.

## Ubuntu 24.04 prerequisite packages
```bash
apt-get update
apt-get install -y php8.3-cli php8.3-fpm php8.3-bcmath php8.3-curl php8.3-gd php8.3-mbstring php8.3-mysql php8.3-xml php8.3-zip composer mariadb-server redis-server nginx cron python3 curl git unzip certbot python3-certbot-nginx
systemctl enable --now mariadb redis-server nginx php8.3-fpm cron
```
For Ubuntu 22.04, first configure a maintained PHP 8.3 package repository; these instructions do not silently add a third-party PHP repository.

## Database
Create a database and dedicated user in MariaDB, using a unique password:
```sql
CREATE DATABASE panel;
CREATE USER 'raptor'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_UNIQUE_PASSWORD';
GRANT ALL PRIVILEGES ON panel.* TO 'raptor'@'127.0.0.1';
FLUSH PRIVILEGES;
```
## Install
Extract the installation ZIP and run from its directory:
```bash
bash install.sh --with-wings
```
Omit --with-wings when the panel host will not run games. Answer environment/database/mail prompts, enter the panel's HTTPS URL and create the administrator. Use Redis for cache, sessions and queues. Preserve the generated .env and APP_KEY privately; never regenerate APP_KEY on an existing installation. Panel path stays /var/www/pterodactyl for Blueprint compatibility. Wings uses /etc/raptor/config.yml separately.

## DNS, NGINX and SSL
Point the panel hostname's A record to its IPv4 address. IPv6 records are permitted when routed correctly; the setup wizard compares address families independently. Proxy modes require administrator confirmation and valid HTTPS/TLS. Do not disable certificate validation.

Copy raptor/deployment/pterodactyl.conf.example from the extracted panel into /etc/nginx/sites-available/raptor.conf and replace its example hostname with your actual panel hostname. Check its PHP socket matches PHP 8.3. The web root must be /var/www/pterodactyl/public. Enable the site:
```bash
ln -s /etc/nginx/sites-available/raptor.conf /etc/nginx/sites-enabled/raptor.conf
nginx -t && systemctl reload nginx
```
Then issue HTTPS for your real hostname:
```bash
PANEL_FQDN=panel.example.com
certbot --nginx -d "$PANEL_FQDN" --redirect
```
Install certbot and python3-certbot-nginx from the OS repository if absent. Review conflicting NGINX default sites. The installer provisions pteroq, the marketplace worker and a scheduler entry if no existing matching scheduler is found. Verify:
```bash
systemctl is-active pteroq pteroq-raptor cron redis-server
```

## Complete setup
Open Admin > Setup Wizard and validate DNS, HTTPS, certificate, database and services. Warnings for an unconfigured extra address family do not automatically block a matching configured family. Retain TLS security checks. See WINGS.md to finish node certificates/configuration, then create allocations and a disposable game server. Blueprint is integrated by the installer; do not install an unrelated framework archive over it. See BLUEPRINT.md for add-ons.

## Backup and rollback
Back up the database, .env, full panel tree, .blueprint/extensions and node configurations privately; back up game data separately. Test restoration. Never publish secrets in release archives. Use UPDATE.md for supported updates; restore matching database/files/.env together if rollback is required. Do not delete game volumes when rolling back a panel update.
