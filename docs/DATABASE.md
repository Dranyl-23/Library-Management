# Database Schema, ERD & Data Dictionary

Derived directly from `backend/database/migrations/` (21 domain, auth, payment, acquisition, and governance tables). Target production engine: **MySQL 8+ (InnoDB, `utf8mb4_unicode_ci`)**.

## 1. Entity Relationship Diagram

```mermaid
erDiagram
    roles ||--o{ users : "assigned_to"
    roles }o--o{ permissions : "permission_role"
    users ||--o| members : "profile"
    users ||--o{ audit_logs : "actor"
    users ||--o{ system_settings : "updated_by"

    categories ||--o{ books : "categorizes"
    publishers ||--o{ books : "publishes"
    books }o--o{ authors : "book_authors"
    books ||--o{ book_copies : "physical_copies"
    books ||--o{ reservations : "reserved_title"

    members ||--o{ borrowings : "borrows"
    book_copies ||--o{ borrowings : "loaned_copy"
    borrowings ||--o| returns : "closed_by"
    borrowings ||--o{ fines : "incurs"
    members ||--o{ fines : "owes"
    fines ||--o{ payments : "settled_by"
    fines ||--o{ payment_intents : "online_checkout"
    users ||--o{ purchase_requests : "requests"
    books ||--o{ purchase_requests : "created_from"
    members ||--o{ reservations : "places"
    book_copies ||--o{ reservations : "fulfilled_copy"
```

## 2. Data Dictionary

### Identity, RBAC & Auth
| Table | Key Columns | Constraints & Delete Rules |
|---|---|---|
| `roles` | `id`, `name` (unique), `slug` (unique), `description` | Parent of `users` (`RESTRICT`) and `permission_role` (`CASCADE`) |
| `permissions` | `id`, `name` (unique), `slug` (unique), `module` (idx) | Linked via `permission_role` composite PK `(role_id, permission_id)` |
| `users` | `id`, `role_id`, `name`, `email` (unique), `status` (idx), `email_verified_at`, `password`, `remember_token` | `role_id` FK `RESTRICT` |
| `personal_access_tokens` | `id`, `tokenable_type`, `tokenable_id`, `name`, `token` (64, unique), `abilities`, `last_used_at`, `expires_at` (idx) | Managed by official `laravel/sanctum` |
| `members` | `id`, `user_id` (unique), `member_number` (unique), `student_id` (nullable unique), `first_name`, `last_name`, `contact_number`, `address`, `course`, `year_level`, `membership_status` (idx), `registered_at` | `user_id` FK `RESTRICT`; composite index `(last_name, first_name)` |

### Catalog & Physical Inventory
| Table | Key Columns | Constraints & Delete Rules |
|---|---|---|
| `categories` | `id`, `name` (unique), `description` | Referenced by `books.category_id` (`RESTRICT`) |
| `publishers` | `id`, `name` (idx), `address`, `contact_number`, `email` | Referenced by `books.publisher_id` (`SET NULL`) |
| `authors` | `id`, `name` (idx), `biography` | Referenced by `book_authors.author_id` (`RESTRICT`) |
| `books` | `id`, `isbn` (nullable unique, normalized), `title` (idx), `description`, `category_id`, `publisher_id`, `publication_year`, `edition`, `language`, `cover_image_path` (nullable), `archived_at` (idx) | MySQL/MariaDB full-text index `ft_books_title_desc(title, description)`. No mutable available count column; availability is derived from `book_copies`. |
| `book_authors` | `id`, `book_id`, `author_id` | Unique `(book_id, author_id)`; `book_id` `CASCADE`, `author_id` `RESTRICT` |
| `book_copies` | `id`, `book_id`, `accession_number` (unique), `barcode` (nullable unique), `condition`, `status`, `acquired_at`, `notes` | `book_id` FK `RESTRICT`; composite index `(book_id, status)` |

### Circulation, Reservations & Finance
| Table | Key Columns | Constraints & Delete Rules |
|---|---|---|
| `borrowings` | `id`, `member_id`, `copy_id`, `borrowed_by`, `borrow_date`, `due_date`, `status`, `renewed_count`, `due_soon_reminded_at` | All FKs `RESTRICT`. **Single active loan invariant:** MySQL/MariaDB virtual column `active_copy_id` unique (`uq_borrowings_active_copy`), SQLite partial unique index on `copy_id WHERE status IN ('active', 'overdue')`. Indexes: `(member_id, status)`, `(copy_id, status)`, `(status, due_date)`. |
| `returns` | `id`, `borrowing_id` (unique), `processed_by`, `return_date` (idx), `condition_on_return`, `remarks` | All FKs `RESTRICT`; unique `borrowing_id` guarantees return idempotency |
| `reservations` | `id`, `member_id`, `book_id`, `fulfilled_copy_id` (nullable), `reservation_date`, `expires_at`, `status`, `queue_position`, `expiry_reminded_at` | `member_id`/`book_id` `RESTRICT`, `fulfilled_copy_id` `SET NULL`; indexes `(book_id, status, queue_position, reservation_date)` and `(member_id, status)` |
| `fines` | `id`, `borrowing_id`, `member_id`, `amount` `DECIMAL(10,2)`, `reason`, `status`, `assessed_at`, `assessed_by`, `waiver_remarks` | All FKs `RESTRICT`; indexes `(member_id, status)` and `(borrowing_id)` |
| `payments` | `id`, `fine_id`, `amount` `DECIMAL(10,2)`, `method`, `reference_number` (nullable unique), `received_by`, `paid_at` (idx), `status`, `voided_at`, `voided_by`, `void_reason` | All FKs `RESTRICT` (`voided_by` `SET NULL`); immutable financial ledger with audited void/reversal metadata |
| `payment_intents` | `id`, `fine_id`, `member_id`, `initiated_by`, `driver`, `external_reference` (unique), `idempotency_key` (unique), `amount` `DECIMAL(10,2)`, `currency`, `status`, `checkout_url`, `metadata` (JSON), `payment_id`, `completed_at` | Provider-agnostic online checkout sessions linked to `fines` and settled `payments` |
| `purchase_requests` | `id`, `requested_by_user_id`, `member_id` (nullable), `title`, `author`, `isbn`, `publisher`, `publication_year`, `estimated_price` `DECIMAL(10,2)`, `justification`, `status`, `reviewed_by`, `review_notes`, `reviewed_at`, `created_book_id` | Book acquisition workflow linking requester, reviewer, and optionally auto-created `books` record |

### Operations & Governance
| Table | Key Columns | Constraints & Delete Rules |
|---|---|---|
| `audit_logs` | `id`, `actor_user_id` (nullable), `action` (idx), `subject_type`, `subject_id`, `before_data` (JSON), `after_data` (JSON), `ip_address`, `user_agent`, `created_at` | Append-only (`UPDATED_AT = null`); `actor_user_id` `SET NULL`; indexes `(subject_type, subject_id)` and `(actor_user_id, created_at)` |
| `system_settings` | `id`, `setting_key` (unique), `setting_value` (JSON), `description`, `updated_by` | `updated_by` `SET NULL`; stores live overrides for `config/library.php` policies |
| `notifications` | `id` (UUID PK), `type`, `notifiable_type`, `notifiable_id`, `data`, `read_at`, `created_at`, `updated_at` | Composite index `(notifiable_type, notifiable_id, read_at)` for fast unread counts |

## 3. Enumerated Values

- `users.status`: `active`, `pending`, `inactive`, `suspended`
- `members.membership_status`: `active`, `pending`, `inactive`, `suspended`, `expired`, `rejected`
- `book_copies.condition`: `new`, `good`, `fair`, `damaged`, `lost`
- `book_copies.status`: `available`, `borrowed`, `reserved_hold`, `maintenance`, `lost`, `archived`
- `borrowings.status`: `active`, `returned`, `overdue`, `lost`
- `reservations.status`: `pending`, `ready_for_pickup`, `fulfilled`, `cancelled`, `expired`
- `fines.reason`: `overdue`, `damaged`, `lost`
- `fines.status`: `unpaid`, `partially_paid`, `paid`, `waived`
- `payments.method`: `cash`, `card`, `online`, `bank_transfer`
- `payments.status`: `completed`, `voided`
- `payment_intents.status`: `pending`, `completed`, `failed`, `expired`
- `purchase_requests.status`: `pending`, `approved`, `ordered`, `received`, `rejected`
