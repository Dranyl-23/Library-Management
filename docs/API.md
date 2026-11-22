# REST API v1 Reference (`/api/v1`)

Derived directly from `backend/routes/api.php`, controllers, Form Requests, and API Resources.

- **Base URL:** `/api/v1`
- **Content Type:** `application/json` (except CSV export: `text/csv; charset=UTF-8`)
- **Authentication:** `Authorization: Bearer <sanctum-token>` on all protected routes
- **Timestamps:** ISO 8601 UTC strings
- **Pagination:** Standard Laravel Resource pagination `{ "data": [...], "links": {...}, "meta": { "current_page", "last_page", "per_page", "total" } }`
- **Error Shape:** `{ "message": "...", "error_code": "...", "errors": { "field": ["..."] } }`

---

## 1. Authentication

| Method | Endpoint | Auth / Rate Limit | Description |
|---|---|---|---|
| `POST` | `/auth/login` | Public, `throttle:login` (5/min) | Body: `{ email, password, device_name? }`. Returns `200` with `{ user, token, expires_at }`. |
| `POST` | `/auth/forgot-password` | Public, `throttle:password-reset` (3/min) | Body: `{ email }`. Queues `ResetPasswordNotification` for active accounts and always returns generic `200` (anti-enumeration). |
| `POST` | `/auth/reset-password` | Public, `throttle:password-reset` (3/min) | Body: `{ token, email, password, password_confirmation }`. Resets password, revokes all Sanctum tokens, and logs audit event; blocks suspended accounts (`403`). |
| `GET` | `/auth/me` | Authenticated + active | Returns authenticated `UserResource` (with `role.permissions` and `member`). |
| `POST` | `/auth/logout` | Authenticated + active | Revokes current Sanctum token. Returns `204`. |
| `PUT` | `/auth/password` | Authenticated + active | Body: `{ current_password, password, password_confirmation }`. Updates password and revokes other active tokens. |

## 1b. In-App Notifications

| Method | Endpoint | Access | Description |
|---|---|---|---|
| `GET` | `/notifications` | Authenticated (own only) | Returns paginated `NotificationResource` list plus `unread_count`. Supports `unread_only=1` and `per_page`. |
| `PATCH` | `/notifications/{notification}/read` | Authenticated (own only) | Marks a single notification read (`404` if not owned by authenticated user). |
| `POST` | `/notifications/read-all` | Authenticated (own only) | Marks all unread notifications for the authenticated user as read. |

## 2. Dashboard

| Method | Endpoint | Access | Description |
|---|---|---|---|
| `GET` | `/dashboard/summary` | Authenticated | Role-scoped live metrics (`member` receives personal counts/unpaid fines; `admin`/`librarian` receive system-wide catalog, inventory, member, circulation, and finance metrics). |

## 3. Catalog (Books, Categories, Authors, Publishers)

| Method | Endpoint | Permission | Query / Body Notes |
|---|---|---|---|
| `GET` | `/books` | `catalog.view` | Filters: `search`, `category_id`, `author_id`, `available_only`, `include_archived`, `sort_by` (`title`, `publication_year`, `created_at`), `sort_dir`, `per_page`. |
| `GET` | `/books/{book}` | `catalog.view` | Returns book with `category`, `publisher`, `authors`, `copies`, and derived counts. |
| `POST` | `/books` | `catalog.manage` | Normalizes `isbn` before uniqueness check. Returns `201`. |
| `PUT/PATCH` | `/books/{book}` | `catalog.manage` | Updates title metadata and syncs `author_ids`. |
| `PATCH` | `/books/{book}/archive` | `catalog.archive` (Admin) | Archives book & available copies; returns `409 BOOK_HAS_ACTIVE_CIRCULATION` if any copy is borrowed/held. |
| `GET/POST/PUT/DELETE` | `/categories`, `/authors`, `/publishers` | `catalog.view` / `catalog.manage` | Full CRUD with audit logging; deleting an in-use category or author returns `409`. |

## 4. Physical Inventory

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| `GET` | `/book-copies` | `inventory.view` | Filters: `book_id`, `status`, `condition`, `search`, `per_page`. |
| `GET` | `/book-copies/{book_copy}` | `inventory.view` | Returns `BookCopyResource`. |
| `POST` | `/book-copies` | `inventory.manage` | Registers individual physical copy (`accession_number` unique, `barcode` nullable unique). |
| `PUT/PATCH` | `/book-copies/{book_copy}` | `inventory.manage` | Blocks manual transitions to/from `borrowed` (`409`). |

## 5. Members

| Method | Endpoint | Permission / Policy | Notes |
|---|---|---|---|
| `GET` | `/members` | `members.view` | Filters: `search`, `membership_status`, `per_page`. |
| `POST` | `/members` | `members.manage` | Creates linked `users` + `members` records atomically; auto-generates secure password if omitted. |
| `GET` | `/members/{member}` | `MemberPolicy::view` | Staff or owning member only (`403` otherwise). |
| `PUT/PATCH` | `/members/{member}` | `MemberPolicy::update` | Members may only update `first_name`, `last_name`, `contact_number`, `address`, `email`. Suspending a member immediately revokes all their API tokens. |

## 6. Circulation (Borrowing, Return, Renewal)

| Method | Endpoint | Permission / Policy | Notes |
|---|---|---|---|
| `GET` | `/borrowings` | `BorrowingPolicy::viewAny` | Members automatically scoped to own loans. Filters: `member_id` (staff), `status` (`active`, `overdue`, `returned`, `lost`, or `open` for `active`+`overdue`), `overdue_only`, `per_page`. |
| `GET` | `/borrowings/{borrowing}` | `BorrowingPolicy::view` | Staff or owning member. |
| `POST` | `/borrowings` | `circulation.checkout` | Body: `{ member_id, copy_id, due_date? }`. Transactional checkout with row locking. |
| `POST` | `/borrowings/{borrowing}/return` | `circulation.return` | Body: `{ condition_on_return, remarks?, damage_or_lost_fine_amount? }`. Closes loan, assesses overdue & optional damage/lost fines, and promotes next reservation if copy is borrowable. |
| `POST` | `/borrowings/{borrowing}/renew` | `circulation.renew` + `BorrowingPolicy::renew` | Extends due date if active, not overdue, under `max_renewals`, and no competing reservations exist. |

## 7. Reservations

| Method | Endpoint | Permission / Policy | Notes |
|---|---|---|---|
| `GET` | `/reservations` | `ReservationPolicy::viewAny` | Members scoped to own reservations. Filters: `member_id` (staff), `book_id`, `status`, `per_page`. |
| `POST` | `/reservations` | `ReservationPolicy::create` | Body: `{ book_id, member_id? }`. Members cannot specify another `member_id` (`403`). Places immediate `ready_for_pickup` hold if a copy is available, else queues `pending`. |
| `POST` | `/reservations/{reservation}/cancel` | `ReservationPolicy::cancel` | Cancels active reservation, releases/reassigns held copy, and resequences queue. |
| `POST` | `/reservations/{reservation}/fulfill` | `reservations.manage` | Body: `{ copy_id? }`. Verifies `copy_id` belongs to reserved book (`422 COPY_BOOK_MISMATCH`) and converts hold into a borrowing. |

## 8. Fines & Payments

| Method | Endpoint | Permission / Policy | Notes |
|---|---|---|---|
| `GET` | `/fines` | `FinePolicy::viewAny` | Members scoped to own fines. Filters: `member_id` (staff), `status`, `per_page`. |
| `POST` | `/fines` | `fines.assess` + `FinePolicy::assess` | Body: `{ borrowing_id, amount, reason }`. Manually assesses a fine (`201`). |
| `GET` | `/fines/{fine}` | `FinePolicy::view` | Staff or owning member. |
| `POST` | `/fines/{fine}/payments` | `fines.collect_payment` | Body: `{ amount, method, reference_number? }`. Validates remaining balance server-side in integer cents; supports partial and full payments (`201`). |
| `POST` | `/payments/{payment}/void` | `fines.void_payment` (Admin) | Body: `{ void_reason }`. Marks payment `voided`, recalculates parent fine status atomically (`unpaid`/`partially_paid`/`paid`), and writes `payment.voided` audit snapshot. |
| `POST` | `/fines/{fine}/waive` | `fines.waive` (Admin) | Body: `{ waiver_remarks }`. Marks fine `waived` with audit snapshot. |

## 9. Operational Reports & CSV Exports

| Method | Endpoint | Permission / Rate Limit | Notes |
|---|---|---|---|
| `GET` | `/reports/{type}` | `reports.view` | `type` ∈ `circulation`, `overdue`, `fines`, `inventory` (`404` otherwise). Optional `from` (`YYYY-MM-DD`), `to` (`YYYY-MM-DD`, `>= from`), `per_page`. Returns paginated API Resources. |
| `GET` | `/reports/{type}/export` | `reports.view`, `throttle:exports` (5/min) | Streams formula-sanitized CSV (capped at 5,000 rows) and writes a `report.exported` audit event. |

## 10. Administrator Governance (`role:admin`)

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/roles` | Lists roles with attached permissions. |
| `GET/POST/PUT` | `/users`, `/users/{user}` | Manage accounts; suspending/deactivating immediately revokes all tokens. |
| `GET/PUT` | `/settings` | View/update allowlisted policy keys with numeric/type validation and before/after audit diffs. |
| `GET` | `/audit-logs` | Paginated `AuditLogResource` list with filters: `action`, `actor_user_id`, `search`, `from`, `to`, `per_page`. |
