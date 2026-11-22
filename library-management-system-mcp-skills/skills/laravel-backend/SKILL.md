---
name: library-laravel-backend
description: Build the Laravel REST API, domain workflows, authentication, validation, authorization, persistence, and backend tests for the Library Management System.
---

# Laravel Backend Skill

## Mission
Build a secure, testable Laravel API. Inspect the installed Laravel version and official documentation before using version-specific APIs.

## Suggested backend structure
- `app/Http/Controllers/Api/V1/` — thin HTTP controllers
- `app/Http/Requests/` — request validation
- `app/Http/Resources/` — stable response serialization
- `app/Models/` — Eloquent models and relationships
- `app/Policies/` — resource authorization
- `app/Services/` or `app/Actions/` — business workflows
- `app/Enums/` — statuses and constrained domain values
- `app/Exceptions/` — domain exceptions and API mapping
- `database/migrations`, `factories`, `seeders`
- `routes/api.php` — versioned API routes

Follow Laravel conventions if the repository already uses a different coherent structure.

## API design
Use `/api/v1/...` route grouping. Return consistent JSON with resource data, pagination metadata, and predictable validation/error responses. Use correct HTTP status codes. Do not leak stack traces or internal SQL in production.

Suggested endpoint groups:
- `/auth/login`, `/auth/logout`, `/auth/me`
- `/users` (admin permissions)
- `/members`
- `/books`, `/categories`, `/authors`, `/publishers`
- `/book-copies`
- `/borrowings`, `/borrowings/{id}/return`, `/borrowings/{id}/renew`
- `/reservations`, `/reservations/{id}/cancel`
- `/fines`, `/fines/{id}/payments`
- `/reports/...`
- `/dashboard/summary`

Use pagination, filtering, sorting allowlists, and search limits. Do not accept arbitrary column names or raw SQL from clients.

## Authentication and authorization
- Use Laravel Sanctum with the appropriate SPA cookie/session or token approach for the deployment topology.
- Configure CORS, stateful domains, CSRF, cookie domain, HTTPS and session settings correctly.
- Hash passwords using Laravel's supported hashing.
- Apply throttling to login and sensitive endpoints.
- Use Policies/Gates and deny-by-default behavior.
- Check ownership for member resources on the server.
- Do not trust `role`, `user_id`, `member_id`, `fine_amount`, `copy_status`, or permissions supplied by the browser.
- Validate account status and revoke sessions/tokens when access is withdrawn.

## Business workflow services
Implement workflows as services/actions with explicit transaction boundaries:
1. Borrow: lock the copy row; verify copy is borrowable, member active, loan limit/policy, no disqualifying fine/hold; create loan; update copy status; commit.
2. Return: lock loan and copy; verify active loan; record return; calculate policy-driven overdue fine; update copy condition/status; close loan; commit.
3. Reserve: verify member eligibility and title; prevent duplicate active reservations; define queue order and expiry.
4. Fulfill reservation: lock relevant reservation/copy; honor queue policy; mark fulfilled and notify member.
5. Payment: validate payable balance server-side; record payment; update fine balance/status atomically; never trust client-calculated amount.
6. Renewal: verify policy, reservation queue, renewal count, and current loan state.

Do not assume exact loan duration, limits, or fine rates. Put approved rules in configuration/database settings with audit history.

## Validation and responses
- Use Form Requests for create/update operations.
- Use API Resources to avoid exposing password hashes, internal fields, or unrelated relationships.
- Normalize and validate identifiers.
- Use explicit response contracts and consistent error codes.
- Avoid mass assignment vulnerabilities; define `$fillable` or guarded assignment carefully.
- Use eager loading and query scopes for common filters.
- Prevent N+1 queries and unbounded exports.

## Logging and audit
Audit high-impact actions: account/role changes, catalog deletion/archival, copy status changes, borrow/return, fine waivers, payments/refunds, policy changes. Record actor, timestamp, action and relevant entity IDs. Avoid secrets and excessive personal data.

## Backend tests
Cover authentication, role/ownership authorization, validation, CRUD, transactions, duplicate active loans, return idempotency, reservation queue, fine calculations, payment balance, pagination, filtering, and error handling.

## Completion checklist
- Routes are versioned and documented.
- Controllers are thin.
- Business rules are centralized and tested.
- Policies protect every private resource.
- Transactions protect multi-record workflows.
- API resources expose only intended fields.
- Tests pass and actual command output is reviewed.
