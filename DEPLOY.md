# Deploying MKS Fashion

This guide takes the Laravel app from Laragon to a live server. It covers shared hosting with cPanel and a VPS.

## 1. Server requirements

- PHP 8.3 or newer, with these extensions: `bcmath`, `ctype`, `curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml` and `zip`.
- MySQL 8 (or MariaDB 10.6+), with an empty database and a user for it.
- Composer 2. Node 20+ is only needed if you build assets on the server.
- The ability to point the domain at the `public/` folder. On cPanel, set the document root to `.../mks_fashion/public`.
- A cron job (step 6). The queued emails and nightly clean-up depend on it.

## 2. Build and upload

On your PC, from the project folder:

```
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

Upload the whole project except `node_modules/`, `frontend/`, `.env`, `storage/logs/*` and `tests/`. Make sure `public/build/` is included.

Using git? Clone on the server and run the same three commands there.

## 3. Environment file

Copy `.env.production.example` to `.env` on the server. Fill in the domain, the database details and SMTP, then run:

```
php artisan key:generate
```

- `APP_DEBUG` must be `false` on the live site.
- `APP_URL` must be the real `https://` address. Emails, the sitemap and links in emails are built from it.
- Behind Cloudflare or a load balancer, set `TRUSTED_PROXIES=*`.
- Use an SMTP account on your own domain (for example `orders@yourdomain`), so emails don't land in spam. Add the SPF and DKIM records your mail provider gives you.

## 4. Database and first admin

```
php artisan migrate --force
php artisan db:seed --force
php artisan mks:admin admin@yourdomain "Admin Name"
```

With `APP_ENV=production`, the seeder installs only the real store data: settings, categories, products, pricing, print services, FAQs and policy pages. The sample staff and demo orders are skipped. `mks:admin` asks for the password. Then sign in at `/admin/login` and invite the rest of the team from **Settings & staff**.

Before opening the shop, replace the placeholder content:

- **Settings:** contact details, bank account details, social links.
- **Homepage content:** testimonials.
- **Policy pages:** the text marked `[placeholder]`.
- **Pricing rules** and **Print services:** check every price.

## 5. Storage, permissions, caches

```
php artisan storage:link
php artisan optimize
```

- `storage/` and `bootstrap/cache/` must be writable by the web server. On a VPS: `chown -R www-data:www-data storage bootstrap/cache`.
- Delete `public/robots.txt`, so the generated `/robots.txt` is served. It blocks admin and checkout pages and links the sitemap.
- After each update, run `php artisan optimize` again. Use `php artisan optimize:clear` if a change doesn't show.

## 6. Cron (scheduler and email queue)

Add one cron entry, running every minute:

```
* * * * * cd /home/USER/mks_fashion && php artisan schedule:run >> /dev/null 2>&1
```

This sends the queued emails every minute. Each night it also deletes guest carts older than 30 days and expired password-reset links.

On a VPS you can run a permanent worker with Supervisor instead: `php artisan queue:work --tries=3`. In that case, remove the `queue:work` line from `routes/console.php`.

## 7. Emails the shop sends

| When | To | Controlled by |
|---|---|---|
| Order placed | Customer (with bank details for transfers) and staff | Settings → notifications → *New order* (staff copy) |
| Order status changed | Customer | The **Notify customer** tick box on the order page |
| Proof sent | Customer | Always |
| Quote request received | Customer and staff | *New quote* (staff copy) |
| Quote sent or declined | Customer | Always |
| Customer approves a proof, asks for changes, or uploads a file | Staff | *Artwork approved / changes requested* |
| Contact form message | Staff (reply goes to the customer) | Always |
| Staff invite, password reset | That person | Always |

Staff emails go to **Settings → Contact → Email**. If that is empty, they go to every active admin and manager.

To test email on Laragon, keep `MAIL_MAILER=log`. Messages are written to `storage/logs/laravel.log` once `php artisan queue:work` has processed them.

## 8. After going live

- Submit `https://yourdomain/sitemap.xml` in Google Search Console.
- Back up the database and `storage/app/private`, which holds customer artwork, at least daily.
- Updating:
  - `php artisan down`
  - upload or pull the new code
  - `composer install --no-dev -o`
  - `php artisan migrate --force`
  - `php artisan optimize`
  - `php artisan up`
