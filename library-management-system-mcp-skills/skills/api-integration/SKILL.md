---
name: library-api-integration
description: Define and implement stable REST API contracts between the Laravel backend and Vue frontend, including authentication, errors, pagination, and integration verification.
---

# API Integration Skill

## Mission
Keep frontend and backend aligned through explicit, versioned contracts.

## Contract requirements
For every endpoint define:
- HTTP method and path
- authentication requirement
- roles/permissions and ownership scope
- request parameters/body and validation
- response schema and status codes
- pagination/filter/sort behavior
- error codes and messages
- side effects and transaction behavior
- rate limits and audit events where relevant

## Conventions
- Prefix API with `/api/v1`.
- Use plural resource names and predictable REST semantics.
- Use JSON request/response bodies.
- Use ISO 8601 timestamps with timezone indication.
- Use pagination for list endpoints.
- Allowlist sortable/filterable fields.
- Keep error response structure consistent.
- Never return secrets, password hashes, internal stack traces or unnecessary PII.
- Use idempotency protections for payment callbacks or other retried external operations if such integrations are introduced.

## Authentication integration
Document the exact Sanctum mode. For first-party SPA cookie authentication, configure trusted stateful domains, CSRF cookie flow, credentialed requests, CORS, cookie domain and HTTPS. Do not mix cookie-session and bearer-token approaches casually.

## Integration workflow
1. Approve API contract before implementing both sides.
2. Implement backend endpoint and API tests.
3. Verify contract with sample requests and response fixtures.
4. Implement frontend service function.
5. Connect UI state, loading and error behavior.
6. Test unauthorized, forbidden, validation, not-found, conflict and server-error cases.
7. Add contract documentation and regression tests.

## Common status mapping
- 200: successful read/update/action
- 201: resource created
- 204: successful deletion where no response body is needed
- 400: malformed request where appropriate
- 401: unauthenticated
- 403: authenticated but forbidden
- 404: missing or intentionally concealed resource
- 409: state conflict (e.g. copy no longer available)
- 422: validation/domain input failure
- 429: rate limited
- 500: generic server failure without internals

Use the API's documented contract consistently; do not force a status code if framework conventions or the agreed contract differ.
