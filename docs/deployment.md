# Putting B2B live (cPanel)

B2B runs on its own domain with its own database. Never use the online site's folder, database or keys.

## 1. Prepare on your computer
1. Run all tests.
2. Run `composer audit` and update packages with known problems.
   Then run `composer install --no-dev --optimize-autoloader` in a copy of the project.
3. Clean the local B2B database as described in [Database](03-database.md), then export that cleaned copy.
   Never import the original `booking152_booking.sql` on the server: it holds real customer data.
4. Do not upload: `.env`, any `.sql` file, `node_modules`, `tests`, `storage/logs/*`, `public/uploads/transfer-tickets`.

## 2. Server
1. Add the B2B domain. Put the project **outside** `public_html`, for example `/home/USER/holidaykart-b2b`.
2. Set the domain's document root to `/home/USER/holidaykart-b2b/public`. Check this first: if it points to the
   project folder, `.env` can be downloaded.
3. Choose PHP 8.3 for the domain and switch on SSL with "Force HTTPS".
4. Create a new database and a new database user that can open only this database. Import the cleaned export.

## 3. Settings file
1. Copy `.env.example` to `.env` on the server, then set:

| Name | Live value |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://` + B2B domain |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | The new database |
| `SESSION_SECURE_COOKIE` | `true` |
| `LOG_STACK`, `LOG_LEVEL` | `daily`, `warning` |
| `USE_RAZORPAY_PAYMENT` | `true`. With `false` nobody pays; only for a short test |
| `SEED_ADMIN_PASSWORD` | Empty |

2. Run these in the project folder. Run `key:generate` only once, on the first setup; a new key later makes saved
   encrypted data unreadable.

```
php artisan key:generate
php artisan migrate --force
php artisan config:cache
php artisan view:cache
```

Take a database backup before `migrate`. Never run `db:seed`, `migrate:fresh`, `migrate:refresh`, `migrate:reset`
or `db:wipe` on the live site. After every change in `.env`, run `config:cache` again.

## 4. Folder permissions
- Folders 755, files 644, `.env` 600.
- PHP must be able to write in `storage`, `bootstrap/cache` and `public/uploads`. Do not use 777.
- Check that the hidden files `public/.htaccess` and `public/uploads/.htaccess` were uploaded.
- Then open one image from `public/uploads` in the browser. It must show, not give 403.

## 5. Cron jobs
Add both in cPanel > Cron Jobs, every minute (`* * * * *`). Use the PHP 8.3 path of your server.

```
cd /home/USER/holidaykart-b2b && /usr/local/bin/ea-php83 artisan schedule:run >/dev/null 2>&1
cd /home/USER/holidaykart-b2b && /usr/local/bin/ea-php83 artisan queue:work --stop-when-empty --max-time=50 >/dev/null 2>&1
```

## 6. Admin panel
1. Log in at `/admin/login` and change the password of **every** admin and staff user. They were copied from online.
   Switch off or delete users who do not need B2B.
2. Change the passwords of the copied suppliers too.
3. Enter the B2B email (SMTP) again. The copied password cannot be read with the new key.
4. Enter B2B's own Razorpay keys and switch Razorpay on. Without it no booking is confirmed and no PDF is made.
   Enter the WhatsApp keys too, and check the site name, logo and contact details.

## 7. Backups
- Daily backup of the database, `storage/app/private` and `public/uploads`.
- Keep a copy outside the server, and never inside `public`.
- Keep `.env` in a safe place. Without its `APP_KEY`, encrypted data cannot be read.
- Restore a backup once on a test copy to be sure it works.

## Checklist
- [ ] `https://DOMAIN/` opens the vendor login, and `http://` moves to `https://`
- [ ] `/.env`, `/uploads/` and any `.sql` address show "not allowed" or "not found"
- [ ] A wrong address shows our "Page not found" page, with no code or file names
- [ ] No `.sql` file on the server; no old customer bookings or documents that are not needed
- [ ] All copied admin, staff and supplier passwords changed
- [ ] Vendor sign-up, document upload, approval and login work
- [ ] PHP can open HTTPS addresses (online currency rates appear in Settings > Currency Rates)
- [ ] An unpaid booking has no PDF
- [ ] One small real payment, its booking and its PDF are correct
- [ ] Email and WhatsApp messages arrive
- [ ] Both cron jobs run; first backup is made
