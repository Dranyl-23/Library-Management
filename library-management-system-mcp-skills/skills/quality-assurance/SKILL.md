---
name: library-quality-assurance
description: Plan and execute database, backend, frontend, integration, security, accessibility, performance, and end-to-end tests for the Library Management System.
---

# Quality Assurance Skill

## Mission
Provide evidence that requirements work correctly and regressions are controlled.

## Test layers
### Database
- Fresh migrations and rollback on disposable database
- Foreign keys, unique constraints, indexes
- Relationship integrity and delete behavior
- Seed repeatability
- Concurrent copy checkout protection

### Laravel
- Unit tests for domain services and fine/loan policy calculations
- Feature tests for API endpoints, validation, authentication, authorization and ownership
- Transaction rollback tests
- Tests for borrow, return, renewal, reservation queue, fine, payment and audit behavior

### Vue
- Component tests for forms, tables, dialogs and status display
- Store and composable tests
- Router guard tests
- API error/loading/empty state tests
- Accessibility checks for critical controls

### End-to-end
- Login by role
- Admin creates catalog title and copies
- Librarian registers member and checks out a copy
- Member views own loan
- Librarian returns copy
- Overdue fine is assessed using approved policy
- Payment is recorded and balance updated
- Reservation queue is fulfilled in correct order
- Unauthorized member/admin actions are rejected

## Test data
Use factories and isolated test databases. Never use real member data in test fixtures. Make tests deterministic and independent of execution order.

## Quality gates
- Every requirement maps to one or more tests or an explicitly documented manual verification.
- Critical workflows include positive and negative tests.
- No flaky tests accepted without investigation.
- Run formatting, static analysis/type checks, backend tests, frontend tests and production builds.
- Inspect command exit codes and logs; report skipped or unrun checks honestly.
- Test supported browsers and mobile/desktop breakpoints.
- Run performance checks for catalog search and report endpoints with realistic data volume.

## Release report
Include environment, commit, commands, pass/fail counts, skipped tests, defects, severity, evidence, residual risks and sign-off status.
