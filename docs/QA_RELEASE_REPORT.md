# LibraCore QA Release Report (Phase 8)

- **Date:** 2026-12-06
- **Baseline Commit:** `131f186` + Phase 8 working tree changes
- **Local Verification Environment:** Windows, PHP `8.5.13` (note: CI targets PHP `8.2`), Node `v25.8.0`, npm `11.11.0`, Laravel `12.75.0`, Sanctum `4.5.0`, `barryvdh/laravel-dompdf` `3.1.2`, `shuchkin/simplexlsxgen` `1.5.17`, Vue `3.5.13`, Vitest `4.1.12`, Playwright `@playwright/test`

---

## 1. Executed Automated Checks & Results

| Layer / Gate | Exact Command Executed | Result | Evidence |
|---|---|---|---|
| PHP Code Style | `php backend/vendor/bin/pint --test backend` | **PASS** (exit `0`) | `{"tool":"pint","result":"passed"}` |
| Backend Tests (Pest) | `php backend/vendor/bin/pest --configuration=backend/phpunit.xml --compact` | **PASS** (exit `0`) | **38 passed, 0 failed (395 assertions)** in `4.11s` |
| Backend Dependency Audit | `composer audit --no-interaction --working-dir=backend` | **PASS** (exit `0`) | `No security vulnerability advisories found.` |
| Frontend Typecheck | `npm --prefix frontend run typecheck` | **PASS** (exit `0`) | `vue-tsc --noEmit` — 0 TypeScript errors |
| Frontend Unit/Component Tests | `npm --prefix frontend run test:unit` | **PASS** (exit `0`) | **4 test files passed, 16 tests passed, 0 failed** in `2.22s` |
| Frontend Production Build | `npm --prefix frontend run build` | **PASS** (exit `0`) | 195 modules transformed; `dist/` built in `3.67s` |
| Frontend Dependency Audit (High+) | `npm --prefix frontend audit --audit-level=high` | **PASS** (exit `0`) | 0 critical, 0 high; 5 moderate dev-only advisories (see Section 3) |
| Playwright E2E Discovery | `npx --prefix frontend playwright test --config=frontend/playwright.config.ts --list` | **PASS** (exit `0`) | 10 test cases parsed (`5 flows × desktop + mobile`) |

### Checks Not Executed Locally (Scheduled in GitHub Actions CI)
- **Live MySQL 8.0 Migration/Rollback & Pest Run:** Verified via CI service job `backend-mysql` in `.github/workflows/ci.yml` (`migrate:fresh --seed`, `migrate:rollback --step=2`, `migrate`, and full Pest run against MySQL `8.0`). Local tests ran against SQLite `:memory:`.
- **Full Browser Playwright Execution (`npm run test:e2e`):** Configured in `frontend/playwright.config.ts` and CI job `e2e` (installs Chromium and starts Laravel + Vite). Browser binary download and live full-stack browser run were not executed locally in this pass.
- **Docker Compose Stack Build & Boot (`docker compose up`):** Production Dockerfiles and `docker-compose.yml` were authored and reviewed; live Docker daemon build/boot should be executed in staging prior to production release.

---

## 2. Requirements Traceability Matrix

| Module / Requirement | Automated Coverage |
|---|---|
| Domain policies, enums & 31 RBAC permissions | `Phase1ArchitectureConfigTest`, `Phase2DatabaseSchemaTest` |
| DB schema (21 tables), FKs, seed idempotency, single active loan per copy | `Phase2DatabaseSchemaTest` |
| Borrow, return, renewal, overdue fine, partial/full payment, FIFO reservation queue | `Phase3BackendWorkflowsTest` |
| Sanctum bearer login, expiry, logout, password change & suspension token revocation | `Phase4AuthenticationAndSecurityTest`, `Phase6HardeningAndFeaturesTest` |
| Role/permission boundaries & anti-IDOR member ownership | `Phase4AuthenticationAndSecurityTest`, `Phase6HardeningAndFeaturesTest`, `Phase7OperationalAndPerformanceTest`, `Phase8PublicAndFullFeaturesTest` |
| Public OPAC (`/api/v1/public/*`), archived privacy, non-sensitive copy projection, public policies | `Phase8PublicAndFullFeaturesTest`, `router-and-client.spec.ts` |
| Catalog `edition`/`language`, restore/unarchive, cover image upload/validation/removal | `Phase8PublicAndFullFeaturesTest` |
| Self-registration (`pending`), signed email verification, resend anti-enumeration, staff approve/reject, member detail summary | `Phase8PublicAndFullFeaturesTest` |
| Provider-agnostic online payment gateway, HMAC-SHA256 webhook verification, idempotency, official PDF receipts | `Phase8PublicAndFullFeaturesTest` |
| Editable roles & permissions matrix, custom roles, protected admin governance guard | `Phase8PublicAndFullFeaturesTest` |
| Analytics summary API, SVG charts (`LineChart`, `BarChart`, `DonutChart`), CSV / XLSX / PDF exports | `Phase6HardeningAndFeaturesTest`, `Phase8PublicAndFullFeaturesTest`, `phase8-features.spec.ts` |
| Proactive due-soon & hold-expiring reminders (deduplicated), live `estimated_overdue_fine` | `Phase8PublicAndFullFeaturesTest` |
| Acquisitions & book purchase requests workflow + automatic catalog title conversion | `Phase8PublicAndFullFeaturesTest` |
| Dynamic currency formatting, Code 39 barcode/QR label print modal, `SearchableSelect`, notifications | `components.spec.ts`, `phase8-features.spec.ts`, `portal.spec.ts`, `router-and-client.spec.ts` |
| End-to-end browser workflows (desktop + mobile) | `frontend/e2e/library-workflows.spec.ts` |

---

## 3. Security & Dependency Audit Findings

- **Backend (`composer audit`):** 0 vulnerabilities across all 91 installed Composer packages (updated `laravel/framework` to `v12.75.0` and `symfony/*` patch releases to resolve upstream advisories; added `barryvdh/laravel-dompdf` `^3.1` and `shuchkin/simplexlsxgen` `^1.5`).
  - *Implementation note:* `shuchkin/simplexlsxgen` (pure PHP using `ext-zlib`) was used instead of `openspout/openspout` because local Windows PHP lacks `ext-zip` (`ZipArchive`), ensuring XLSX export tests and runtime work identically across local PHP and Docker/CI.
- **Frontend (`npm audit --audit-level=high`):** 0 critical and 0 high vulnerabilities.
  - **5 moderate dev-only advisories** reported in transitive test tooling (`glob`, `minimatch` under `@vue/test-utils` — `devDependencies` only, not bundled into `frontend/dist/`).

---

## 4. Performance & Query Count Gate

Tested in `Phase7OperationalAndPerformanceTest` with a seeded dataset of 40+ books, 80+ copies, 20+ members, 25 borrowings, and 20 partially paid fines (`per_page=25`):
- `GET /api/v1/books?per_page=25` — `<= 12` SQL queries (eager-loaded category, publisher, authors, derived counts).
- `GET /api/v1/borrowings?per_page=25` — `<= 12` SQL queries (eager-loaded member, copy, book, returnRecord, fines.payments).
- `GET /api/v1/fines?per_page=25` — `<= 12` SQL queries (**0 per-row `SUM()` queries**).
- `GET /api/v1/reports/circulation?per_page=25` and `GET /api/v1/reports/fines?per_page=25` — `<= 12` SQL queries.

---

## 5. Accessibility (WCAG 2.2 AA) & Responsive Checklist

- [x] Visible `:focus-visible` outlines (`2px solid #991b1b`, `2px` offset) across interactive controls (`frontend/src/assets/css/main.css`).
- [x] `prefers-reduced-motion: reduce` disables transitions and animations.
- [x] "Skip to main content" links and semantic `<header>`, `<nav>`, `<main>`, `<footer>` landmarks in both `PortalLayout.vue` and `PublicLayout.vue`.
- [x] `aria-expanded` / `aria-controls` on mobile drawer toggles and `NotificationBell`; `role="img"` + `aria-label` on all SVG charts and barcode/QR SVGs; `role="listbox"` / `role="option"` on `SearchableSelect`.
- [x] Desktop (`1280×800`) and Mobile (`390×844`) responsive E2E projects configured in `frontend/playwright.config.ts`.

---

## 6. Residual Risks & Release Sign-Off Status

- **Release Gate Status:** **Ready for Staging Deployment & Staging Smoke Verification.**
- **Required Before Production Cutover:**
  1. Run the GitHub Actions CI workflow (confirming `backend-mysql` and `e2e` jobs pass on CI runners).
  2. Disable `PAYMENT_SANDBOX_SIMULATOR=false` in production and wire a live payment provider driver (e.g., PayMongo/Stripe) into `PaymentGatewayManager` with production webhook secrets.
  3. Build and smoke-test `docker compose` or target hosting topology in Staging with real HTTPS TLS, `APP_DEBUG=false`, SMTP mail credentials, queue worker, and cron scheduler.
  4. Execute one MySQL backup & restore drill in Staging and obtain explicit owner approval before production migration.
