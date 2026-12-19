# MaxLife Center

Monorepo for [maxlifecenter.org](https://maxlifecenter.org).

| Folder | What it is | Stack |
| --- | --- | --- |
| [`frontend/`](frontend) | Public website (marketing pages, blog, newsletter sign-up) | React 19, Vite, Tailwind CSS 4, React Router |
| [`backend/`](backend) | Admin panel (blogs, subscription lists, messaging) and the JSON API the website reads from | Laravel 12, Blade, Editor.js |

## Quick start

```bash
# 1. API
cd backend
composer install
cp .env.example .env && php artisan key:generate
# configure DB_* and MAIL_* in .env, then:
php artisan migrate --seed       # creates permissions, Super Admin role and the first admin
php artisan storage:link
php artisan serve                # http://localhost:8000  (admin panel: /admin)

# 2. Website
cd ../frontend
cp .env.example .env             # VITE_API_BASE_URL=http://localhost:8000/api
npm ci
npm run dev                      # http://localhost:5173
```

The seeder prints a random admin password unless `ADMIN_PASSWORD` is set in `backend/.env`.

From the repo root you can also use `npm run dev:frontend`, `npm run dev:backend`, `npm run lint:frontend`, `npm run test:backend`.

## How the two halves talk

- The website calls `GET {VITE_API_BASE_URL}/blogs`, `/blogs/{slug}`, `/categories/{slug}`, … (see `backend/routes/api.php`) and `POST /subscriptions/{id}/subscribe`.
- Confirmation e-mails link to the API (`/subscriptions/verify/{token}`), which redirects to `{FRONTEND_URL}/subscription/confirmed?status=…`.
- CORS is configured in `backend/config/cors.php` (`CORS_ALLOWED_ORIGINS`).

## 404 pages

- **Website:** unknown URLs and unknown blog slugs render `frontend/src/pages/NotFound.tsx` inside the normal layout. The page is marked `noindex`.
  Note: a static SPA host answers every URL with `index.html` (HTTP 200), so the 404 is a *soft* 404. A true 404 status would need server-side rendering.
- **Backend:** `backend/resources/views/errors/404.blade.php` (plus 403, 419, 429, 500, 503). Anything under `/api/*` returns JSON (`{"message": "Not found."}`) instead.

## Deployment

Both workflows deploy over SSH (rsync) on pushes to `main`/`master`:

| Workflow | Deploys | To |
| --- | --- | --- |
| `.github/workflows/frontend.yml` | `frontend/` (built) | `maxlifecenter.org` |
| `.github/workflows/backend.yml` | `backend/` (tests, then deploy + `migrate`) | `admin.maxlifecenter.org` |

Repository **secrets**: `HOST`, `USERNAME`, `PORT`, `SSH_PRIVATE_KEY`.
Optional repository **variable**: `VITE_API_BASE_URL` (defaults to `https://admin.maxlifecenter.org/api`).
Server folders are set at the top of each workflow file (`REMOTE_DIR`, `APP_DIR`).

The backend's `.env` lives only on the server and is never overwritten. See [backend/README.md](backend/README.md) for the one-time server setup.
