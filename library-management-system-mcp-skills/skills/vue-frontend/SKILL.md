---
name: library-vue-frontend
description: Build the Vue 3 frontend application, route architecture, state management, API services, forms, dashboards, and accessible responsive interfaces.
---

# Vue Frontend Skill

## Mission
Build a maintainable Vue 3 SPA that consumes the Laravel API. Inspect existing conventions and installed versions before adding packages.

## Suggested structure
- `src/app/` — app bootstrap and global providers
- `src/assets/` — styles and static assets
- `src/components/ui/` — reusable primitives
- `src/components/shared/` — tables, search, pagination, dialogs
- `src/layouts/` — AdminLayout, LibrarianLayout, MemberLayout, AuthLayout
- `src/modules/<module>/` — module components, composables, API and types
- `src/pages/` or `src/views/` — route-level pages
- `src/router/` — routes and navigation guards
- `src/services/api/` — Axios client and API modules
- `src/stores/` — Pinia stores
- `src/composables/` — reusable Vue composables

## Required portal experiences
### Administrator
Dashboard, users/roles, catalog, copies/inventory, members, circulation overview, fines/payments, reports, settings, audit logs.

### Librarian
Dashboard, catalog search, member registration, copy management, checkout, returns, renewals if allowed, reservations, fine/payment processing, operational reports.

### Member
Catalog discovery, book details and availability, own active loans, borrowing history, own reservations, own fines/payment status, profile.

Only render navigation permitted for the role, but remember backend authorization is authoritative.

## Frontend engineering rules
- Use Vue 3 Composition API and `<script setup>` where consistent with project conventions.
- Use Vue Router for navigation and route-level lazy loading.
- Use Pinia only for shared application state; keep local UI state local.
- Use one configured Axios client. Handle authentication, CSRF, timeouts, and standardized errors.
- Never store passwords or sensitive secrets in browser storage.
- Avoid storing long-lived bearer tokens in localStorage for a cookie-based Sanctum SPA.
- Do not duplicate backend business rules as the source of truth.
- Use typed/centralized API service functions and consistent response types.
- Use server-side pagination, sorting and filtering for large datasets.
- Debounce search and cancel stale requests where appropriate.
- Handle loading, empty, error, success, offline and permission-denied states.
- Use reusable form controls, validation messages, confirmation dialogs and toast feedback.
- Prevent double-submit and show pending state for transactional actions.
- Ensure keyboard navigation, visible focus, semantic labels, contrast, and responsive layouts.
- Do not use fake hard-coded statistics in production pages; use API data and clear skeleton/empty states.

## Route guard rules
- Wait for auth/session initialization before resolving protected routes.
- Redirect unauthenticated users to login.
- Redirect unauthorized users to a safe permitted page.
- Treat guards as UX only; API must independently enforce permissions.
- Handle expired sessions and logout cleanly.

## UI acceptance criteria
- Responsive on mobile, tablet and desktop.
- Consistent design tokens and reusable components.
- Tables support pagination, search, sorting and empty states.
- Forms show field-level server validation.
- Destructive actions require confirmation and appropriate permission.
- No console errors, broken routes, or inaccessible controls.
- Critical flows tested with component and E2E tests.
