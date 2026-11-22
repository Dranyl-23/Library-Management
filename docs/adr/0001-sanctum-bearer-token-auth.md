# ADR 0001: Official Laravel Sanctum in Stateless Bearer Token Mode

- **Status:** Accepted (Phase 6)
- **Date:** 2026-11-22
- **Scope:** `backend/` Laravel 12 API and `frontend/` Vue 3 SPA

## Context

LibraCore is structured as two independently deployable applications:
- `backend/`: Laravel 12 REST API (`/api/v1`)
- `frontend/`: Vue 3 + Vite SPA

In Phases 2–5, authentication used a custom `Auth::viaRequest('sanctum', ...)` closure and custom `App\Models\PersonalAccessToken` model while also partially calling `Auth::guard('web')->login()` and enabling Axios `withCredentials` + `withXSRFToken`. Mixing cookie-session authentication with bearer tokens creates ambiguity around CSRF handling, session invalidation, and cross-origin deployments.

## Decision

1. Install the official `laravel/sanctum` (`^4.5`) package and replace the custom guard/model with `Laravel\Sanctum\HasApiTokens` and `Laravel\Sanctum\PersonalAccessToken`.
2. Standardize strictly on **Stateless Personal Access Token (Bearer) Mode**:
   - `config/sanctum.php`: `stateful => []`, `guard => []`, `routes => false`, `expiration => env('SANCTUM_TOKEN_EXPIRATION', 480)` (8 hours), `token_prefix => env('SANCTUM_TOKEN_PREFIX', 'lc_')`.
   - `config/cors.php`: `paths => ['api/*']`, `supports_credentials => false`, explicit `allowed_origins`, `allowed_methods`, and `allowed_headers`.
   - `frontend/src/services/api/client.ts`: sends `Authorization: Bearer <token>` stored in `sessionStorage` (cleared on tab close, logout, or 401), never `localStorage`.
   - Proactive token revocation:
     - `POST /api/v1/auth/logout` revokes the current token.
     - `PUT /api/v1/auth/password` revokes all other active tokens for the user.
     - Suspending or deactivating a user (`PUT /api/v1/users/{id}`) or member (`PATCH /api/v1/members/{id}`) immediately deletes all tokens for that user.
     - Daily scheduled command `sanctum:prune-expired --hours=24` removes expired token rows.

## Trade-offs & Mitigations

- **Benefit:** Works reliably when `frontend/` and `backend/` are deployed on separate domains/subdomains (e.g., static CDN + API server) without third-party cookie restrictions or CSRF cookie bootstrapping issues.
- **Risk:** Bearer tokens stored in `sessionStorage` are readable by JavaScript in the same origin if XSS occurs.
- **Mitigations:** Vue template escaping (no untrusted `v-html`), strict `SecurityHeadersMiddleware` (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`), short 8-hour token TTL (`SANCTUM_TOKEN_EXPIRATION`), `sessionStorage` instead of `localStorage`, and immediate server-side revocation on logout/suspension/password change.
- **Alternative (First-Party Same-Site Cookie Auth):** If future deployments guarantee shared top-level domain hosting, migrating to Sanctum SPA cookie mode requires enabling `stateful` domains, `routes => true`, `guard => ['web']`, `supports_credentials => true`, and calling `/sanctum/csrf-cookie` before login.
