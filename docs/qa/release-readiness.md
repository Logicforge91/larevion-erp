# Larevion ERP QA and release-readiness report

Assessment date: 2026-12-19

## Scope and evidence

The application contains 247 Eloquent models, 93 controllers, 61 request classes, 24 jobs, 12 scheduled commands, 12 notification classes, 4 policies, 1,027 registered routes, and 55 existing PHPUnit test files. The new layer adds 9 PHPUnit tests; the full runner discovers 373 tests.

The existing PHPUnit suite already covers many school, platform, authentication, RBAC, tenant, queue, notification, UI-shell, and module flows. The new test assets add explicit route-security contracts, API boundary tests, Pest architecture coverage, frontend unit tests, Playwright browser smoke tests, Postman API smoke checks, k6 load smoke checks, and a GitHub Actions pipeline.

## Executed results

| Check | Result | Evidence |
| --- | --- | --- |
| `php artisan route:list --except-vendor` | PASS | 1,027 routes registered |
| `php artisan schedule:list` | PASS | 11 scheduled commands listed; each is named and configured in `routes/console.php` |
| `php artisan test --compact` | BLOCKED | 373 executed by runner: 82 passed, 284 errors, 7 skipped; all 284 errors are MySQL connection failures to the isolated `larevion_erp_testing` database |
| Targeted new PHPUnit tests | PASS | 9 passed, 1,332 assertions, including route-security, API boundary, and dedicated-database safety assertions |
| `php artisan config:show app.debug` | PASS | `false` in the current application environment |
| `composer audit --no-interaction` | NOT EXECUTED | Packagist DNS/network unavailable in the local environment |
| `npm audit --omit=dev --audit-level=high` | NOT EXECUTED | npm registry DNS/network unavailable in the local environment |
| Code coverage | NOT GENERATED | The suite could not reach database-backed tests and the local PHP runtime has neither PCOV nor Xdebug |
| `npm run build` | NOT RUN IN THIS PASS | Frontend build is configured in CI; no browser/server E2E environment is running locally |
| Pest | NOT EXECUTED | Pest is not installed in the current Composer dependencies; `tests/Pest` is ready for the approved dependency installation |
| Vitest | NOT EXECUTED | Vitest is not installed in `node_modules`; CI installs the pinned runner ephemerally |
| Playwright | NOT EXECUTED | Playwright and a browser are not installed locally; CI provisions Chromium |
| Postman/Newman | NOT EXECUTED | Newman is not installed locally; collection is available for CI/manual execution |
| k6 | NOT EXECUTED | k6 is not installed locally; workflow uses the Grafana k6 action on manual deployed-smoke runs |

No failed test has been marked as passed. The database error is an environment blocker, not an application pass/fail verdict.

## Module-wise strategy and test cases

| Module | Positive cases | Negative / boundary / edge cases | Automated locations |
| --- | --- | --- | --- |
| Authentication and sessions | unified web/API login, MFA, logout, password/session revocation | invalid credentials, inactive account, missing fields, expired/reset tokens, rate limits | `tests/Feature/UnifiedAuthTest.php`, `AccountPasswordTest.php`, `QueuedAuthNotificationsTest.php`, `tests/Feature/ApiBoundaryTest.php`, `tests/e2e/auth-smoke.spec.js` |
| RBAC and menu permissions | role grants, scoped permissions, visible menu items | missing permission, wrong role, platform/school scope mismatch, duplicate menu entries | `PlatformAuthorizationTest.php`, `PlatformAccessControlTest.php`, `RolesPermissionsNavigationTest.php`, `tests/Unit/RouteSecurityContractTest.php` |
| Tenancy and vendor isolation | active tenant resolution and vendor portal access | no tenant, inactive membership, cross-tenant resource, cross-vendor resource | `TenantIsolationTest.php`, `TenantDataIsolationTest.php`, `UnifiedAuthTest.php`; extend with vendor order ownership cases before release |
| API contracts | response envelopes, pagination, filters, API versioning | guest access, unsupported version, malformed payload, unknown resource, over-limit `per_page` | `ApiOptimizationTest.php`, `ApiResponseTest.php`, `ApiBoundaryTest.php`, Postman collection |
| School administration | admissions, students, attendance, academics, transport, library, inventory, finance, HR, payroll, communication, events, health, hostel, help desk | cross-module permission denial, invalid foreign key, duplicate transition, closed period mutation | existing module feature files; CI database job |
| Queues, scheduler, notifications | queued auth and domain notifications, background tasks, scheduled command inventory | failed job reporting, idempotency, retry/timeout, overlapping scheduler execution | `QueuedAuthNotificationsTest.php`, `BackgroundTaskTest.php`, `CachingAndQueueOptimizationTest.php`, `schedule:list`, CI |
| UI and accessibility | login/dashboard/menu rendering and keyboard-addressable controls | redirect loops, missing labels, inaccessible dialog states, build-manifest errors | existing UI feature files, `tests/e2e/auth-smoke.spec.js`, Vitest, CI frontend build |
| Security and performance | middleware contracts, rate limits, API smoke, cache deduplication | public-route drift, unauthorized access, P95 latency >750ms, error leakage, load saturation | `RouteSecurityContractTest.php`, `tests/js/*`, Postman, k6, CI |
| Deployment and smoke | migrations, build, health endpoint, schedule registration | production debug exposure, missing assets, failed migration, unhealthy deployment | `.github/workflows/quality.yml`, Postman health request, k6 |

## Findings and recommended fixes

| ID | Severity | Priority | Finding | Recommendation |
| --- | --- | --- | --- | --- |
| QA-001 | Blocker | P0 | The local test suite cannot connect to `127.0.0.1:3306/larevion_erp_testing`; 284 tests error before exercising application behavior. | Start a dedicated MySQL test service or use the supplied GitHub Actions MySQL service. Never point tests at `.env` production/development data. |
| QA-002 | High | P1 | No local Pest, Vitest, Playwright, Newman, or k6 executables are installed, so requested layers cannot be executed locally. | Install and lock these tools in the development/CI dependency policy. The current workflow provisions pinned ephemeral versions for Vitest, Playwright, and Newman; add Pest as a locked Composer dev dependency. |
| QA-003 | High | P1 | Coverage cannot be reported locally because neither PCOV nor Xdebug is loaded. | Run PHPUnit with PCOV in CI and publish `coverage.xml` as an artifact; enforce a threshold after an initial baseline is captured. |
| QA-004 | Medium | P1 | `config/portals.php` contains a default demo password fallback. | Require demo credentials from environment in non-local environments and fail deployment if defaults are active outside `local`/`testing`; rotate any credential that has been exposed. |
| QA-005 | Medium | P2 | The existing suite has strong module tests but limited explicit vendor-owned order/product isolation and scheduled-job idempotency assertions. | Add DB-backed tests for vendor A/B access to products, orders, returns, settlements, and duplicate job dispatch/overlap behavior. |
| QA-006 | Medium | P2 | Accessibility coverage is currently smoke-level and does not run axe or full keyboard traversal across authenticated workspaces. | Add `axe-core`/Playwright accessibility scans and a role-by-role keyboard regression suite after a seeded E2E environment is available. |
| QA-007 | High | P0 | The test environment file had drifted to the application database name during the audit. | Keep `.env.testing` and CI pinned to `larevion_erp_testing`; fail CI if the testing database equals the application database. |

## Release decision

Status: **NO-GO / BLOCKED**.

The application is not release-ready based on this run because the database-backed regression suite did not execute, coverage is unavailable, and the requested browser/load/contract runners were not executed locally. The code and CI strategy are in place, but release approval requires a green isolated MySQL run, a published coverage artifact, successful frontend build, successful Playwright smoke, and manual deployed Postman/k6 smoke results against a synthetic environment.
