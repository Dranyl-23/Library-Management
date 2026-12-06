# LibraCore User Guide & Known Limitations

## 1. Public View (OPAC — No Login Required)

- **Public Home (`/`):** Instant hero catalog search, live active collection counts, featured subject categories, recently added titles with covers, and institutional policy highlights.
- **Public Catalog (`/catalog`) & Book Detail (`/catalog/:id`):** Search active (non-archived) books by title, ISBN, author, category, publisher, and shelf availability. Shows privacy-safe copy statuses without internal staff notes, barcodes, or member PII, plus a **Sign In to Reserve** button (or direct reservation for signed-in members).
- **Library Policies & Hours (`/policies`):** Live institutional borrowing limits, loan durations, renewal allowances, overdue fine rate (formatted with the configured currency symbol), reservation hold hours, and reading room schedule.
- **Member Self-Registration (`/register`) & Email Verification (`/verify-email`):** Prospective members apply online, receive a signed email verification link (with resend support), and remain `pending` until reviewed and approved by a Librarian or Administrator.

---

## 2. Portal Guides by Role

### Administrator (`/admin/*`)
- **Dashboard (`/admin/dashboard`):** Live KPI metrics plus interactive 6-month circulation trend (`LineChart`) and physical inventory health (`DonutChart`) visualizations.
- **User Management (`/admin/users`):** Create and edit administrator, librarian, and member accounts. Suspending or deactivating an account immediately revokes all active API tokens.
- **Roles & Permissions (`/admin/roles`):** Interactive editable RBAC matrix covering all 31 permissions grouped by module, plus custom role creation (`+ Create Custom Role`) with safeguards preventing removal of core governance permissions from the Administrator role.
- **Book Catalog & Covers (`/admin/books`):** Create/edit titles (including `edition`, `language`, cover image uploads/removal), manage categories/authors/publishers, toggle `Include Archived Titles`, and archive or restore titles.
- **Physical Inventory (`/admin/inventory`):** Register and update individual copies by accession number, barcode, condition, and status, and print Code 39 barcode + QR matrix shelf labels (`Print Label`).
- **Member Management (`/admin/members`):** Register members, review `Pending Approval` self-registrations (with email verification indicators + Approve/Reject workflow), and open the consolidated **Member Detail Summary** (active loans, reservations, fines ledger).
- **Circulation (`/admin/circulation`):** Searchable member and copy autocomplete, barcode/accession quick-scan input, custom due-date picker, accruing overdue fine display, renewals, and returns.
- **Fines & Payments (`/admin/fines`):** Assess manual fines, record payments, download official **PDF Receipts**, void erroneous payments, and waive fines with mandatory audit remarks.
- **Acquisitions (`/admin/acquisitions`):** Review member/staff book purchase requests through `pending -> approved -> ordered -> received` (with one-click automatic catalog title creation) or `rejected`.
- **Reports & Visual Analytics (`/admin/reports`):** View circulation trend, top borrowed titles, and inventory distribution charts, and export audited **CSV**, **Excel (.XLSX)**, or **PDF** reports.
- **Audit Logs (`/admin/audit-logs`):** Filter immutable audit events across all modules and click **Inspect Diff** to examine `before_data`, `after_data`, IP address, and `user_agent`.
- **System Settings (`/admin/settings`), Notifications (`/admin/notifications`), Account & Security (`/admin/account`):** Live policy configuration (including dynamic currency symbol/code), full-page notification center, and staff password change.

### Librarian (`/librarian/*`)
- Operational access to Circulation Desk dashboard with visual charts, Book Catalog & Cover management (excluding title archival/restore), Member Registration & Pending Application Approval, Physical Inventory & Label Printing, Borrowing/Returning/Renewals, Reservations Queue, Fines & PDF Receipts (excluding waivers/voids), Purchase Requests review, Reports + CSV/XLSX/PDF exports, Notification Center, and Staff Account Security (`/librarian/account`).

### Member (`/member/*`)
- **Dashboard (`/member/dashboard`):** Personal summary of active/overdue loans, reservations ready for pickup, borrowing history count, and unpaid fine balance.
- **Browse & Search Books (`/member/books`):** Search catalog titles by title, ISBN, author, category, sort order, and availability; view book covers and copy availability; and place title reservations.
- **My Borrowings (`/member/borrowings`):** View Active & Overdue loans (including live `Est. Fine` accruing amounts) or Complete History, and renew eligible active loans.
- **My Reservations (`/member/reservations`):** Monitor queue positions, pickup hold expiry timestamps, and cancel active reservations.
- **My Fines (`/member/fines`):** Review fines, download official **PDF Receipts**, and settle remaining balances online via the provider-agnostic Online Payment Checkout (`sandbox` driver locally).
- **Purchase Requests (`/member/requests`):** Suggest new books for library acquisition and track review status.
- **Notifications (`/member/notifications`) & Profile Management (`/member/profile`):** Full-page notification history (with 60s background refresh on the topbar bell), contact details editing, and self-service password change.

---

## 3. Known Limitations & Future Enhancements

- **Multi-Branch Support:** Schema and workflows assume a single library location (`branches` and `book_copy_transfers` are intentionally excluded per scope).
- **Production Payment Gateway Driver:** LibraCore ships with a provider-agnostic `PaymentGatewayInterface` + HMAC-SHA256 signed-webhook `sandbox` driver; to charge live cards/e-wallets in production, register a live driver (e.g., PayMongo or Stripe) in `PaymentGatewayManager` and configure `PAYMENT_GATEWAY` + webhook signing secrets via environment variables.
- **SMTP Mail Delivery & Background Workers:** Verification emails, password resets, pickup holds, due-soon reminders, and acquisition updates are queued via Laravel Notifications (`database` + `mail`); configure production `MAIL_*` credentials and keep `php artisan queue:work` and `php artisan schedule:run` active.
