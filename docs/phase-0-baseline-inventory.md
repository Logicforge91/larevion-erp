# Phase 0 — Baseline inventory

Generated 2026-12-14 from the checked-out application. This is an inventory only; no application code was deleted or replaced.

## Method and evidence

- Static inventory: route files, controllers, services, support classes, Blade views, CSS/JS entrypoints, tests, migrations, seeders, and reference searches with `rg`.
- Runtime discovery: `php artisan route:list --except-vendor` and `php artisan route:list --json`.
- Dependency baseline: `composer.json` identifies PHP 8.3 and Laravel 13.17; `package.json` identifies Bootstrap 5.3.9, Tailwind 4, and Vite 8.
- Counts: 1,013 registered routes; 651 `api/v1` routes; 215 `workspace` routes; 49 auth-related routes; 12 vendor routes; 86 other routes; 82 controllers; 66 services; 137 Blade views; 100 migrations; 19 test files.
- Production telemetry was not available in the repository. `storage/logs` contains local `laravel.log` and `browser.log`, but these do not establish production reachability. No deletion decision should be based on this inventory alone where telemetry is absent.

## Classification key

1. Reachable and required  
2. Reachable but duplicated  
3. Unreachable legacy  
4. Test-only support  
5. Migration-only  
6. Unknown; manual review required

## Matrix

| Area | Current implementations | Classification and evidence | Target |
|---|---|---|---|
| Authentication | Canonical browser boundary in `routes/web/auth.php` using `AccountController`; canonical API boundary in `routes/web/api/*` using `Api\\V1\\AuthController`; OTP/MFA services (`OtpService`, `MfaService`); compatibility routes in `routes/web/auth/legacy.php`; separate `VendorAuthController` and vendor registration endpoint | **1:** `/login`, `/register`, password reset, challenge, logout, and API v1 auth are registered and covered by `UnifiedAuthTest`. **2:** per-role login/register URLs remain registered and redirect through `LegacyAuthController`; vendor POST registration remains functional. **6:** production use of compatibility URLs and actual OTP/MFA adoption require telemetry | One authentication boundary, with measured compatibility retirement |
| Dashboard | `/dashboard` and `WorkspaceRegistry`; `RoleDashboardService`; role panels and partials under `resources/views/dashboard`; separate school-admin workspace/module screens; platform/super-admin and vendor dashboards; legacy aliases | **1:** unified dashboard is registered and covered by `UnifiedDashboardTest`. **2:** role panels, workspace screens, vendor dashboard, and legacy dashboard aliases coexist. **6:** actual role-by-role production usage and direct bookmarked URLs require telemetry | One shell with role-configured workspaces |
| Navigation | `WorkspaceRegistry`; `MenuService`; `PortalNavigation`; `VendorNavigation`; `MarketplaceNavigation`; `RoutePermissions`; `MenuItem`/`RoleMenuItem` models; `WorkspaceMenuSeeder`; `workspace_menu_items` migrations; Blade sidebar/component paths | **1:** workspace menu routes and permission middleware are reachable; sidebar tests exist. **2:** registry/service/config/database/portal navigation sources overlap. **5:** menu-table creation and seed/provisioning migrations are historical schema actions. **6:** database rows and runtime menu resolution need environment-level inspection | One permission-driven navigation source |
| UI | Bootstrap 5.3.9 and `bootstrap-workspace.css`; EduNexa layout/components/CSS/JS; `ui/*` Bootstrap components; `rd/*` components; large module-specific `app.css`; schoolos/figma/legacy selectors and partials | **1:** all are shipped through the built Vite manifest or referenced by views. **2:** Bootstrap, EduNexa, UI, RD, and module-specific styles/components coexist. **6:** asset-level production usage needs browser telemetry or route-by-route rendering review | One tokenized component system |
| APIs | `routes/api.php` loading `routes/web/api.php`; 651 registered `api/v1` routes across auth, platform, school-admin, LMS, teachers, modules, marketplace, etc.; browser Blade screens calling `/api/v1/*`; web workspace mutations using controllers and forms | **1:** API v1 routes are runtime-registered and referenced from views/tests. **2:** API v1 and server-rendered workspace routes implement overlapping domain operations. **6:** no separate older API version was proven by current route output, but external clients and undocumented endpoints require review | Versioned API boundary |
| Domain logic | 82 controllers, 66 services, one repository plus infrastructure tenant repository; direct model operations in controllers/services; API V1 controllers and web controllers for the same modules; jobs/notifications | **1:** registered controllers/services are reachable through routes or application bindings. **2:** parallel API/web controllers and multiple service groupings exist. **6:** unreferenced classes and container-only bindings need dependency graph review before any removal | Application-service boundary |
| Data | 100 incremental migrations; 47 create, 15 add/alter, 33 permission/navigation-related, 5 other by filename grouping; RBAC, tenant, subscription, workspace menu, route permissions, module permissions; seeders for workspace/menu data | **5:** migrations are migration-only after application; they must not be deleted or rewritten without an explicit migration policy. **1:** current schema features are referenced by active models/routes/services. **2:** permission/navigation changes are spread across many migrations. **6:** live schema drift, migration status, and duplicate permission rows require database inspection in the target environment | Stabilized schema and explicit migration policy |

## Reachability notes

- `routes/web.php` includes public, canonical auth, dashboard, marketplace, vendor portal, school-admin, and super-admin route modules.
- `routes/api.php` loads the web API module tree into the API middleware group. The route list confirms these routes are reachable in the current application boot.
- `routes/web/auth/legacy.php` explicitly documents telemetry-based retirement, so those routes are **reachable compatibility code**, not unreachable legacy.
- Tests are evidence of intended behavior and test-only factories/helpers, not proof of production traffic. The existing unified auth/dashboard tests specifically preserve legacy URL behavior.
- No implementation is classified as safe to delete from naming alone. Candidates need route reachability, dependency/reference, view, test, and production telemetry checks.

## Manual-review queue

1. Obtain production route/request telemetry for canonical and compatibility auth URLs, dashboard aliases, vendor portal URLs, and API consumers.
2. Inspect the target database schema and migration status; compare permission/menu rows against seeders and active `MenuService` resolution.
3. Build a PHP dependency graph for classes not directly named by registered routes, including service-container bindings, events, jobs, notifications, policies, and Blade component discovery.
4. Render representative workspaces and inspect the browser console/network log to determine which Bootstrap, EduNexa, RD, schoolos, and module CSS/JS paths are actually exercised.
5. Identify external API clients and contract tests before consolidating the API boundary.

