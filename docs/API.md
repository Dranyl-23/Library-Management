# REST API v1 Reference (`/api/v1`)

Derived directly from `backend/routes/api.php`, controllers, Form Requests, and API Resources.

- **Base URL:** `/api/v1`
- **Content Type:** `application/json` (except report exports: `text/csv`, `application/vnd.openxmlformats-officedocument.spreadsheetml.sheet`, `application/pdf`; payment receipts: `application/pdf`; cover uploads: `multipart/form-data`)
- **Authentication:** `Authorization: Bearer <sanctum-token>` on all protected routes
- **Timestamps:** ISO 8601 UTC strings
- **Pagination:** Standard Laravel Resource pagination `{ "data": [...], "links": {...}, "meta": { "current_page", "last_page", "per_page", "total" } }`
- **Error Shape:** `{ "message": "...", "error_code": "...", "errors": { "field": ["..."] } }`

---

## 0. Public OPAC, Self-Registration & Payment Webhooks (Unauthenticated)

| Method | Endpoint | Rate Limit / Auth | Description |
|---|---|---|---|
| `GET` | `/public/books` | Public, `throttle:public` (120/min) | Paginated active catalog (`PublicBookResource`; excludes archived titles). Filters: `search`, `category_id`, `author_id`, `publisher_id`, `available_only`, `sort_by`, `sort_dir`, `per_page` (max 50). |
| `GET` | `/public/books/{book}` | Public, `throttle:public` | Active title metadata and non-sensitive physical copy status badges (`PublicBookCopyResource` omits notes, barcodes, accession numbers). Returns `404` for archived books. |
| `GET` | `/public/books/{book}/cover` | Public, `throttle:public` | Streams stored book cover image for active titles (`404` if missing or archived). |
| `GET` | `/public/categories`, `/public/authors`, `/public/publishers` | Public, `throttle:public` | Public reference filter lists (`categories` includes `active_books_count`). |
| `GET` | `/public/policies` | Public, `throttle:public` | Read-only institutional circulation policies, dynamic `currency_code`/`currency_symbol`, library hours/contact info, and public catalog stats. |
| `POST` | `/public/register` | Public, `throttle:register` (5/min) | Member self-registration. Creates `pending` user + `pending` member and sends signed `VerifyEmailNotification`. |
| `GET` | `/auth/email/verify/{id}/{hash}` | Public, relative HMAC signed URL, `throttle:password-reset` | Verifies email address (`email_verified_at`). Account stays `pending` until librarian/admin approval. |
| `POST` | `/auth/email/resend` | Public, `throttle:password-reset` | Body: `{ email }`. Anti-enumeration `200` response; resends verification link for unverified accounts. |
| `POST` | `/webhooks/payments/{driver}` | Public, HMAC-SHA256 `X-Payment-Signature`, `throttle:public` | Processes signed gateway webhooks idempotently and atomically settles `PaymentIntent` + `Fine` + `Payment`. |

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
| `GET` | `/books` | `catalog.view` | Filters: `search`, `category_id`, `author_id`, `publisher_id`, `available_only`, `include_archived` (staff only), `sort_by` (`title`, `publication_year`, `created_at`), `sort_dir`, `per_page`. |
| `GET` | `/books/{book}` | `catalog.view` | Returns book with `category`, `publisher`, `authors`, `copies` (internal copy `notes` visible to staff only), `cover_image_url`, and derived counts. Returns `404` on archived books for non-staff. |
| `POST` | `/books` | `catalog.manage` | Normalizes `isbn` before uniqueness check. Returns `201`. |
| `PUT/PATCH` | `/books/{book}` | `catalog.manage` | Updates title metadata (`edition`, `language`, etc.) and syncs `author_ids`. |
| `POST` | `/books/{book}/cover` | `catalog.manage` | Multipart `cover` upload (`jpg/jpeg/png/webp`, max 2 MB) stored on `public` disk with audit logging. |
| `DELETE` | `/books/{book}/cover` | `catalog.manage` | Removes stored cover image and writes audit event. |
| `PATCH` | `/books/{book}/archive` | `catalog.archive` (Admin) | Archives book & available copies; returns `409 BOOK_HAS_ACTIVE_CIRCULATION` if any copy is borrowed/held. |
| `PATCH` | `/books/{book}/restore` | `catalog.archive` (Admin) | Restores archived book and returns archived copies to `available` (`book.restored`). |
| `GET/POST/PUT/DELETE` | `/categories`, `/authors`, `/publishers` | `catalog.view` / `catalog.manage` | Full CRUD with audit logging; deleting an in-use category or author returns `409`. |

## 4. Physical Inventory

| Method | Endpoint | Permission | Notes |
|---|---|---|---|
| `GET` | `/book-copies` | `inventory.view` | Filters: `book_id`, `status` (including `checkoutable` for `available` + `reserved_hold`), `condition`, `search`, `per_page`. |
| `GET` | `/book-copies/{book_copy}` | `inventory.view` | Returns `BookCopyResource`. |
| `POST` | `/book-copies` | `inventory.manage` | Registers individual physical copy (`accession_number` unique, `barcode` nullable unique). |
| `PUT/PATCH` | `/book-copies/{book_copy}` | `inventory.manage` | Blocks manual transitions to/from `borrowed` (`409`). |

## 5. Members

| Method | Endpoint | Permission / Policy | Notes |
|---|---|---|---|
| `GET` | `/members` | `members.view` | Filters: `search`, `membership_status`, `per_page`. |
| `POST` | `/members` | `members.manage` | Creates linked `users` + `members` records atomically; auto-generates secure password if omitted. |
| `GET` | `/members/{member}` | `MemberPolicy::view` | Staff or owning member only (`403` otherwise). |
| `GET` | `/members/{member}/summary` | `MemberPolicy::view` | Consolidated member profile, active borrowings, recent history, reservations, fines ledger, and unpaid fines total. |
| `PUT/PATCH` | `/members/{member}` | `MemberPolicy::update` | Members may only update `first_name`, `last_name`, `contact_number`, `address`, `email`. Suspending a member immediately revokes all their API tokens. |
| `POST` | `/members/{member}/approve` | `members.manage` | Activates a `pending` self-registered member & user account, dispatches `MembershipApprovedNotification`, and logs `member.approved`. |
| `POST` | `/members/{member}/reject` | `members.manage` | Body: `{ reason? }`. Declines a `pending` application (`rejected`/`inactive`), notifies applicant, and logs `member.rejected`. |

## 6. Circulation (Borrowing, Return, Renewal)

| Method | Endpoint | Permission / Policy | Notes |
|---|---|---|---|
| `GET` | `/borrowings` | `BorrowingPolicy::viewAny` | Members automatically scoped to own loans. Filters: `member_id` (staff), `search`, `from`, `to`, `status` (`active`, `overdue`, `returned`, `lost`, or `open`), `overdue_only`, `per_page`. Each resource includes live `estimated_overdue_fine`. |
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
| `POST` | `/fines/{fine}/online-checkout` | `FinePolicy::view` | Creates a server-computed `PaymentIntent` (`201`) with `idempotency_key` support via configured payment gateway driver (`sandbox` default). |
| `POST` | `/payments/sandbox/{paymentIntent}/complete` | `FinePolicy::view` | Exercises the signed sandbox webhook pipeline when `PAYMENT_SANDBOX_SIMULATOR=true`. |
| `GET` | `/payments/{payment}/receipt` | `FinePolicy::view` | Streams downloadable official PDF payment receipt rendered via `barryvdh/laravel-dompdf`. |
| `POST` | `/payments/{payment}/void` | `fines.void_payment` (Admin) | Body: `{ void_reason }`. Marks payment `voided`, recalculates parent fine status atomically (`unpaid`/`partially_paid`/`paid`), and writes `payment.voided` audit snapshot. |
| `POST` | `/fines/{fine}/waive` | `fines.waive` (Admin) | Body: `{ waiver_remarks }`. Marks fine `waived` with audit snapshot. |

## 8b. Acquisitions & Book Purchase Requests

| Method | Endpoint | Permission / Policy | Notes |
|---|---|---|---|
| `GET` | `/purchase-requests` | `PurchaseRequestPolicy::viewAny` | Members see own requests; staff sees all. Filters: `status`, `search`, `per_page`. |
| `POST` | `/purchase-requests` | `acquisitions.request` | Submits a book purchase suggestion (`201`). |
| `GET` | `/purchase-requests/{purchase_request}` | `PurchaseRequestPolicy::view` | Staff or requester only. |
| `POST` | `/purchase-requests/{purchase_request}/approve` | `acquisitions.manage` | Approves pending request and notifies requester. |
| `POST` | `/purchase-requests/{purchase_request}/order` | `acquisitions.manage` | Marks approved/pending request as ordered with optional `estimated_price`. |
| `POST` | `/purchase-requests/{purchase_request}/receive` | `acquisitions.manage` | Marks request received; supports `create_catalog_book: true` + `category_id` to auto-create an active `Book` title. |
| `POST` | `/purchase-requests/{purchase_request}/reject` | `acquisitions.manage` | Rejects request with `review_notes` and notifies requester. |

## 9. Operational Reports, Analytics & Exports (CSV / XLSX / PDF)

| Method | Endpoint | Permission / Rate Limit | Notes |
|---|---|---|---|
| `GET` | `/reports/analytics` | `reports.view` | Returns aggregated chart datasets: `monthly_trends`, `top_borrowed_books`, `inventory_by_status`, `books_by_category`, `finance_breakdown`. |
| `GET` | `/reports/{type}` | `reports.view` | `type` ∈ `circulation`, `overdue`, `fines`, `inventory` (`404` otherwise). Optional `from` (`YYYY-MM-DD`), `to` (`YYYY-MM-DD`, `>= from`), `per_page`. Returns paginated API Resources. |
| `GET` | `/reports/{type}/export` | `reports.view`, `throttle:exports` (5/min) | Optional `format` ∈ `csv` (default), `xlsx` (OpenXML via `shuchkin/simplexlsxgen`), or `pdf` (landscape A4 via `barryvdh/laravel-dompdf`). Writes `report.exported` audit event. |

## 10. Administrator Governance (`role:admin`)

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/roles` | Lists roles with attached permissions. |
| `POST` | `/roles` | Creates a custom RBAC role (`name`, optional `slug`, `description`, `permission_ids`). |
| `PUT` | `/roles/{role}/permissions` | Updates role permission assignments with audit diff (protects core governance permissions on `admin` role). |
| `GET` | `/permissions` | Lists all 31 system permissions ordered by module and slug. |
| `GET/POST/PUT` | `/users`, `/users/{user}` | Manage accounts; suspending/deactivating immediately revokes all tokens. |
| `GET/PUT` | `/settings` | View/update allowlisted policy keys with numeric/type validation and before/after audit diffs. |
| `GET` | `/audit-logs` | Paginated `AuditLogResource` list (`before_data`, `after_data`, `user_agent`) with filters: `action`, `actor_user_id`, `search`, `from`, `to`, `per_page`. |
