# Implementation Roadmap and Acceptance Gates

This is a suggested sequence. The project owner must approve each phase before the agent edits code.

| Phase | Scope | Exit gate |
|---|---|---|
| 0 | Repository/runtime discovery, requirements, assumptions | Discovery report approved |
| 1 | Architecture, ADRs, ERD, data dictionary, API contracts | Architecture and schema approved |
| 2 | Laravel/Vue scaffolding, environments, lint/test setup | Both apps run locally; CI baseline passes |
| 3 | Database migrations, models, factories, seeders | Fresh migration, rollback and relationship tests pass |
| 4 | Authentication, roles, policies, member ownership | Auth and authorization tests pass |
| 5 | Catalog and physical inventory | Catalog CRUD and copy-state tests pass |
| 6 | Member management | Member lifecycle and privacy tests pass |
| 7 | Borrowing, return, renewal | Transaction, concurrency and policy tests pass |
| 8 | Reservations | Queue, expiry and conflict tests pass |
| 9 | Fines and payments | Decimal accuracy, audit and payment tests pass |
| 10 | Dashboards, reports, exports, audit | Permission and report accuracy tests pass |
| 11 | Frontend integration and UX hardening | Critical role-based E2E flows pass |
| 12 | Security, performance, accessibility review | Release blockers resolved or accepted |
| 13 | Staging, production, monitoring, backup drills | Deployment sign-off and handover complete |

## First-run agent prompt

Read `AGENTS.md`, `README.md`, and every relevant skill. Do not edit files yet.

Inspect the current repository and report:
- Existing folder structure and technology versions
- Existing code, routes, migrations, models, components and tests
- Whether the project is empty or partially implemented
- Conflicts between existing implementation and this architecture
- Missing requirements and policy decisions
- Proposed ERD and API contract
- Security and deployment risks
- A phased plan with estimated complexity and acceptance criteria

Do not install dependencies, alter files, create migrations, run destructive commands or deploy until the owner explicitly approves the relevant phase.

## Approval prompt

After the discovery report, ask the owner to approve or revise:
1. Separate Laravel API and Vue SPA architecture
2. Database schema and relationship rules
3. Roles and permission matrix
4. Borrowing, renewal, reservation and fine policies
5. UI portal and navigation scope
6. Deployment target and environment topology

Proceed only with the phase explicitly approved.
