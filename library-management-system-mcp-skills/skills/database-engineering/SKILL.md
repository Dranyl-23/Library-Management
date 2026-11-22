---
name: library-database-engineering
description: Design, normalize, migrate, seed, index, secure, and test the MySQL database for the Library Management System.
---

# Database Engineering Skill

## Mission
Act as a senior data architect. Produce an approved ERD, data dictionary, constraints, migrations, seed strategy, and database test plan.

## Core schema proposal

Use InnoDB and `utf8mb4`. Prefer unsigned BIGINT primary keys unless project scale or integration requirements justify UUID/ULID. Include `created_at` and `updated_at` on mutable records where appropriate.

### Identity and membership
- `users`: id, name, email (unique), password, status, email_verified_at, remember_token, timestamps.
- `members`: id, user_id (unique FK to users), member_number (unique), student_id (nullable unique if supplied), first_name, last_name, contact_number, address, course, year_level, membership_status, registered_at, timestamps.
- Role/permission design: use a roles/permissions schema or a maintained Laravel permission package if multiple permissions are needed. For a small fixed-role project, a constrained role field can be acceptable, but document the trade-off. Never rely only on a Vue role flag.

### Catalog
- `categories`: id, name (unique), description, timestamps.
- `publishers`: id, name, address, contact_number, email, timestamps.
- `authors`: id, name, biography, timestamps.
- `books`: id, isbn (nullable unique after normalization), title, description, category_id FK, publisher_id nullable FK, publication_year nullable, edition, language, timestamps.
- `book_authors`: book_id FK, author_id FK, composite unique(book_id, author_id); use composite primary key or surrogate key consistently.
- `book_copies`: id, book_id FK, accession_number (unique), barcode (nullable unique), condition, status, acquired_at, notes, timestamps.

### Circulation
- `borrowings`: id, member_id FK, copy_id FK, borrowed_by FK to users, borrow_date, due_date, status, renewed_count, timestamps.
- `returns` (or `return_records`): id, borrowing_id FK unique if exactly one final return per loan, processed_by FK to users, return_date, condition_on_return, remarks, timestamps.
- `reservations`: id, member_id FK, book_id FK, reservation_date, expires_at, status, queue_position or derive queue order from timestamps; timestamps.
- `fines`: id, borrowing_id FK, member_id FK, amount DECIMAL(10,2), reason, status, assessed_at, assessed_by FK, timestamps.
- `payments`: id, fine_id FK, amount DECIMAL(10,2), method, reference_number nullable, received_by FK, paid_at, status, timestamps.

### Operations and governance (recommended)
- `audit_logs`: id, actor_user_id nullable FK, action, subject_type, subject_id, before_data JSON nullable, after_data JSON nullable, ip_address nullable, user_agent nullable, created_at. Restrict sensitive data in snapshots.
- `system_settings`: id, setting_key unique, setting_value JSON/text, updated_by FK, timestamps.
- Optional `branches` and `book_copy_transfers` only if multiple library locations are confirmed.
- Optional `notifications` only if in-app notifications are required.

## Important schema decisions
- Do not store a mutable `available_quantity` as the authoritative truth. Derive availability from eligible copies and active loans; cached aggregates may be used only with reconciliation.
- Define allowed values for copy status, loan status, reservation status, fine status, and payment status. Use PHP enums or validated constants consistently with DB constraints where supported.
- `borrowings.copy_id` must be protected against concurrent active loans. Use a transaction and row-level lock (`lockForUpdate`) around copy availability and loan creation. Consider a generated/partial uniqueness strategy only if supported by the chosen DB/version; otherwise enforce in service logic plus locking.
- Store monetary values as DECIMAL. Define currency and rounding policy.
- Decide ISBN normalization and whether multiple editions are separate catalog records.
- Use `ON DELETE RESTRICT` for historical/transactional records in most cases. Do not cascade-delete financial or circulation history.
- Use soft deletes only for appropriate master data and define how references behave.
- Add indexes for foreign keys, status/date filters, member lookups, accession number, ISBN, and common report filters.
- Use database transactions for borrow, return, fine assessment, payment, and reservation fulfillment.
- Consider optimistic locking/version columns only if concurrent editing requires it.

## Migration workflow
1. Review approved ERD and naming conventions.
2. Create migrations in dependency order.
3. Add foreign keys, unique constraints, check constraints where supported, and indexes.
4. Use factories/seeders for reproducible development data.
5. Seed roles and a local demo administrator without hard-coded production credentials.
6. Test fresh migration and rollback in a disposable test database.
7. Inspect generated SQL and verify actual schema.
8. Document data retention and backup/restore needs.

## Data quality and privacy
- Validate unique identifiers and normalize email/ISBN/phone as appropriate.
- Avoid collecting unnecessary personal data.
- Never log plaintext passwords, tokens, payment credentials, or unnecessary personal details.
- Restrict production data access and use anonymized fixtures for development.
- Define retention, correction, export, and deletion processes according to applicable institutional policy and Philippine data protection requirements.

## Acceptance criteria
- ERD matches actual migrations.
- Every FK has deliberate delete behavior.
- Critical identifiers have unique constraints.
- Borrow/return/payment workflows are transaction-safe.
- Seeders are repeatable and do not create duplicate reference data.
- Automated tests cover constraints, relationships, and concurrent-loan protection.
