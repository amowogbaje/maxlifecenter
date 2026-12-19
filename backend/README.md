# MaxLife backend (Laravel 12)

Admin panel at `/admin` plus the public JSON API under `/api`.

## Setup

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan storage:link
```

Set in `.env`: `DB_*`, `MAIL_*`, `APP_URL`, `FRONTEND_URL`, `CORS_ALLOWED_ORIGINS`, and optionally `ADMIN_EMAIL` / `ADMIN_PASSWORD` for the first admin.

After adding new permissions to `PermissionSeeder`, run `php artisan permissions:sync` to attach them to the Super Admin role.

## One-time server setup (admin.maxlifecenter.org)

The app is deployed into `domains/admin.maxlifecenter.org/public_html/` (`APP_DIR` in `.github/workflows/backend.yml`).

1. Create `.env` in that folder from `.env.example` (production values, then `php artisan key:generate`).
2. Because the whole app sits inside `public_html`, add a root `.htaccess` there that sends requests to `public/` and blocks dotfiles such as `.env` (the deploy never overwrites `.htaccess`). Alternatively, set the subdomain's document root to `public_html/public` in hPanel.
3. Push to `main`; the workflow uploads the code, runs migrations and rebuilds the caches.

## Production checklist

- `APP_ENV=production`, `APP_DEBUG=false`
- `php artisan migrate --force` (run from the CLI/SSH; the old public `/migrate`, `/seed` and `/artisan-command` URLs were removed on purpose)
- `php artisan config:cache && php artisan route:cache && php artisan view:cache`
- Point the web root at `public/` and run `php artisan storage:link`
- Run a queue worker if you move mail sending to queues (`QUEUE_CONNECTION=database`)

## Public API

| Method | Path | Notes |
| --- | --- | --- |
| GET | `/api/blogs` | `?limit=` (max 50), `?category=slug`, `?featured=1` |
| GET | `/api/blogs/search` | `?query=` (or `?q=`) |
| GET | `/api/blogs/slugs` · `/api/categories/slugs` | for the sitemap |
| GET | `/api/blogs/{slug}` · `/api/blogs/{id}/related` | published posts only |
| GET | `/api/categories/{slug}` · `/api/categories/{slug}/posts` | 404 if unknown |
| POST | `/api/subscriptions/{id}/subscribe` | body `{name, email}`; throttled |

Unknown API routes answer with JSON `404`.

## Unsubscribe links

`GET /api/subscriptions/{id}/unsubscribe?contact_id=…` only works with a signed URL:

```php
URL::signedRoute('api.subscriptions.unsubscribe', ['subscription' => $subscription->id, 'contact_id' => $contact->id]);
```

Add that link to your campaign template if you want one-click unsubscribe.

## Tests

```bash
./vendor/bin/pest
```
