---
name: library-application-security
description: Threat-model and secure the Laravel and Vue Library Management System across authentication, authorization, data handling, APIs, infrastructure, and operations.
---

# Application Security Skill

## Mission
Apply defense in depth and verify controls with tests. Security must be designed into every module.

## Threat-model workflow
1. Identify assets: member personal data, credentials, circulation history, payment records, admin accounts, backups, API sessions.
2. Identify trust boundaries: browser/API, API/database, admin operations, deployment pipeline, third-party services.
3. List threats using STRIDE or equivalent.
4. Assign risk, mitigation, owner and verification test.
5. Reassess after major features and before release.

## Required controls
- Secure password hashing; rate-limit login, reset and verification endpoints.
- Sanctum session/token configuration appropriate to the deployment; HTTPS-only secure cookies in production; CSRF and CORS configured narrowly.
- Backend authorization using Policies/Gates; deny by default.
- Prevent IDOR by scoping member endpoints to the authenticated member.
- Validate and authorize every API request.
- Use parameterized ORM/query builder operations; never concatenate untrusted SQL.
- Escape/render user content safely; avoid unsafe HTML injection.
- Restrict file uploads by type, size, content inspection, storage location and authorization if uploads are added.
- Apply security headers, TLS, secure cookies, least-privilege DB credentials and restricted admin access.
- Keep dependencies patched; audit Composer and npm packages.
- Protect `.env`, app keys, SMTP credentials, database credentials and CI secrets.
- Redact sensitive data from logs and error responses.
- Back up databases securely and test restoration.
- Maintain audit logs for privileged and financial/circulation actions.
- Apply retention and privacy principles; collect only necessary member information.

## Domain-specific abuse cases
- Borrow the same physical copy concurrently.
- Borrow while membership is inactive or limits are exceeded.
- Return the same loan twice.
- Change a fine amount or payment amount in the browser.
- Pay a fine belonging to another member.
- Cancel or fulfill another member's reservation.
- Escalate a librarian account to administrator.
- Enumerate member IDs or access another member's borrowing history.
- Export all member data without permission.
- Manipulate due dates, loan status or copy status through crafted API calls.

## Verification
Write negative authorization tests for each role and ownership boundary. Test rate limits, validation, transaction races, mass assignment, file handling (if applicable), CORS/CSRF, error leakage, and dependency vulnerabilities. Use OWASP ASVS and OWASP API Security Top 10 as review references.

## Release gate
No unresolved critical/high findings without documented owner acceptance and mitigation. Do not claim the system is “100% secure”; report tested controls, limitations and residual risks.
