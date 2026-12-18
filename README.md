# EduNexa ERP

A multi-tenant **School ERP** built on **Laravel 13 / PHP 8.3** that delivers one unified dashboard and one authentication module for **11 role-based workspaces** — plus a marketplace vendor workspace — covering the full lifecycle of a school (admissions → academics → finance → operations) and the platform that governs every school.

- **Single dashboard shell** — every role lands on `/dashboard?workspace=<key>`; navigation, permissions and module screens are driven by the workspace registry (`app/Support/WorkspaceRegistry.php`, `config/edunexa.php`).
- **Unified auth module** — one login entry point for all roles (`App\Auth\UnifiedAuthenticator`), with MFA/OTP + recovery codes, tenant resolution, workspace switching, invitations, email verification, password reset and session/token revocation. Both the web session and the JSON API (`/api/v1/auth/*`) share the same behaviour.
- **Multi-tenancy** — schools are isolated tenants (`TenantScope`, `ResolveTenantMiddleware`, `TenantContext`), with subscription plans, feature/module gates, limits, grace periods and usage snapshots.

## Tech stack

| Layer | Technology |
| --- | --- |
| Backend | PHP 8.3, Laravel 13, Laravel Boost, Spatie Laravel Permission |
| Frontend | Blade + Bootstrap 5 + Bootstrap Icons, Tailwind CSS 4 / Vite 8 |
| Data | MySQL (local), PostgreSQL 16 (production compose), SQLite, Redis (cache / queue / session) |
| Queue & cache | Redis queues/cache, tenant-aware cache keys (`App\Support\TenantCache`) |
| Auth tokens | Custom access-token session module (`App\Auth\SessionTokenService`, `auth.token` middleware) |
| Testing | PHPUnit 12 (`tests/Unit`, `tests/Feature`) |
| Infra | Docker (Apache or PHP-FPM + nginx images), Docker Compose, PgBouncer (optional), Render |

## Workspaces & roles

| Workspace key | Role | Scope |
| --- | --- | --- |
| `platform` | `super_admin` | Platform governance: schools, subscriptions, plans, access control, site content |
| `school_owner` | `school_owner` | School-wide oversight, subscription and setup |
| `school_admin` | `school_admin` | School administration across all modules |
| `principal` | `principal` | Academic leadership and approvals |
| `teacher` | `teacher` | Classes, attendance, assignments, exams, timetable |
| `student` | `student` | Lessons, assignments, results, fees, timetable |
| `parent` | `parent` | Children, attendance, fees, communication |
| `accountant` | `accountant` | Fees, accounting, invoices, payments |
| `hr` | `hr` | Staff, leave, payroll |
| `librarian` | `librarian` | Library catalogue, loans, reservations |
| `transport_manager` | `transport_manager` | Routes, vehicles, allocations, maintenance |
| `vendor` | `vendor` | Marketplace products, orders, settlements (extra workspace, not one of the 11) |

## Modules

**School administration** (route modules under `routes/web/school-admin/`): admissions, students, academics, attendance, timetable, examinations, finance, operations, documents, library, transport, payroll, inventory, hostel, HR, front office, communication, events, health, help desk.

**Platform**: school onboarding/approval, tenant directory & domains, subscription plans, coupons, commissions, role/permission & menu access control, site content, marketplace vendor-school assignments.

**API**: versioned JSON boundary under `/api/v1/` (`Api\V1\*ManagementController` per module, `Api\V1\Platform\*`, and school-scoped `/api/v1/schools/{school}/*`). Middleware: `auth.token`, `tenant.resolve`, `tenant.member`, `permission`, `role`, `platform.access`, `subscription.feature`, `subscription.limit`.

**Scheduled jobs & console commands** (`app/Console/Commands`):

- `fees:generate-invoices`, `fees:send-reminders`
- `subscriptions:check-expired`, `subscriptions:apply-grace-policy`, `subscriptions:calculate-usage`, `subscriptions:generate-recurring-invoices`, `subscriptions:send-renewal-reminders`
- `db:backup` (compressed dump + SHA-256 checksum, retention), `legacy:telemetry-report`, `failed-jobs:report`

## Project structure

```
app/
  Auth/           Unified authentication, MFA, sessions, tenant & workspace resolution
  Console/        Scheduled commands
  Events/         Domain events (admissions, schools, tenants, LMS…)
  Http/
    Controllers/  Web + Api/V1 + Api/SchoolAdmin + Platform + Transport
    Middleware/   Tenant, permission, subscription, vendor/platform guards
    Requests/     Form requests
    Resources/    API resources
  Models/         ~250 Eloquent models (tenant-scoped via TenantScope)
  Policies/, Repositories/, Services/, Support/
config/           edunexa.php (workspaces, brand tokens), portals.php, legacy.php…
database/         Migrations, factories, seeders (permissions, menus, demo users)
docs/             Architecture & consolidation notes
resources/        Blade views, CSS/JS assets
routes/
  web/            public, auth, dashboard, school-admin/*, super-admin, portals/vendor
  web/api/        Module API route files (mounted at /api/v1 via web/api.php)
scripts/          backup.sh (cron wrapper for db:backup)
tests/            Feature + Unit test suites
docker/           Apache, nginx, php, pgbouncer, supervisor configs
```

## Requirements

- PHP 8.3 with `pdo_mysql` / `pdo_pgsql`, `mbstring`, `intl`, `zip`, `bcmath`, `pcntl`, `redis` (or the pure-PHP `predis` client)
- Composer 2
- Node.js 22 + npm
- MySQL 8 (default local), or PostgreSQL 16 (Docker topologies), or SQLite
- Redis 7 (local `.env.example` defaults to Redis sessions/cache/queue; set `SESSION_DRIVER=database` and `CACHE_STORE=failover` if no Redis is available)

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run dev            # Vite assets (or: npm run build)
```

In a separate terminal:

```bash
php artisan serve
```

The app is available at `http://127.0.0.1:8000`.

Or use the composer shortcut, which installs, migrates and builds assets:

```bash
composer run setup
```

For the full dev experience (server + queue + logs + Vite), `composer run dev` runs `php artisan dev`.

### Demo accounts

Run `php artisan db:seed` (local/testing only; see `database/seeders/DemoCredentialsSeeder.php`). Each role signs in through the same `/login` page — the `module` query value is only a preselection hint; the user's role determines the workspace.

| Role | Email | Password |
| --- | --- | --- |
| Platform (Super Admin) | `platform.demo@larevion.test` | `Platform@12345` |
| School Owner | `schoolowner.demo@larevion.test` | `SchoolOwner@12345` |
| School Admin | `schooladmin.demo@larevion.test` | `SchoolAdmin@12345` |
| Principal | `principal.demo@larevion.test` | `Principal@12345` |
| Teacher | `teacher.demo@larevion.test` | `Teacher@12345` |
| Student | `student.demo@larevion.test` | `Student@12345` |
| Parent | `parent.demo@larevion.test` | `Parent@12345` |
| Accountant | `accountant.demo@larevion.test` | `Accountant@12345` |
| HR | `hr.demo@larevion.test` | `HrDemo@12345` |
| Vendor | `vendor.demo@larevion.test` | `Vendor@12345` |
| Librarian | `librarian.demo@larevion.test` | `Librarian@12345` |
| Transport Manager | `transport.demo@larevion.test` | `Transport@12345` |

Credentials are configurable via `DEMO_*_EMAIL` / `DEMO_*_PASSWORD` env vars in `config/portals.php`.

## Testing

Tests run against a dedicated MySQL database (`larevion_erp_testing`, configured in `.env.testing` and `phpunit.xml`) and never the application database.

```bash
# Set DB_PASSWORD for the MySQL test database in your local environment.
php artisan test
```

Run the narrowest set that covers your change:

```bash
php artisan test --compact tests/Feature/UnifiedDashboardTest.php
php artisan test --compact --filter=testName
```

## Code formatter

```bash
vendor/bin/pint --dirty --format agent
```

## Docker & deployment

- `docker-compose.yml` — production-like topology: app (Apache mod_php) + PostgreSQL 16 + Redis + queue worker + scheduler. Only the app container runs migrations (`RUN_MIGRATIONS=true`); scale workers with `docker compose up -d --scale worker=3`.
- `docker-compose.fpm.yml` — PHP-FPM + nginx variant.
- `Dockerfile` / `Dockerfile.fpm` build the multi-stage image (Node assets → Composer deps → PHP runtime).
- Optional connection pooler: `docker compose --profile pooled up -d` (PgBouncer, port 6432).
- `render.yaml` — Render blueprint.
- Backups: `php artisan db:backup` (scheduled daily at 02:15 in Docker; `scripts/backup.sh` for cron hosts), configured via `BACKUP_DISK`, `BACKUP_PATH`, `BACKUP_RETENTION_DAYS`.
- See `docs/phase-5-stack-consolidation.md` for the current architecture consolidation plan (Web = Blade renders, `Api\V1` = JSON boundary, legacy stacks being retired) and `config/legacy.php` for the flag-gated legacy auth redirects (`LEGACY_COMPATIBILITY_REDIRECTS`).

## Contributing conventions

- Follow the guidelines in `AGENTS.md` (Laravel Boost PHP, PHPUnit and Pint rules).
- Use `php artisan make:` commands to scaffold new files; add factories/seeders for new models.
- Never enable `APP_DEBUG=true` or expose stack traces in production.
- Run `vendor/bin/pint --dirty --format agent` before finalising PHP changes.
