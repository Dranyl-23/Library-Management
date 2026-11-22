# LibraCore User Guide & Known Limitations

## 1. Portal Guides by Role

### Administrator (`/admin/*`)
- **Dashboard:** Real-time counts of catalog titles, physical copy statuses, active/overdue loans, active reservations, outstanding fines, and collected payments.
- **User Management (`/admin/users`):** Create and edit administrator, librarian, and member accounts. Changing a user's status to `inactive` or `suspended` immediately revokes all active API tokens.
- **Roles & Permissions (`/admin/roles`):** Inspect server-enforced roles and their 26 granular permissions.
- **Book Catalog & Reference Data (`/admin/books`):** Create/edit titles (ISBNs are normalized automatically), manage categories/authors/publishers (create, edit, delete), and archive unused titles (with confirmation; blocked if copies are actively borrowed or held).
- **Physical Inventory (`/admin/inventory`):** Register and update individual book copies by accession number, barcode, physical condition, and status.
- **Member Management (`/admin/members`):** Register new members (optionally setting an initial password or leaving blank to auto-generate a secure password) and manage membership status.
- **Circulation (`/admin/circulation`), Reservations (`/admin/reservations`), Fines & Payments (`/admin/fines`):** Full operational workflows including fine waivers (`Waive` requires justification and writes an audit record).
- **Reports & Analytics (`/admin/reports`):** View date-filtered circulation, overdue, fine, and inventory reports and export sanitized CSV files from the server.
- **Audit Logs (`/admin/audit-logs`):** Filter immutable audit events by actor/search term, action, and date range.
- **System Settings (`/admin/settings`):** Configure institutional circulation and fine policies with server-side range validation and before/after audit diffs.

### Librarian (`/librarian/*`)
- Accesses the Circulation Desk dashboard, Book Catalog & Reference Data management (no title archival), Member Registration, Physical Inventory, Borrowing/Returning/Renewals, Reservations Queue (fulfill or cancel), Fines & Payments (manual fine assessment and payment collection; no waiving), and Operational Reports + CSV Export.

### Member (`/member/*`)
- **Dashboard:** Personal summary of active/overdue loans, reservations ready for pickup, borrowing history count, and unpaid fine balance.
- **Browse & Search Books (`/member/books`):** Search catalog titles by title, ISBN, author, category, or availability; inspect individual physical copy availability; and place title reservations.
- **My Borrowings (`/member/borrowings`):** View Active & Overdue loans or Complete History, and self-renew eligible active loans (subject to institutional renewal limits and reservation queue checks).
- **My Reservations (`/member/reservations`):** Monitor queue positions, pickup hold expiry timestamps, and cancel active reservations.
- **My Fines (`/member/fines`):** View assessed fines, payment receipt references, and remaining balances.
- **Profile Management (`/member/profile`):** Update personal contact details and change account password (changing password automatically signs out other devices).

---

## 2. Known Limitations & Future Enhancements

- **Multi-Branch Support:** Schema and workflows currently assume a single library location (`branches` and `book_copy_transfers` are intentionally omitted per scope).
- **SMTP Mail Delivery in Production:** Password reset links, reservation pickup readiness alerts, and overdue reminders are queued via Laravel Notifications (`database` + `mail`); configure a production SMTP or transactional mail provider (`MAIL_*`) and ensure the queue worker (`php artisan queue:work`) and scheduler (`php artisan schedule:run`) are active.
- **External Payment Gateways:** Online/card payments are recorded manually by staff with receipt reference numbers rather than processed through a live third-party payment gateway webhook.
