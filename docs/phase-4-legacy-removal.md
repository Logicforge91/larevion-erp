# Phase 4 — Legacy removal

Executed against the Phase 0 inventory (`docs/phase-0-baseline-inventory.md`).
Canonical boundaries established in earlier phases are unchanged:
`/login` + `/register` (`AccountController`, `App\Auth\*`), `/dashboard`
(`UnifiedDashboardController`), and `api/v1/*`.

## Sequence evidence

| Step | What was done | Evidence |
|---|---|---|
| 1. Instrumentation | `TrackLegacyRouteUsage` middleware (web group) logs `legacy-route.hit` and writes an `auth.compatibility_redirect` audit row for every deprecated URL hit — per-role `/login`/`/register` suffixes, `/workspace`, `/platform`, `/ui-kit`. `php artisan legacy:telemetry-report` summarises hits by deprecated route name. | `app/Http/Middleware/TrackLegacyRouteUsage.php`, `app/Console/Commands/LegacyTelemetryReport.php` |
| 2. Mark deprecated internally | `config/legacy.php` registers the deprecated route names and classes; route files carry Phase 4 comments. The six delegating auth services were already `@deprecated` (Phase 2) with zero callers. | `config/legacy.php`, `routes/web/auth/legacy.php` header |
| 3. Redirect old → canonical | Flag-on compatibility mode redirects every legacy URL to `/login`, `/register`, `/dashboard` or `/dashboard/{workspace}` via closures (no controllers). | `routes/web/auth/legacy.php` |
| 4. Migrate tests | `UnifiedAuthTest` / `UnifiedDashboardTest` now assert canonical behaviour and 404s for removed URLs; new `LegacyRemovalTest` guards all completion criteria statically. | `tests/Feature/LegacyRemovalTest.php` |
| 5. Telemetry for one release cycle | **Operator gate — not completable from this repo.** Deploy staging/production with `LEGACY_COMPATIBILITY_REDIRECTS=true`, run one release cycle, review `legacy:telemetry-report`. Local evidence: dev `audit_logs` contains 0 compatibility hits. | See “Release gate” below |
| 6. Remove unused code | Deleted: `LegacyAuthController`, `VendorAuthController`, `UiKitController`, `resources/views/ui-kit.blade.php`, and the six orphaned delegating services (`AuthService`, `LoginAction`, `MfaService`, `OtpService`, `SessionService`, `TenantResolver` — zero references in `app/`, `routes/`, `tests/`, `resources/`). Removed 45 routes (1,014 → 969 registered). Stripped `legacy_login`/`legacy_home` keys from `config/edunexa.php`; Blade components now use `home_route`. | `git status` deletions; `LegacyRemovalTest::test_deprecated_classes_and_views_are_removed` |
| 7. Static reference checks | `git grep` for removed classes, route names and config keys over `app/ routes/ tests/ config/ resources/ database/seeders/` returns only intentional hits: the registry in `config/legacy.php`, the flag-gated compat routes, and the guard test. Historical migrations are exempt (see data note). JS/Vite inputs contain no deprecated bundle imports. | `LegacyRemovalTest` blade/JS scans |
| 8. Complete test suite | Full `php artisan test` run (see PR/verification notes). Affected suites pass: `UnifiedAuthTest` (13), `UnifiedDashboardTest` (6), `LegacyRemovalTest` (8), `SidebarNavigationTest` + `DashboardShellTest` + `DuplicateRouteCleanupTest` (14). | Test run output |
| 9. Deploy behind feature flag | `LEGACY_COMPATIBILITY_REDIRECTS` (default `false` in code and `.env.example`). Ships disabled; enable only for the telemetry cycle in step 5. Toggling needs a deploy / `config:clear`. | `config/legacy.php` |
| 10. Remove compatibility code after the window | **Pending by design:** delete `routes/web/auth/legacy.php` and `config/legacy.php` once the telemetry report is clean for a full cycle. | This file |

## Data migration

`2026_12_14_144318_update_workspace_menu_items_to_canonical_dashboard_route`
rewrites `workspace_menu_items.route = 'school-admin.dashboard'` rows
(seeded by the historical portal-menu migration) to the canonical
`dashboard` route. Historical migrations are not edited. Deployments must
run `php artisan migrate` before/at release; fresh installs get the
canonical value from the new migration in order.

## Release gate (steps 5 + 9 + 10)

1. Deploy to staging/production with `LEGACY_COMPATIBILITY_REDIRECTS=true`;
   keep external bookmarks working through the closure redirects.
2. Run one full release cycle; check `php artisan legacy:telemetry-report`
   and the `legacy-route.hit` log lines.
3. Ship with the flag disabled (default). Legacy URLs 404; the middleware
   still logs attempts.
4. After a second clean window, delete `routes/web/auth/legacy.php` and
   `config/legacy.php` together (step 10) — nothing else references them
   except `LegacyRemovalTest`, which lists the names inline.

Rollback before step 10: set `LEGACY_COMPATIBILITY_REDIRECTS=true` and
redeploy. Note the historical POST `/vendor/register` payload endpoint is
not restored by the flag — it redirects to the canonical form in
compatibility mode; canonical registration is POST `/register?module=vendor`.

## Completion criteria

- No route points to deprecated controllers — verified by
  `route:list` (969 routes, no `LegacyAuth`/`VendorAuth`/`UiKit` actions)
  and `LegacyRemovalTest`.
- No Blade view references deprecated layouts/components/route names —
  69 `school-admin.dashboard` Blade references migrated to `dashboard`;
  `legacy_home` removed from sidebar/topbar (now `home_route`).
- No JavaScript imports deprecated bundles — Vite inputs
  (`app.css`, `app.js`, `super-admin.js`, `edunexa.js`) unchanged and
  scanned by `LegacyRemovalTest`. The `ui-*` CSS stays: module views and
  `components/ui/*` still use it.
- No database records use deprecated navigation keys — menu migration
  above; `LegacyRemovalTest` asserts every `workspace_menu_items.route`
  resolves via `Route::has`.
- No tests rely on old behaviour — legacy tests migrated in step 4.
- No production request logs contain deprecated route names — **cannot be
  asserted from this repo**; use the release gate above. Dev audit trail: 0 hits.
- Static analysis reports no orphaned classes — the nine classes in
  `config/legacy.php:deprecated_classes` plus `ui-kit` view were removed;
  remaining grep hits are the registry, compat closures and guard test.
