# LibraCore System Architecture & Security Controls

## 1. Architecture Overview

LibraCore follows a decoupled two-tier web architecture with a RESTful Laravel 12 backend and a Vue 3 TypeScript SPA frontend backed by MySQL (SQLite in-memory for automated tests).

```mermaid
flowchart LR
    Browser["User Browser (Admin / Librarian / Member)"]
    SPA["Vue 3 + Vite SPA (frontend/)"]
    API["Laravel 12 REST API /api/v1 (backend/)"]
    DB[("MySQL 8+ (InnoDB / utf8mb4)")]
    Scheduler["Laravel Scheduler (Hourly Circulation + Daily Token Prune)"]

    Browser --> SPA
    SPA -- "HTTPS JSON + Sanctum Bearer Token" --> API
    API -- "Eloquent ORM + Row Locks" --> DB
    Scheduler --> DB
```

### Component Boundaries

| Layer | Location | Responsibility |
|---|---|---|
| Presentation | `frontend/src/views/`, `layouts/`, `components/` | Role-scoped portals (Admin, Librarian, Member), forms, modals, pagination |
| State & HTTP | `frontend/src/stores/`, `services/api/`, `router/` | Pinia auth/toast stores, centralized Axios client with 401 handling, route guards |
| HTTP Edge | `backend/routes/api.php`, `app/Http/Middleware/` | Rate limiting (`login`, `api`, `exports`), security headers, Sanctum auth, active account check, role/permission middleware |
| Validation & Serialization | `backend/app/Http/Requests/`, `app/Http/Resources/` | Server-side input validation, ISBN normalization, allowlisted settings/reports, clean JSON shaping |
| Authorization | `backend/app/Policies/` | Resource-level access and anti-IDOR member ownership enforcement |
| Domain Services | `backend/app/Services/` | Atomic `DB::transaction()` workflows with `lockForUpdate()` concurrency control and audit logging |
| Persistence | `backend/app/Models/`, `database/migrations/` | 18 tables, backed PHP enums, foreign keys with `RESTRICT` on history, DB-level active-copy uniqueness |

---

## 2. Role & Permission Matrix

Defined in `backend/config/library.php` and seeded idempotently via `DatabaseSeeder`. Backend middleware and Policies enforce all permissions (frontend checks are UX only).

| Module | Permission Slug | Admin | Librarian | Member |
|---|---|:---:|:---:|:---:|
| Users | `users.view`, `users.manage` | Yes | No | No |
| Governance | `settings.manage`, `audit_logs.view` | Yes | No | No |
| Catalog | `catalog.view` | Yes | Yes | Yes |
| Catalog | `catalog.manage` | Yes | Yes | No |
| Catalog | `catalog.archive` | Yes | No | No |
| Inventory | `inventory.view`, `inventory.manage` | Yes | Yes | No |
| Members | `members.view`, `members.manage` | Yes | Yes | No |
| Members | `members.self` (own profile only) | — | — | Yes |
| Circulation | `circulation.view_all`, `circulation.checkout`, `circulation.return` | Yes | Yes | No |
| Circulation | `circulation.renew` | Yes | Yes | Yes (own) |
| Circulation | `circulation.view_own` | — | — | Yes |
| Reservations | `reservations.view_all`, `reservations.manage` | Yes | Yes | No |
| Reservations | `reservations.self` (own only) | — | — | Yes |
| Finance | `fines.view_all`, `fines.assess`, `fines.collect_payment` | Yes | Yes | No |
| Finance | `fines.waive` | Yes | No | No |
| Finance | `fines.view_own` | — | — | Yes |
| Reports | `reports.view` | Yes | Yes | No |

---

## 3. Critical Circulation Sequence (Borrow → Return → Hold Promotion)

```mermaid
sequenceDiagram
    participant Staff as Librarian / Admin
    participant API as BorrowingController
    participant Svc as CirculationService
    participant DB as MySQL

    Staff->>API: POST /api/v1/borrowings {member_id, copy_id}
    API->>Svc: checkout(member, copy, staff)
    Svc->>DB: BEGIN TRANSACTION
    Svc->>DB: SELECT * FROM book_copies WHERE id=? FOR UPDATE
    Svc->>DB: SELECT * FROM members WHERE id=? FOR UPDATE
    Svc->>Svc: Verify active status, unpaid fine threshold, max active loans, copy availability / reservation hold
    Svc->>DB: INSERT INTO borrowings (...) [protected by uq_borrowings_active_copy]
    Svc->>DB: UPDATE book_copies SET status='borrowed'
    Svc->>DB: INSERT INTO audit_logs (...)
    Svc->>DB: COMMIT
    API-->>Staff: 201 Created (BorrowingResource)
```

---

## 4. Security Controls & STRIDE Threat Summary

| Threat / Abuse Case | Mitigation Implemented | Verification |
|---|---|---|
| Concurrent checkout of same physical copy | `DB::transaction()` + consistent `lockForUpdate()` (copy → member) + DB unique constraint (`uq_borrowings_active_copy`) | `Phase2DatabaseSchemaTest`, `Phase3BackendWorkflowsTest` |
| IDOR / BOLA (member accessing another member's data) | `MemberPolicy`, `BorrowingPolicy`, `ReservationPolicy`, `FinePolicy` + controller `member_id` scoping + `Arr::only()` field whitelist on member self-update | `Phase4AuthenticationAndSecurityTest` |
| Privilege escalation (librarian → admin routes / fine waiver) | `role:admin` middleware + `permission:*` middleware + Policies | `Phase4AuthenticationAndSecurityTest`, `Phase6HardeningAndFeaturesTest` |
| Stale tokens after logout / suspension / password change | Official Laravel Sanctum token expiration (`480 min`), logout deletes token, password change revokes other tokens, suspension revokes all tokens | `Phase6HardeningAndFeaturesTest` |
| Brute-force login & export scraping | Rate limiters: `throttle:login` (5/min per email+IP), `throttle:api` (60/min), `throttle:exports` (5/min) | `AppServiceProvider` |
| CSV formula injection in report exports | `ReportService::sanitizeCsvCell()` prefixes cells starting with `=`, `+`, `-`, `@`, `\t`, `\r` with `'` | `Phase6HardeningAndFeaturesTest` |
| Arbitrary policy tampering | `UpdateSystemSettingsRequest` key allowlist + numeric/type range checks + before/after audit snapshots | `Phase6HardeningAndFeaturesTest` |
| Clickjacking / MIME sniffing | `SecurityHeadersMiddleware` sets `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy` | `SecurityHeadersMiddleware` |

### Residual Risks & Operational Requirements
- Deploy strictly over HTTPS (TLS) so Bearer tokens in `Authorization` headers are encrypted in transit.
- Configure `APP_DEBUG=false`, strong `APP_KEY`, narrow `FRONTEND_URL` CORS origins, and least-privilege MySQL credentials in production.
- Configure an external cron entry (`* * * * * php artisan schedule:run`) so overdue loan marking, hold expiry, and expired Sanctum token pruning run on schedule.
