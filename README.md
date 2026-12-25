# KIoT Campus Student Help Desk Management System

A three-tier web application for managing student complaints and support requests at Kotebe University of Education IoT Campus.

## Tech Stack

| Layer    | Technology                 |
|----------|----------------------------|
| Backend  | Laravel 12 (PHP 8.3)       |
| Frontend | Vue 3 + Pinia + Vue Router |
| Database | PostgreSQL 17              |
| Auth     | Laravel Sanctum (tokens)   |
| Styling  | Custom CSS design system   |

## User Roles

| Role                     | Access                                                       |
|--------------------------|--------------------------------------------------------------|
| Student                  | Submit & track support requests, comment, reopen, feedback   |
| Technician               | Work on assigned support requests, update status, add notes  |
| Facility Service Manager | Assign support requests, department dashboard & reports      |
| Admin                    | Manage users, departments, categories, audit logs            |

## Requirements

- PHP 8.2+ with these extensions enabled in `php.ini`:
  `pdo_pgsql`, `pgsql`, `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `curl`, `fileinfo`
  (the SQLite drivers are only needed to run the test suite and offline checks)
- Composer
- Node.js 20+ and npm
- PostgreSQL 17 running on `127.0.0.1:5432`

## Backend setup

```bash
cd backend
cp .env.example .env
# Fill DB_DATABASE / DB_USERNAME / DB_PASSWORD in .env
php artisan key:generate
php artisan migrate --seed
php artisan serve          # http://localhost:8000
```

`.env` variables used by the API:

| Variable                   | Purpose                                             |
|----------------------------|-----------------------------------------------------|
| `DB_*`                     | PostgreSQL connection                               |
| `FRONTEND_URL`             | Allowed CORS origin (default `http://localhost:5173`) |
| `SANCTUM_STATEFUL_DOMAINS` | Stateful SPA origins for Sanctum                    |

## Frontend setup

```bash
cd frontend
npm install
npm run build      # production build (Vite 5.4)
npm run dev        # http://localhost:5173
```

On Windows PowerShell, if `npm` is blocked by the execution policy, invoke the
command shim directly (`C:\Program Files\nodejs\npm.cmd`) instead of changing the
policy. Optionally set `VITE_API_BASE_URL` (defaults to
`http://localhost:8000/api`).

## Tests

```bash
cd backend
vendor/bin/phpunit            # SQLite in-memory test suite
```

Coverage includes: registration/login (email or university ID), role and
ownership authorization, category/department consistency validation, atomic
`KIOT-{year}-{number}` reference codes, status-transition rules, reopen/feedback
constraints, comment privacy, SLA unit behaviour, and report summaries.

`php artisan test` is not registered because the Collision package is not in
`require-dev`; add `nunomaduro/collision` if that command wrapper is wanted.

## Demo accounts

Login accepts either the email address or the university ID.

| Role                     | Email                | University ID | Password     |
|--------------------------|----------------------|---------------|--------------|
| Admin                    | admin@gmail.com      | ADMIN-001     | Admin@1234   |
| Facility Service Manager | fsm@gmail.com        | FSM-001       | Fsm@1234     |
| Technician               | tech@gmail.com       | TECH-001      | Tech@1234    |
| Technician               | lib.tech@gmail.com   | TECH-002      | Tech@1234    |
| Student                  | student@gmail.com    | STU-0001      | Student@1234 |

Seeding also creates 13 departments and 90 categories and is idempotent
(`php artisan db:seed` can be re-run).

## API

Base URL: `http://localhost:8000/api`. Unauthenticated endpoints return 401,
forbidden roles 403, and validation failures 422 with field-level `errors`.

Canonical endpoints use `/support-requests` (legacy `/tickets` aliases are
preserved for backwards compatibility). Database tables/columns (`tickets`,
`ticket_code`, `ticket_id`) remain unchanged to avoid breaking existing
deployments and triggers.

| Method      | Endpoint                                                   | Access                        |
|-------------|------------------------------------------------------------|-------------------------------|
| GET         | /health                                                    | public                        |
| POST        | /auth/register                                             | public                        |
| POST        | /auth/login                                                | public                        |
| POST        | /auth/forgot-password, /auth/reset-password                | public                        |
| GET/POST    | /auth/me, /auth/logout                                     | authenticated                 |
| GET         | /catalog/departments, /catalog/categories                  | authenticated                 |
| GET         | /catalog/technicians                                       | facility_service_manager, admin |
| GET/POST    | /support-requests, /support-requests/{code}                | scoped per role               |
| GET         | /support-requests/stats                                    | scoped per role               |
| PATCH       | /support-requests/{code}/status                            | staff                         |
| POST        | /support-requests/{code}/assign                            | facility_service_manager, admin |
| POST        | /support-requests/{code}/reopen                            | owning student                |
| GET/POST    | /support-requests/{code}/comments                          | participants                  |
| POST/DELETE | /support-requests/{code}/attachments[/{id}]                | participants                  |
| POST        | /support-requests/{code}/feedback                          | owning student                |
| GET         | /reports/summary, /reports/overdue                         | facility_service_manager, admin |
| CRUD        | /admin/users, /admin/departments, /admin/categories        | admin                         |
| GET         | /admin/audit-logs[/support-request/{id}]                   | admin                         |
| GET         | /kb, /kb/{article}                                         | authenticated                 |
| CRUD        | /kb                                                        | staff                         |
| GET/PATCH   | /notifications…                                            | authenticated                 |

Support request status flow: `open → assigned → in_progress → (pending_user ⇄
in_progress) → resolved → closed | reopened → assigned`. Invalid transitions
return 422 with the allowed target statuses in the error message. Reference
codes are generated atomically from `ticket_sequences` (insert-or-ignore plus
`SELECT … FOR UPDATE`), so concurrent submissions cannot collide.

## Project structure

```
student_help_disk_managment_system/
├── backend/          Laravel 12 API
│   ├── app/
│   │   ├── Http/Controllers/Api/
│   │   ├── Models/ / Policies/ / Enums/
│   │   ├── Services/ (Workflow, SLA, SupportRequestCode, Audit, Notifications, Reports)
│   │   └── Jobs/ (EscalateOverdue, AutoCloseResolved — scheduled hourly / 6h)
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/
│   └── routes/api.php
├── frontend/         Vue 3 SPA (services, stores, router, components, utils, views)
├── docs/             SRS, diagrams, test plan, API and architecture docs
└── ops/              PostgreSQL config and backup scripts
```
