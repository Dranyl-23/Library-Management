# Library Management System — MCP Engineering Skill Pack

A modular skill pack for an AI coding agent building a Library Management System from scratch through production deployment.

## Architecture baseline

- **Backend:** Laravel REST API (separate application)
- **Frontend:** Vue 3 + Vite (separate application)
- **Database:** MySQL
- **Authentication:** Laravel Sanctum
- **Frontend routing/state:** Vue Router + Pinia
- **HTTP client:** Axios
- **Styling:** Tailwind CSS (unless the project explicitly chooses another system)
- **Testing:** PHPUnit/Pest on Laravel; Vitest on Vue; Playwright for browser E2E where practical
- **Deployment:** independently deploy frontend and backend; managed MySQL or secured MySQL host

Versions are intentionally not hard-coded. Before implementation, inspect the installed runtime and official compatibility requirements, then pin compatible versions in `composer.lock` and the frontend lockfile.

## Included skills

1. `system-architecture`
2. `database-engineering`
3. `laravel-backend`
4. `vue-frontend`
5. `ui-ux-design`
6. `application-security`
7. `api-integration`
8. `quality-assurance`
9. `devops-deployment`
10. `technical-documentation`

Each skill has its own `SKILL.md` with scope, workflow, guardrails, and acceptance criteria.

## How to install/use

Copy the skill directories into the skill search path supported by your coding agent. If the agent expects one skill per directory, keep each directory intact. Use `AGENTS.md` as project-wide instructions if the agent supports it.

Start the agent with:

> Read the Library Management System engineering skill pack and project AGENTS.md. Begin with discovery and planning only. Do not modify files, install packages, run migrations, or make code changes until I approve the architecture, schema, and implementation plan.

Then approve each phase separately.

## Non-negotiable engineering rules

- Inspect the existing repository before proposing changes. Do not assume it is empty.
- Do not overwrite, delete, rename, migrate, or refactor user work without explicit approval.
- Do not expose secrets or commit `.env` files.
- Never trust frontend role checks as authorization; enforce permissions on the backend.
- Use migrations as the source of truth for schema changes.
- Validate all input server-side and use database transactions for multi-step operations.
- Do not claim tests, builds, migrations, or deployments succeeded unless they were actually run and their output inspected.
- Do not fabricate data, API responses, test results, credentials, or deployment URLs.
- Prefer small, reviewable changes with a test for each meaningful behavior.
