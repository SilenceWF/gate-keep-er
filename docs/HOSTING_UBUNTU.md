# Hosting on Ubuntu (nginx + PHP-FPM)

Zip on Windows, copy, unpack. No Docker, Composer or Node is needed on the server. Replace `gate.company.local` and
`user@server`.

## 1. Build and pack (Windows, PowerShell)

In the app folder (first time: also copy `.env.example` to `.env`, run `php artisan key:generate`, create an empty
`database\database.sqlite`, then `php artisan migrate` and `php artisan pack:install packs/<your-company>`):

```powershell
composer install
npm install
npm run build
```

From the folder that holds it (`C:\laragon\www`):

```powershell
tar -czf $HOME\gate-keep-er.tar.gz --exclude=node_modules --exclude=public/hot gate-keep-er
scp $HOME\gate-keep-er.tar.gz user@server:/tmp/
```

The archive holds `.env` with its keys: delete both copies once the server works.

## 2. Unpack and adjust (server)

```bash
sudo tar -xzf /tmp/gate-keep-er.tar.gz -C /var/www
cd /var/www/gate-keep-er
sudo rm -f bootstrap/cache/*.php storage/framework/views/*.php public/hot
sudo chown -R root:www-data .
sudo chown -R www-data:www-data storage bootstrap/cache database
sudo chmod -R o= .env storage database packs
sudo sed -i 's|^APP_URL=.*|APP_URL=https://gate.company.local|; s|^APP_ENV=.*|APP_ENV=production|; s|^APP_DEBUG=.*|APP_DEBUG=false|' .env
sudo sed -i '/^SESSION_SECURE_COOKIE=/d' .env && printf '\nSESSION_SECURE_COOKIE=true\n' | sudo tee -a .env
sudo -u www-data php artisan migrate --force
echo '* * * * * www-data cd /var/www/gate-keep-er && php artisan schedule:run >/dev/null 2>&1' | sudo tee /etc/cron.d/gate-keep-er
```

A local login with a demo password moves with the database: change or remove it before others can reach the server.

## 3. nginx

```bash
sudo tee /etc/nginx/sites-available/gate.company.local >/dev/null <<'NGINX'
server {
    listen 80;
    server_name gate.company.local;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl;
    server_name gate.company.local;
    root /var/www/gate-keep-er/public;
    index index.php;
    client_max_body_size 55m;

    ssl_certificate /etc/ssl/company/wildcard.crt;
    ssl_certificate_key /etc/ssl/company/wildcard.key;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php-fpm.sock;
    }

    location ~ /\.(?!well-known) {
        deny all;
    }
}
NGINX
sudo ln -sf /etc/nginx/sites-available/gate.company.local /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

## Backup

The register lives in `database/database.sqlite`; `.env` holds the key that reads stored secrets. Copy both, nightly:

```bash
sudo sqlite3 /var/www/gate-keep-er/database/database.sqlite ".backup '/var/backups/gate-keep-er.sqlite'"
```
