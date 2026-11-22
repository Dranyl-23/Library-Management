# Project-wide instructions for AI coding agents

## Project identity
Build a maintainable Library Management System with separate Laravel REST API and Vue 3 frontend applications, backed by MySQL.

## Default roles
- **Administrator:** manages system configuration, accounts, catalog, inventory, circulation policies, and reports.
- **Librarian:** performs permitted catalog, member, circulation, reservation, and fine workflows.
- **Member:** browses the catalog, views their own loans/reservations/fines, and places/cancels eligible reservations.

Treat these as baseline roles. Confirm institutional policy before implementing borrowing limits, loan duration, fine rates, renewal rules, or reservation priority.

## Required working method
1. Inspect repository, runtime versions, current branches, package manifests, environment examples, existing conventions, and tests.
2. Report findings and identify unknowns.
3. Produce an architecture decision record (ADR), ERD/table specification, API contract, frontend route map, and phased plan.
4. Wait for explicit approval before making changes.
5. Implement one approved phase at a time.
6. Run targeted tests after each phase; run full checks before release.
7. Summarize changed files, commands actually run, results, known risks, and next approval needed.

## Engineering constraints
- Separate `backend/` and `frontend/` unless the owner explicitly chooses another architecture.
- Keep business rules in backend service/domain layers, not Vue components or controllers.
- Use Form Requests for validation, Policies/Gates for authorization, API Resources for response shaping, and database transactions for atomic workflows.
- Use Eloquent relationships and eager loading; avoid N+1 queries.
- Use UTC for stored timestamps where feasible and convert to the user's locale for display.
- Store monetary values as `DECIMAL`, never floating-point.
- Use foreign keys, appropriate unique constraints, indexes, and explicit delete behavior.
- Never hard-delete circulation or payment history. Use controlled status transitions or archival/soft deletion where appropriate.
- A book title and a physical copy are different entities. Availability is derived from copy status and active circulation, not a manually editable count alone.
- Enforce member ownership on all member-facing endpoints.
- Use least privilege and deny by default.
- Never put secrets in source code, frontend environment variables, logs, screenshots, or documentation.
- Do not add dependencies without explaining the need and checking compatibility.
- Do not run destructive commands or production migrations without explicit approval.

## Definition of done
A feature is done only when authorization, validation, persistence, error handling, loading/empty states, auditability where appropriate, tests, and documentation are addressed.
