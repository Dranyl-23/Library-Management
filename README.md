# LibraCore — Library Management System

A full-stack Library Management System built with **Laravel 12** (REST API v1 + official Laravel Sanctum), **Vue 3 + TypeScript + Tailwind CSS v4** (LibraCore SPA), and **MySQL**. Features an unauthenticated **Public View / OPAC** (`/`), self-registration with email verification & staff approval, and role-based portals for **Administrators**, **Librarians**, and **Members**, covering bibliographic catalog & cover management, physical copy inventory with Code 39 barcode/QR label printing, transactional borrowing/returning/renewals with barcode quick-scan and live accruing overdue fines, FIFO reservation queues with proactive reminders, decimal-accurate fines, PDF payment receipts, a provider-agnostic online payment gateway with HMAC webhooks, book acquisitions/purchase requests, editable RBAC permissions, visual SVG analytics charts with CSV/XLSX/PDF exports, and immutable audit logging with JSON diff inspection.

## Project Structure

- [`backend/`](backend/) — Laravel 12 REST API (`/api/v1`), Pest test suite, Pint formatter, database migrations & seeders
- [`frontend/`](frontend/) — Vue 3 + TypeScript + Vite + Pinia + Vue Router + Tailwind CSS v4 SPA, Vitest suite
- [`docs/`](docs/) — Architecture, ADR, ERD/data dictionary, API reference, deployment/backup runbook, and user guide
- [`library-management-system-mcp-skills/`](library-management-system-mcp-skills/) — Domain engineering skill pack and roadmap

## Documentation

- [System Architecture, RBAC Matrix & Security Controls](docs/ARCHITECTURE.md)
- [ADR 0001: Official Laravel Sanctum Stateless Bearer Authentication](docs/adr/0001-sanctum-bearer-token-auth.md)
- [Database Schema, ERD & Data Dictionary](docs/DATABASE.md)
- [REST API v1 Reference](docs/API.md)
- [Setup, Deployment, Backup & Rollback Runbook](docs/DEPLOYMENT_AND_RUNBOOK.md)
- [QA Release Report](docs/QA_RELEASE_REPORT.md)
- [User Guide & Known Limitations](docs/USER_GUIDE.md)

## Quick Start (Local Development)

```bash
# 1. Backend API (http://127.0.0.1:8000)
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8000

# 2. Frontend SPA (http://localhost:5173)
cd frontend
npm ci
cp .env.example .env
npm run dev
```

See [docs/DEPLOYMENT_AND_RUNBOOK.md](docs/DEPLOYMENT_AND_RUNBOOK.md) for environment variables, CI checks, production checklists, and backup/restore drills.
