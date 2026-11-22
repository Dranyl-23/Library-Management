---
name: library-technical-documentation
description: Produce and maintain project requirements, ERD, data dictionary, API documentation, setup instructions, test evidence, deployment runbooks, and user guides.
---

# Technical Documentation Skill

## Mission
Keep documentation accurate, actionable and synchronized with the implementation.

## Required documents
1. Project overview, scope and stakeholders
2. Functional/non-functional requirements
3. Role-permission matrix
4. System architecture and ADRs
5. ERD and data dictionary
6. API endpoint catalogue with examples
7. Frontend sitemap and user flows
8. Local setup guide for backend and frontend
9. Environment variable reference with no real secrets
10. Test plan, traceability matrix and test results
11. Security and privacy controls
12. Deployment and rollback runbook
13. Backup and restore procedure
14. Admin/librarian/member user guide
15. Known limitations and future enhancements

## Documentation rules
- Derive schema documentation from actual migrations and models.
- Derive API documentation from actual routes, validation and resources.
- Mark proposed, implemented, tested and deployed states distinctly.
- Include exact commands only after verifying them for the project's installed versions.
- Never publish credentials, private member information, tokens, internal host secrets or sensitive logs.
- Include diagrams in editable source form where possible (Mermaid is acceptable).
- Update docs in the same change as behavior changes.

## Final handover
Provide repository structure, setup instructions, demo account creation procedure (not production credentials), environment setup, test commands/results, deployment URL only if verified, backup/restore notes, known issues and maintenance guidance.
