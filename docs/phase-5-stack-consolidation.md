# Phase 5 — Stack consolidation (duplicate controller stacks)

Executed against the application analysis (recommendation #2: collapse to one
stack per module). Inventory measured 2026-12-15 from `route:list --json`,
Blade/JS caller searches, and test-reference searches. No production telemetry
was available; removals below required **zero in-repo callers and zero tests**
before deleting.

## Current stacks (995 routes at inventory; fluctuates with parallel WIP)

| Stack | Routes | Controllers | Auth | Primary consumers |
| --- | --- | --- | --- | --- |
| Web (Blade) | ~345 | ~40 (`*Controller` + `Platform\*`), incl. mega-controllers `OperationsController`, `WorkspaceScreenController` | Session + CSRF | Server-rendered screens (forms), portal pages |
| `Api\V1\*ManagementController` | 490 + 52 platform | 28 + 4 platform | `auth.token` (Bearer) + session fallback | JSON clients, 324 `/api/` hits across 12 test files (Hr, Health, Communication, FrontOffice, HelpDesk, Events, Inventory, Transport, Hostel, Payroll, Library) |
| `Api\SchoolAdmin\*Controller` (`/api/v1/schools/{school}`) | 108 | 12 | `auth.token` + `EnsureSchoolAccess` | Finance Blade only (see below); **0 test hits** |

## Overlap matrix (Web ↔ V1 ↔ SchoolAdmin)

| Module | Web | Api\V1 | Api\SchoolAdmin | Notes |
| --- | --- | --- | --- | --- |
| Academics | `AcademicController` | `AcademicManagementController` (36r) | `AcademicController` (9r) | Triple stack |
| Admissions | `AdmissionController` | `AdmissionManagementController` (24r) | `AdmissionController` + `AdmissionEnquiryController` (11r) | Triple stack |
| Attendance | `AttendanceController` | `AttendanceManagementController` (21r) | `AttendanceController` (5r) | Triple stack |
| Students | `StudentController` | `StudentManagementController` (22r) | `StudentController` (5r) | Triple stack |
| Finance | `FinanceController` (2r) | — none — | `AccountingController` (34r), `PaymentController` (19r), `FeeManagementController` (16r), `FinanceController` (5r) | **SchoolAdmin is the only finance API** |
| HR | `HrController` (20r) | `HrManagementController` (31r) | — | Double stack |
| Front office | `FrontOfficeController` (20r) | `FrontOfficeManagementController` (27r) | — | Double stack |
| Transport | `TransportController` (18r) | `TransportManagementController` (26r) | — | Double stack |
| Inventory | `InventoryController` (17r) | `InventoryManagementController` (26r) | — | Double stack |
| Hostel | `HostelController` (16r) | `HostelManagementController` (25r) | — | Double stack |
| Library | `LibraryController` (14r) | `LibraryManagementController` (20r) | — | Double stack |
| Communication / Events / Health | 11–12r each | Management controllers (test-covered) | — | Double stack |
| Examinations / Timetable / Assignments | Web controllers + portal screens | `ExaminationManagementController`, `TimetableManagementController`, `LmsManagementController` (21r) | — | Double stack |
| Payroll | `PayrollController` | `PayrollManagementController` | — | Double stack |
| Documents | `DocumentLibraryController` (11r) | `DocumentManagementController` (11r) | — | Double stack |
| Platform | `SuperAdminController` (24r) + `Platform\*` (15r) | `Api\V1\Platform\*` (52r) | — | Double stack |
| Settings | Operations settings screens | `TenantSettingsController` (GET/PATCH `/api/v1/tenant/settings`) | removed in pilot | See pilot |
| Reports | Operations reports module (`ReportService`) | Attendance reports only | removed in pilot | See pilot |

## Caller evidence

- **SchoolAdmin UI surface is narrow:** only `resources/views/finance/index.blade.php`
  defines `apiBase = /api/v1/schools/${schoolId}` (`finance/index.blade.php:137`)
  with three runtime call sites — `POST /fee-invoices/{id}/payments` (:191),
  `POST /fee-categories` (:223), `GET /fee-invoices/{id}` (:240).
- **V1 UI surface:** literal `/api/v1/...` fetches in `attendance/index.blade.php` (8),
  `dashboard/index.blade.php` (2), `dashboard/partials/leave-form.blade.php` (1).
  `route('api.…')` helpers are used in only 4 places app-wide (certificate/verify URLs,
  report-card PDF) — Blades otherwise use literal URLs or web form posts.
- **Tests:** 324 `/api/` hits concentrated in V1-module tests; **0 hits for
  `v1/schools`** — the entire SchoolAdmin stack is untested.
- Pre-existing failure (unchanged by this phase): `DuplicateRouteCleanupTest`
  expects no bare `roles` URI; `POST roles` (`Platform\AccessControlController@saveRole`)
  is still registered. Route files were untouched by the analysis phases.

## Pilot executed: SchoolAdmin Report + Settings removal

Removed (zero Blade/JS callers, zero tests, route names referenced only in the
routes file):

- Routes `GET|PUT api/v1/schools/{school}/settings` (`api.settings.*`) and
  `GET api/v1/schools/{school}/reports{,/category}` (`api.reports.*`) from
  `routes/web/api/school-admin.php`, plus its `ReportService` import.
- `app/Http/Controllers/Api/SchoolAdmin/ReportController.php`,
  `…/SettingsController.php`, and `app/Http/Requests/Api/SchoolAdmin/SettingsRequest.php`
  (sole consumer was the deleted controller).

Retained deliberately: `App\Services\SchoolAdmin\ReportService` and
`SettingsService` (live web consumers in Operations/settings screens).
Clients needing settings should use `GET|PATCH /api/v1/tenant/settings`
(`TenantSettingsController`) after verifying the key allowlist — school-scoped
keys differ. The removed reports API has no V1 equivalent (attendance reports
only); re-adding it should target V1, not SchoolAdmin.

## Target architecture & remaining sequence

Canonical target (per `docs/phase-4-legacy-removal.md`): **Web = Blade page
renders + session form posts; `Api\V1` = the only JSON boundary; SchoolAdmin
deleted.** Remaining work in dependency order:

1. **Build V1 finance module** (fees/invoices/payments/accounting/reconciliation/
   refunds/gateways) mirroring SchoolAdmin behavior — finance has no V1 home today.
2. **Repoint finance Blade** `apiBase` call sites (3) to V1 finance; verify
   students/admissions/academics/attendance SchoolAdmin endpoints have no
   remaining callers (none found in-repo), then delete those controllers/routes.
3. **Telemetry window** for the SchoolAdmin prefix (mirror the legacy-route
   pattern: log hits, one release cycle, then remove) before deleting the
   finance controllers — external API clients are invisible from this repo.
4. **Per-module Web↔V1 dedup:** move mutation logic to shared services so Web
   form posts and V1 JSON calls stop duplicating validation/audit logic;
   keep both route surfaces only where they serve different transports.
5. **Platform dedup:** pick Web `SuperAdminController` **or** V1 Platform per
   surface; fix the pre-existing bare `POST roles` duplicate flagged by
   `DuplicateRouteCleanupTest`.

## Completion criteria for this phase

- [x] Inventory + caller/test evidence per stack (this document)
- [x] Pilot removal with zero in-repo callers/tests (Report + Settings, 4 routes)
- [ ] V1 finance module + finance Blade repoint
- [ ] SchoolAdmin prefix telemetry window, then stack deletion
- [ ] Web↔V1 shared-service dedup per module
