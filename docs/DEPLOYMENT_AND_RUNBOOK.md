# Setup, Deployment, Backup & Rollback Runbook

## 1. Local Development Setup

### Prerequisites
- PHP `>= 8.2` with `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `xml`, `ctype`, `bcmath`
- Composer `2.x`
- Node.js `>= 20` and npm
- MySQL `8.0+` (or SQLite for quick testing)

### Backend (`backend/`)
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
# Configure DB_* values in .env for your local MySQL database
php artisan migrate
php artisan db:seed --class=CoreSetupSeeder
php artisan library:create-admin
php artisan serve --port=8000
```

> **Optional Demo Seed:** For automated tests or a local demo sandbox with sample books and accounts, you can run `php artisan db:seed` (`DatabaseSeeder`). Never run `DatabaseSeeder` in staging or production — use `CoreSetupSeeder` + `php artisan library:create-admin` instead, then create Librarian and Member accounts from the Admin Portal (`/admin/users` and `/admin/members`).

### Frontend (`frontend/`)
```bash
cd frontend
npm ci
cp .env.example .env
npm run dev
```
Open `http://localhost:5173`. Sign in with the Administrator account created via `php artisan library:create-admin`, then create Librarian and Member accounts from `/admin/users` and `/admin/members`.

---

## 2. Environment Variables Reference

### Backend (`backend/.env`)
| Variable | Purpose | Production Guidance |
|---|---|---|
| `APP_ENV` | Runtime environment | `production` |
| `APP_DEBUG` | Error verbosity | `false` (never `true` in production) |
| `APP_KEY` | Encryption key | Unique 32-byte key; do not regenerate casually on live systems |
| `APP_URL` | Backend base URL | `https://api.example.edu` |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL credentials | Dedicated least-privilege DB user (no `SUPER`/`DROP DATABASE`) |
| `FRONTEND_URL` | Allowed CORS origins (comma-separated) | `https://library.example.edu` (no `*`) |
| `SANCTUM_TOKEN_EXPIRATION` | Token lifetime in minutes | `480` (8 hours) or shorter per institutional policy |
| `SANCTUM_TOKEN_PREFIX` | Token prefix for secret scanners | `lc_` |
| `PAYMENT_GATEWAY` | Active online payment gateway driver | `sandbox` for dev/staging; plug in live driver for production |
| `PAYMENT_SANDBOX_WEBHOOK_SECRET` | HMAC-SHA256 webhook verification secret | Strong random 32+ char secret (never commit) |
| `PAYMENT_SANDBOX_SIMULATOR` | Enable in-app sandbox payment simulator button | `true` in dev/staging, `false` in production |
| `LOG_CHANNEL` / `LOG_LEVEL` | Logging sink & severity | `daily` / `warning` or `info` |

### Frontend (`frontend/.env`)
| Variable | Purpose | Example |
|---|---|---|
| `VITE_API_BASE_URL` | Public backend API v1 URL | `https://api.example.edu/api/v1` |

Never place secrets, database credentials, or private tokens in `VITE_*` variables.

---

## 3. Verification & CI Commands

GitHub Actions (`.github/workflows/ci.yml`) runs these checks automatically on pushes and pull requests to `main`:

```bash
# Backend
cd backend
composer audit --no-interaction
vendor/bin/pint --test
php artisan test --compact

# Frontend
cd frontend
npm audit --audit-level=high
npm run typecheck
npm run test:unit
npm run build
```

---

## 4. Containerized Deployment (Docker Compose)

Production-ready multi-stage Dockerfiles (`backend/Dockerfile`, `frontend/Dockerfile`) and `docker-compose.yml` package the full topology (MySQL 8.4, PHP-FPM API, Nginx API gateway, Laravel queue worker, Laravel scheduler, and Nginx SPA frontend):

```bash
# Generate a strong APP_KEY and export environment variables (never commit secrets)
export APP_KEY="base64:$(openssl rand -base64 32)"
export DB_PASSWORD="<strong-db-password>"
export MYSQL_ROOT_PASSWORD="<strong-root-password>"

docker compose up -d --build
docker compose exec backend php artisan migrate --force
```

- Frontend SPA: `http://localhost:8080` (Nginx proxies `/api/*` to `api-nginx:8000` and serves SPA history fallback).
- Backend API Health: `http://localhost:8000/up`.

---

## 5. Production Deployment Checklist

### Backend (Laravel API)
1. Deploy over HTTPS behind a reverse proxy or Laravel Cloud with trusted proxy configuration.
2. Run build optimizations:
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
3. Take a verified database backup before running reviewed migrations:
   ```bash
   php artisan migrate --force
   ```
4. Configure cron for the Laravel Scheduler (required for overdue marking, hold expiration, and expired Sanctum token pruning):
   ```cron
   * * * * * cd /path/to/backend && php artisan schedule:run >> /dev/null 2>&1
   ```
5. Verify health endpoint `GET /up` returns `200 OK` and verify `POST /api/v1/auth/login` + `GET /api/v1/dashboard/summary` against staging before production cutover.

### Frontend (Vue 3 SPA)
1. Build with production `VITE_API_BASE_URL`:
   ```bash
   npm ci && npm run build
   ```
2. Serve `frontend/dist/` from static hosting/CDN with SPA history fallback to `/index.html`:
   - Static hosts (Netlify / Cloudflare Pages): `frontend/public/_redirects` is included (`/* /index.html 200`).
   - Nginx example: `try_files $uri $uri/ /index.html;`
3. Verify CORS headers and confirm `LoginView` authenticates cleanly against your API URL.

---

## 5. Backup, Restore Drill & Rollback Procedures

### Automated MySQL Backup
Run daily encrypted backups stored off-host with least-privilege read/dump credentials:
```bash
mysqldump --single-transaction --routines --triggers --hex-blob \
  -h "$DB_HOST" -u "$DB_BACKUP_USER" -p "$DB_DATABASE" \
  | gzip -9 > "libracore-${DB_DATABASE}-$(date -u +%Y%m%dT%H%M%SZ).sql.gz"
```
Encrypt backups at rest (KMS/GPG) and retain daily (14d), weekly (8w), and monthly (12m) snapshots per institutional policy.

### Restore Drill (Staging / Disposable DB Only)
Schedule periodic restore drills to verify backup integrity:
```bash
gunzip -c libracore-backup.sql.gz | mysql -h "$STAGING_DB_HOST" -u "$STAGING_DB_USER" -p "$STAGING_DB_NAME"
php artisan migrate:status
```
Verify row counts across `books`, `book_copies`, `members`, `borrowings`, `fines`, `payments`, and `audit_logs`.

### Application Rollback & Incident Readiness
1. **Application-only defect:** Redeploy the previous known-good Git commit/release artifact for `backend/` and/or `frontend/` and clear Laravel config/route caches.
2. **Schema-incompatible release:** Do **not** blindly run `php artisan migrate:rollback` against production data without reviewing data-loss risk. Prefer forward-fix migrations or restore the pre-release database snapshot during a maintenance window.
3. **Suspected token compromise:** Truncate `personal_access_tokens` (forces all users to re-authenticate), rotate `APP_KEY` and DB credentials if compromised, and preserve `audit_logs` and server access logs for incident investigation.
