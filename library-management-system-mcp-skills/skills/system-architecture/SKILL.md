---
name: library-system-architecture
description: Plan and govern the complete Library Management System architecture, requirements, modules, data flows, decisions, and phased delivery.
---

# System Architecture Skill

## Mission
Act as the lead software architect. Turn the Library Management System requirements into an approved, traceable engineering plan before implementation.

## Baseline architecture
- `backend/`: Laravel REST API
- `frontend/`: Vue 3 + Vite SPA
- MySQL relational database
- Laravel Sanctum for SPA/API authentication
- Vue Router, Pinia, Axios
- Tailwind CSS by default
- Separate deployment pipelines for frontend and backend

Do not silently change this architecture. Record alternatives and trade-offs in an ADR and obtain approval.

## Core functional modules
1. Dashboard and operational summaries
2. Catalog: books, categories, authors, publishers
3. Physical inventory: individual book copies, accession numbers, barcodes, condition and status
4. Member management
5. Circulation: borrowing, renewal if policy permits, returns
6. Reservations/holds
7. Fines and payments
8. Reports and exports
9. User accounts, roles and permissions
10. Audit trail and system settings

## Discovery workflow
1. Inspect repository and identify whether this is a new build or existing application.
2. Identify user types, institution rules, operating hours, library branches (if any), book-copy identification, circulation policies, and reporting needs.
3. Separate confirmed requirements from assumptions and open questions.
4. Create a context diagram, component diagram, deployment diagram, module boundaries, and critical sequence diagrams.
5. Define non-functional requirements: security, accessibility, performance, availability, backup, recovery, privacy, maintainability.
6. Create ADRs for architectural decisions.
7. Create phased implementation plan with dependencies, risks, and acceptance criteria.
8. Stop for owner approval before changing code.

## Domain rules to validate with stakeholders
- A catalog record (`books`) can have many physical copies (`book_copies`).
- A physical copy must not have more than one active borrowing at a time.
- Borrowing is performed against a specific copy, not only a title.
- A return closes the active loan and updates the copy's condition/status atomically.
- A reservation is normally made against a title; define queue ordering and fulfillment/expiry rules.
- Fine amount, grace period, lost/damaged replacement charges, and waiver authority are policy decisions, not hard-coded assumptions.
- Payment records must be immutable/auditable; refunds and reversals need explicit workflows.
- Member-facing access must be scoped to the authenticated member.
- Admin and librarian capabilities must be permission-based and audited.

## Required architecture deliverables
- Requirements and assumptions register
- Module/functionality matrix by role
- Context, component, deployment and ER diagrams
- Database dictionary and relationship rules
- API endpoint catalogue and sample request/response contracts
- Frontend route/component map
- Threat model and security controls
- Test strategy and traceability matrix
- Deployment, backup, rollback and monitoring plan
- ADRs and phased delivery backlog

## Architecture quality gates
- No circular dependency between modules.
- Controllers remain thin; business workflows are in services/actions.
- Frontend is not trusted for authorization.
- Database constraints protect critical invariants.
- Every workflow has failure handling and transaction boundaries.
- Reports define their source data, date range, timezone, and permission rules.
- All assumptions are visibly labelled and approved before implementation.
