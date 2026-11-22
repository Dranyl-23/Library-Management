---
name: library-devops-deployment
description: Prepare local, staging, and production environments, CI/CD, secrets, observability, backups, rollback, and deployment for Laravel, Vue, and MySQL.
---

# DevOps and Deployment Skill

## Mission
Deliver repeatable, secure deployments with recovery procedures. Never deploy to production without explicit approval.

## Environments
- Local development
- Automated test/CI
- Staging
- Production

Keep environment configuration separate. Use `.env.example` with placeholders only. Never commit real `.env` files or credentials.

## Build and release workflow
1. Confirm hosting topology, domains, DNS, TLS, PHP/runtime requirements, database version, storage, queue and scheduler needs.
2. Pin compatible dependencies and commit lockfiles.
3. Configure CI to install dependencies, run lint/static checks/tests and build frontend.
4. Build Vue assets for production and configure SPA fallback/routing.
5. Configure Laravel production environment, `APP_DEBUG=false`, secure app key, trusted proxies/hosts, CORS, Sanctum stateful domains, mail, cache, queue and storage.
6. Provision least-privilege MySQL user, firewall/network restrictions, backups and monitoring.
7. Deploy to staging and run smoke tests.
8. Obtain approval for production release and migration.
9. Back up database, deploy backend/frontend, run reviewed migrations, clear/rebuild caches and restart workers as required.
10. Verify health endpoints and critical workflows.
11. Monitor errors and latency; keep rollback plan ready.

## Laravel production checklist
- Correct supported PHP/extensions and Composer dependencies
- `APP_ENV=production`, `APP_DEBUG=false`
- Secure unique `APP_KEY`; do not regenerate casually on a live system
- HTTPS and secure session/cookie settings
- Production-safe CORS and Sanctum configuration
- Correct database credentials and restricted privileges
- Writable storage/cache directories only
- Queue workers and scheduler configured if used
- Logs routed and rotated safely
- Storage symlink and upload protections if needed
- No development tooling exposed

## Vue production checklist
- Production build succeeds
- Correct API base URL at build/runtime
- No secrets embedded in frontend bundle
- SPA routes fallback to application entry point
- Cache static assets safely; invalidate old bundles on release
- Verify CORS and cookie behavior against production domains

## Database operations
- Automated encrypted backups with retention policy
- Off-host backup storage and restricted access
- Restore drills on a separate environment
- Migration review and compatibility plan
- Avoid destructive schema changes in one release; use expand-migrate-contract when zero-downtime matters
- Monitor connection count, storage, slow queries and failed jobs

## Rollback and incident readiness
Document application rollback, database compatibility, backup restore, credential rotation, incident contacts and evidence preservation. A code rollback does not automatically reverse a database migration safely.

## Acceptance criteria
Staging smoke tests pass, backups are verified, monitoring is active, deployment and rollback instructions are current, and production release is explicitly approved.
