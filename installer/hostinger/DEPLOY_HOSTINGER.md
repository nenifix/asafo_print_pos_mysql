# Asafo Print POS — Hostinger deployment

This archive is the web build only. It deliberately contains no `.env` file, SQLite database, customer records, sales records, payment credentials, Telegram token or AI key.

## Server requirements

- PHP 8.3 or newer with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`, `xml`, `curl` and `gd`
- MySQL 8+ or compatible MariaDB
- A domain/subdomain with its document root set to the `public` directory in this package

## First deployment

1. Extract the archive outside the public web folder, for example `asafo-pos/`.
2. Point the domain or subdomain document root to `asafo-pos/public`.
3. Create a MySQL database and user in Hostinger hPanel.
4. Copy `.env.example` to `.env` and set at least:

   ```ini
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-domain.example
   APP_FRONTEND_URL=https://your-domain.example
   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=your_database
   DB_USERNAME=your_database_user
   DB_PASSWORD=your_strong_password
   SESSION_DRIVER=database
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   ```

5. From the package folder, run:

   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate --force
   php artisan migrate --force --seed
   php artisan optimize
   ```

6. Ensure `storage/` and `bootstrap/cache/` are writable by the web-server user.
7. Change the seeded developer, admin and staff passwords immediately.

## Scheduled work

Add this cron entry in hPanel, every minute:

```bash
* * * * * php /absolute/path/to/asafo-pos/artisan schedule:run >> /dev/null 2>&1
```

The web POS works without a permanent worker. Telegram bot polling, queued SMS/email delivery, and automatic report delivery require a persistent queue/worker process, which is normally better hosted on a VPS.

## Existing data

This package does not overwrite data. To use the existing production records, import them into the Hostinger MySQL database using the approved migration/import procedure before making the site public.
