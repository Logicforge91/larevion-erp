# EduNexa — Multi-Tenant School Management System
## Technical Specification: RBAC, Dashboards & Dynamic Navigation

| Field | Value |
|---|---|
| System | EduNexa School ERP (modular monolith, Laravel 11/12 + PHP 8.3) |
| Document | Technical specification — permissions, dashboards, navigation, evolution path |
| Status legend | **Implemented** = present in code today · **Partial** = foundation present, hardening planned · **Planned** = target state, not yet built |

---

## 1. Purpose & Design Principles

EduNexa is a multi-tenant school management platform. A single deployment serves many
independent schools (tenants), each with branches, academic years, classes, staff,
students, guardians, finance, transport, library, and a marketplace — currently a
**modular monolith** designed so bounded contexts can be extracted into services later
without changing the permission or tenancy model.

Principles, in priority order:

1. **Deny by default.** No route, menu item, KPI, or record is visible unless an
   explicit grant allows it for the authenticated user's role *and* scope.
2. **One shell, many workspaces.** Every authenticated screen renders through a single
   layout (`layouts.edunexa`) and a single view-model (`DashboardShell`). Roles change
   data and navigation, never the shell implementation.
3. **Server-side enforcement, always.** Sidebar visibility is a convenience, not a
   security boundary. Every route re-checks role, permission, tenant, and record scope.
4. **Tenant isolation by construction.** Global query scopes plus membership checks make
   cross-tenant access impossible by default; platform-wide queries are an explicit,
   audited exception reserved for platform roles.
5. **Honest data.** Dashboards show live counts or explicit zeroes; nothing is
   placeholder data. When the database is unavailable, pages render degraded but safe.
6. **Accessibility as a feature.** WCAG 2.2 AA contrast/focus/touch targets and full
   keyboard operability are acceptance criteria for every screen (see §10).

---

## 2. Domain & Tenancy Hierarchy

```
Platform (deployment)
└── Tenant (organizational boundary; one customer organisation)
    └── School (1..n per tenant; most tenants have exactly one)
        └── Branch (campus)
            └── Academic year → Class/Section → Students
```

- **Tenant** is the isolation boundary. Users reach tenants through
  `tenant_memberships` (user × tenant × status). A user may belong to several tenants
  (e.g. a platform administrator, or a parent with children in two schools).
- **School** is the operating unit inside a tenant. `SchoolWorkspace::current()`
  resolves the active school (§7).
- **Branch** and **academic year** are context dimensions on every school-scoped
  screen; both default sensibly ("All branches", current year) and are validated to
  belong to the active school.
- **Platform** is not a tenant. Platform roles (Super Admin) operate across tenants
  through an explicit capability check, never by accident of missing scopes.

---

## 3. System Architecture (Current Shape)

### 3.1 Style: modular monolith

One deployable Laravel application, internally partitioned into bounded contexts.
Cross-context communication happens through services and database transactions, not
HTTP — which keeps deployment simple today while preserving extraction seams.

| Bounded context | Primary classes (representative) | Responsibility |
|---|---|---|
| Identity & access | `PermissionService`, `RoleService`, `MenuService`, MFA/session services | Roles, scoped permissions, menus, invitations, sign-in challenges |
| Tenancy & schools | `TenantContext`, `TenantScope`, `SchoolWorkspace`, tenant/school provisioning | Tenant resolution, school/branch/year context, onboarding & approvals |
| Academics | Classes, timetable, attendance, examinations, assignments | Curriculum operations |
| People | Students, guardians (`GuardianService`), staff | Roster and family linkage |
| Finance | Fees, invoices, receipts, subscriptions, settlements | Money movement inside a school |
| Platform commercial | Plans, coupons, commissions, marketplace vendors/orders | Platform & vendor commerce |
| Communication | Notices, notifications, support tickets | Messaging and support queues |
| Dashboards & shell | `UnifiedDashboardController`, `DashboardShell`, `RoleDashboardService`, `WorkspaceRegistry` | The unified `/dashboard` and shell view-model |

### 3.2 Request lifecycle (authenticated page)

1. Authenticate (session + optional MFA challenge).
2. Resolve tenant context (`TenantContext`) from membership/session.
3. Resolve school/branch/year context (`SchoolWorkspace`).
4. Authorize route: role gate → endpoint permission requirement → scoped permission.
5. Build the shell view-model (`DashboardShell::build`): workspace config,
   permission-filtered navigation, quick actions, notification/task feed, switcher
   options, breadcrumbs, user.
6. Build the page payload (role dashboard provider or module controller).
7. Render inside `layouts.edunexa` with `components/app-sidebar` + topbar.

---

## 4. RBAC Logic

### 4.1 Role hierarchy

```
Super Admin                         (platform scope — root)
└── (platform staff roles as provisioned)
School Owner ──► School Admin ──► Principal ──► Teacher
                    │                │
                    ├── Accountant   ├── HR
                    ├── Librarian    │
                    └── Transport Manager
Student · Parent                    (record-scoped portal roles)
Vendor                              (external, marketplace-scoped)
```

The hierarchy is **organizational**, not an inheritance mechanism. Permissions are
*grants*, not inherited bundles: a Principal does not automatically receive a
Teacher's grants, and a School Admin does not silently inherit the Owner's. This is
deliberate — school software routinely needs "can view but not edit" variants that
inheritance hierarchies make painful. What *is* shared is the permission catalogue
and the evaluation algorithm (§4.3).

### 4.2 Role catalogue

Workspace keys match `config/edunexa.php` (11 EduNexa workspaces) plus the vendor
extra workspace. **Implemented.**

| # | Role (workspace key) | Scope | Sees / acts on | Explicitly cannot |
|---|---|---|---|---|
| 1 | **Super Admin** (`platform`) | Platform (all tenants) | Tenant/school provisioning & approvals, plans/invoices/coupons, vendors & commissions, platform users, roles/permissions/menus, audit logs, support queue, platform KPIs (optionally school-scoped, §5.4) | Act *inside* a school's academic/finance records as if staff — school operations belong to school roles; audit trail records every platform action |
| 2 | **School Owner** (`school_owner`) | Own school(s) | School profile, branches, subscription, high-level KPIs (students, staff, applications, fees collected) | Day-to-day editing (attendance, marks, fee entry) — oversight, not operations |
| 3 | **School Admin** (`school_admin`) | Own school, all branches | Full school configuration: users/roles (within tenant), admissions, academics setup, finance oversight, reports | Platform functions (other tenants, plans catalogue, vendor commissions) |
| 4 | **Principal** (`principal`) | Own school | Academic leadership: approvals, timetables, staff oversight, school-wide attendance/examination/finance summaries | Platform functions; user/permission administration beyond delegated grants |
| 5 | **Teacher** (`teacher`) | Own classes (record-scoped) | My classes, today's lessons, assignments & submissions, student attendance for own classes, grade entry for own classes | Other teachers' classes, fee records beyond delegated view, staff administration |
| 6 | **Student** (`student`) | Own records | Timetable, homework/assignments, attendance, results, fees status for self | Any other student's records; school administration |
| 7 | **Parent** (`parent`) | Linked children only | Per-child attendance, fees/receipts, homework, notices, applications for linked students (`GuardianService`) | Unlinked students — record-level restriction enforced in queries (§4.4) |
| 8 | **Accountant** (`accountant`) | Own school finance | Fee configuration/invoicing, receipts, dues/follow-ups, finance reports | Academic editing (marks, attendance), platform billing |
| 9 | **HR** (`hr`) | Own school staff | Staff directory, leave queues, recruitment/onboarding records | Student academic records beyond delegated view, platform users |
| 10 | **Librarian** (`librarian`) | Library of own school | Catalogue, issues/returns, overdue follow-ups | Finance beyond permitted fines, academic records |
| 11 | **Transport Manager** (`transport_manager`) | Fleet/routes of own school | Vehicles, routes, driver assignments, transport status | Student academics, fee collection |
| 12 | **Vendor** (`vendor`) | Own vendor profile | Catalogue, orders, settlements, support — only for schools with an active vendor–school assignment | Any school-internal data; other vendors' catalogues/orders |

### 4.3 Permission model

**Entities (implemented).** `roles` (tenant-owned, `RoleService` CRUD),
`permissions` (catalogue grouped by module), `role_permissions` (grants),
`tenant_memberships` (user↔tenant), scoped grants evaluated by
`PermissionService` (`allows`, `allowsForAction`, `scopeIdsForAction`,
`allowsResourceForAction`, `allowedNavigationPermissions`), endpoint requirements in
`route_permission_requirements`, and menu assignments (§6).

**Evaluation algorithm (normative).**

```
authorize(user, permission, scopeType, scopeId):
  1. Deny if user has no active membership in the target tenant
     (platform roles bypass via hasPlatformAccess, §4.5).
  2. Deny if the user's role(s) in that tenant lack the permission grant.
  3. If the grant is scope-bound (school / branch / class / resource),
     allow only when scopeId ∈ scopeIds(user, permission, scopeType);
     an unrestricted grant for the permission short-circuits to allow.
  4. Record-level predicates (owner, guardian link, class assignment)
     are applied as query constraints, never as post-filtering (§4.4).
```

**Inheritance rules.**

- *No implicit role inheritance.* A higher role gains a capability only by holding
  the grant. Seeded role bundles may copy grant sets at provisioning time
  (convenience), but runtime evaluation never walks a role tree.
- *Capability elevation is explicit and audited:* `RoleService::assign/syncPermissions`
  run inside tenant context; platform role/permission edits require platform access
  and write audit-log entries.
- *Super Admin exception (narrow):* platform access bypasses tenant-membership
  requirements for *platform* surfaces only. It does not manufacture school-internal
  grants; when a Super Admin opens a school-scoped screen, requests run with that
  school's tenant context and ordinary scoped checks still apply.

**Isolation rules.**

- Every tenant-owned model carries `tenant_id` and is governed by `TenantScope`;
  queries that must cross tenants call `withoutGlobalScope` explicitly and are
  confined to platform controllers/services behind `hasPlatformAccess`.
- School-bound users are additionally constrained to their assigned school(s);
  `SchoolWorkspace` refuses a `?school_id=` outside the grant (404, not silent
  fallback) for non-platform users.
- Vendor access is assignment-mediated: a vendor sees a school's marketplace only
  while a `VendorSchoolAssignment` is active.

### 4.4 Record-level restrictions (implemented patterns)

- `PermissionService::restrictStudentQuery` constrains student listings to the
  caller's permitted classes/students.
- Parent/student payloads resolve linked students through `GuardianService` and
  abort 404 for unlinked `student_id` — existence of other children's records is
  never leaked.
- Teacher dashboards derive classes from assignments, not from a school-wide roster.

### 4.5 Role lifecycle

Invite/acceptance flows create users with a role in a tenant; suspension blocks
sign-in without deleting history; role changes take effect on next request (menus
and dashboards are rebuilt per request — no stale-privilege window beyond the
current response). All lifecycle events write to the platform audit log.

---

## 5. Dashboard Implementation Strategy

### 5.1 One route, role-resolved rendering

`GET /dashboard?workspace=<key>` (`UnifiedDashboardController`) is the single entry point:

1. Resolve the user's workspace key from their role
   (`WorkspaceRegistry::edunexaKeyForRole`); the canonical `workspace` query
   parameter must match the user's role or the request is rejected (403) —
   users cannot open another role's workspace; locked workspaces in the
   switcher link to sign-in. A bare `/dashboard` redirects to the caller's
   own canonical URL, and the legacy `/dashboard/{workspace}` path form
   permanently redirects to the query-parameter form.
2. Resolve school/branch/year context (§7).
3. Obtain the role payload from `RoleDashboardService`:
   `platformDashboard()` (Super Admin), `portalDashboard()` (teacher, principal,
   accountant, HR, student, parent), `workspaceDashboard()` (librarian,
   transport, school owner, school admin) → per-role providers.
4. Build navigation/quick-actions from the DB menu system (§6).
5. Render the shared shell: hero with context chips → scope banner (platform
   only) → attention alert → KPI cards → module workspace grid → all-workspaces
   tiles → role work panel (table/list) + chart → recent activity.

### 5.2 Payload contract

Every provider returns the same shape so the blade never branches on role for
structure (only for the work-panel binding):

```php
[
  'metrics'   => [['icon','tone','value','label','hint','detailId'], ...], // KPI cards, animated count-up unless reduced-motion
  'activity'  => [['title','copy','time','icon','tone','detailId'], ...],  // recent-activity feed
  'trend' / 'schoolsByStatus' => chart points,                            // bar chart with text alternative
  // role-specific collections: todayClasses, invoices, branches, tickets, ...
]
```

KPI detail drill-down uses the shell's detail drawer keyed by `detailId`; all
values are live aggregates (counts/sums with `withoutGlobalScope` only where the
platform role legitimately aggregates cross-tenant).

### 5.3 Per-role KPIs & visualisations

| Role | Headline KPIs | Primary visualisation | Work panel |
|---|---|---|---|
| Super Admin | Schools (active/total, + new in 30d), students platform-wide, approvals pending, renewals due, MRR (by plan currency), active trials (+ past-due hint) | Schools-by-status bars; subscriptions-by-plan distribution bars; recent-schools table with scope deep-links | Recent schools; plan-mix & growth panel; voucher/ticket activity |
| School Owner | Students, staff, admission applications, fees collected/outstanding | Branch table (students/applications per branch) | Branches list |
| School Admin | Students, staff, applications, fees collected | Finance summary + trend | Operations queues |
| Principal | Attendance today, leave pending, staff present, fee collection rate | Attendance trend (5-day) | Approvals & exceptions |
| Teacher | Today's classes, assignments due, attendance marked %, pending evaluations | My classes progress | Today's lessons; my classes & courses |
| Student | Attendance %, assignments due, upcoming exams, fee balance | Courses progress bars | Due homework |
| Parent | Child attendance %, fees pending/paid, overdue invoices, assignments due | Invoice table with status tones | Per-child selector + invoices |
| Accountant | Collected today/term, outstanding dues, overdue invoices, receipts | Collection-rate donut | Dues & follow-ups |
| HR | Staff strength, leave today, open positions, pending leave | Department headcount | Leave queue |
| Librarian | Books issued, overdue items, returns today, new acquisitions | Overdue list | Catalogue/issues |
| Transport Manager | Vehicles active, routes running, students transported, maintenance due | Route status list | Fleet & routes |
| Vendor | Orders, revenue, pending fulfilment, settlements due | Orders table | Catalogue/orders/settlements |

### 5.4 School scoping on the platform dashboard (implemented)

Super Admins may scope the platform dashboard to one school via the top-bar school
switcher (`?school_id=`). In scope, headline metrics describe that school
(students, staff & users, active branches, school status) while platform queues
(approvals, renewals, tickets) remain platform-wide and labelled as such. The
scope is announced in four places — hero chip, scope banner, sidebar context card
(*Scope · {school} · {branch} · {year}*), and the notifications feed — and the
recent-schools table deep-links each row into scope with an "In scope" badge.
Clearing the switcher returns to honest platform-wide numbers.

### 5.5 Performance & degradation rules

- Aggregates are single grouped queries (`COUNT/SUM` with indexes on
  `tenant_id, school_id, status, created_at`), never N+1 model loops; lists are
  `limit`-ed (recent activity ≤ 6–30 rows).
- Every provider is failure-isolated: a broken sub-query degrades its widget to an
  explicit zero/empty state, never a 500 for the whole dashboard.
- Menu items are cached per role with versioned invalidation and permission
  verdicts are memoized per request (§6.4); KPI payloads are *not* cached in the
  monolith today (database cache store) — Redis-backed short-TTL caching is the
  planned scale-out (§8.3).

### 5.6 Screen-level dashboards

Non-`/dashboard` module screens (admissions, attendance, finance, vendor,
marketplace, super-admin modules) reuse the same shell view-model via
`DashboardShell::build`; each controller supplies workspace + payload only.
Module screens enforce their own endpoint permissions regardless of menu state.

---

## 6. Dynamic Sidebar Menu Architecture

### 6.1 Data model (implemented)

| Table | Contents |
|---|---|
| `workspace_menu_items` | Menu catalogue: label, icon, route/params, section, placement (`nav`, …), sort order, `primary` flag, optional required permission |
| `role_menu_items` | Assignments: role × menu item × placement × position × `is_primary` |
| Roles/permissions tables | Drive both grant checks and `allowedNavigationPermissions` filtering |

Menus are **database-driven**: Super Admins curate them in the platform
Roles & Permissions module (create/reorder items, assign to roles, mark a primary
module, bind permissions). The sidebar any user sees is generated per request —
no code deploy is needed to add a module to a role's sidebar.

### 6.2 Generation flow

```
WorkspaceRegistry::navigation(workspace, request)
  → MenuService::getWorkspaceNavigation(role, request)
      1. Load role's assigned items for the placement, ordered by position.
      2. Filter by allowedNavigationPermissions(user, item permissions)
         — an item bound to a permission the user lacks is omitted entirely.
      3. Resolve routes (named routes + params), mark the primary item.
      4. Group by section; ungrouped items fall into a "Workspace" group.
  → components/app-sidebar renders groups, parent/child flyouts,
    badges, active states (aria-current), collapsed-rail and mobile-drawer variants.
```

Fallback: workspaces without DB assignments (e.g. vendor's bespoke portal groups,
or while menus are being seeded) supply navigation from config/controller code
through the same shell shape — the component never knows the difference.

### 6.3 Behavioural contract (implemented in shell JS/CSS)

- **Collapsed rail (72px):** icon-only with tooltips; every link/button carries an
  explicit `aria-label` because visible labels are removed at this width.
- **Mobile drawer (≤1024px):** off-canvas with scrim; closed drawer is `inert`
  (removed from tab order and the accessibility tree); opening moves focus to the
  close button, Escape/scrim/close restores focus to the toggle.
- **Menus inside the sidebar** (workspace switcher, nav flyouts) implement the
  APG menu-button pattern: `aria-expanded`, Arrow/Home/End navigation, Escape
  refocuses the trigger.
- **Focus visibility:** inset teal ring inside sidebar surfaces (the global
  outline is invisible on navy), 44px-class targets (≥36px compact), 2px+ focus
  indicators everywhere.
- **Recheck on navigation:** clicking a stale/hidden item still hits server-side
  route permission checks (§4.3); menu changes apply on the next full request.

### 6.4 Cache & invalidation (implemented)

`MenuService::getMenuItemsForRole` caches the raw assigned menu items per
`(version, role, platform|standard)` for 10 minutes
(`menu-items:v{version}:{role}:{variant}`). All menu mutators
(`createMenuItem`, `assignToRole`, `syncRoleMenuItems`) bump the shared version
key, orphaning stale entries without a flush; the TTL is the backstop for any
writer bypassing the service. Permission filtering itself still runs per request
against live grants, so grant changes need no menu invalidation.
`PermissionService::allows()` / `scopeIds()` are memoized per request (keyed by
tenant + user + permission + scope), and `clear()` — already invoked by every
`RoleService` mutation path — purges both the cross-request `rbac:` key and the
in-request memo. Moving the cache store to Redis (§8.3) upgrades both layers
without code changes.

---

## 7. Multi-Tenancy & Context Resolution

- `TenantContext` (request-scoped) + `TenantScope` (global Eloquent scope) give
  row-level isolation by default. Memberships gate which tenants a user may enter.
- `SchoolWorkspace::current()` resolution order: explicit `?school_id=`
  (validated against platform access or the user's own school; 404 otherwise) →
  active tenant's school → user's school (membership-verified) → first accessible
  school (platform users) → inert placeholder school (public/demo routes).
- Branch and academic-year selection follow the same validate-or-404 pattern.
- Top-bar switchers (tenant, school) and the sidebar workspace switcher are the
  only UI affordances that change context; each is a plain GET/POST round-trip so
  state is shareable, bookmarkable, and back-button safe.

---

## 8. Modern Technical Trends & Evolution Path

The architecture is a **modular monolith today, service-ready tomorrow**. Nothing
in §4–§7 changes when contexts are extracted; only transports do.

### 8.1 Modular monolith → microservices (planned)

- Extract in order of independent scaling/ownership: **Notifications/comms**,
  **Marketplace/vendors**, **Payments/subscriptions**, then **Academics**.
- Prerequisites already in place: bounded contexts with service-layer seams,
  tenant-scoped data access, DB-driven menus/permissions (no code-coupled routing
  to roles), and a single shell contract.
- Extraction rules: versioned JSON APIs (`/api/v1`, Eloquent API Resources),
  domain events on the internal bus (`TenantProvisioned`, `FeePaid`,
  `TicketOpened`…), outbox pattern for cross-service writes, and per-service
  databases only after the event contracts are stable. The monolith remains the
  reference deployment until a context's load or team boundary justifies the split.

### 8.2 Real-time updates (partial → planned)

- Foundations present: notifications feed in the shell (tasks/notifications derived
  from live payloads), database-backed queues, audit-grade event trails.
- Target: Laravel Broadcasting (Reverb/Pusher) with **private tenant channels**
  (`tenant.{id}.school.{id}`), echo clients for ticket replies, fee receipts,
  attendance submissions, and transport ETAs; presence channels for support.
  Channel authorization reuses `PermissionService` — realtime never widens access.
- Graceful degradation: broadcasts are enhancements over the polling-free server
  render; disconnected clients simply see data on next navigation.

### 8.3 Scaling & cloud-native operation (partial)

- Current defaults are single-node friendly (`QUEUE_CONNECTION=database`,
  `CACHE_STORE=database`, `SESSION_DRIVER=database`, `BROADCAST_CONNECTION=log`)
  with Redis client config already present (`REDIS_*`).
- Production target: Redis for cache/sessions/queues/broadcast, stateless app
  nodes behind a load balancer, dedicated queue workers (imports, notifications,
  report generation, receipt rendering), compiled Vite assets on CDN, database
  read replicas for dashboard aggregates, and PgBouncer-style pooling as needed.
- Twelve-factor hygiene: config via environment (`.env.example` is the contract),
  immutable releases, health checks, structured logs, and the platform audit log
  as the immutable business trail. Deployment via Laravel Cloud or containers is
  supported by the same build (Vite + Composer artefacts).

### 8.4 Security posture (implemented + planned)

Implemented: MFA email challenges + recovery codes, session revocation per device,
rate-limited auth endpoints, hashed tokens kept out of public markup, CSRF on all
mutating forms, permission-filtered navigation with server rechecks, audit logging
of platform actions. Planned: WebAuthn/passkeys, anomaly alerts on permission
changes, automated permission-diff reports for scheduled access reviews.

---

## 9. Core Data Model (outline)

`tenants`, `schools`, `branches`, `academic_years`, `classes`, `users`,
`tenant_memberships`, `roles`, `permissions`, `role_permissions`,
`workspace_menu_items`, `role_menu_items`, `route_permission_requirements`,
`students`, `guardians` (+ links), `staff`, `admission_applications`,
`attendance_sessions/records`, `assignments/submissions`, `fee_invoices`,
`transactions`, `receipts`, `subscriptions`, `subscription_plans`,
`subscription_coupons`, `vendors`, `vendor_school_assignments`, `products`,
`marketplace_orders`, `vendor_settlements`, `support_tickets`, `audit_logs`,
`notifications`. Tenant-owned tables carry `tenant_id` (+ `school_id` where
school-scoped) with composite indexes leading on tenancy columns.

---

## 10. Non-Functional Requirements

| Dimension | Requirement |
|---|---|
| Performance | Dashboard TTFB budget ≈ 800 ms p95 (warm cache) · menu resolution ≤ 1 query tree + cache · KPI aggregates indexed, ≤ 30-row lists |
| Accessibility | WCAG 2.2 AA: 4.5:1 text contrast (both themes), visible focus incl. on dark sidebar, ≥ 24px targets (44px for primary actions), full keyboard operation, `prefers-reduced-motion` respected (incl. in-app setting) |
| Theming | Light/dark via `data-theme` + `color-scheme` property; system preference is only the initial default |
| Reliability | Dashboard widgets fail isolated; public/demo routes render without a database |
| Security | Deny-by-default RBAC (§4), tenant isolation tests per release, audit-logged privilege changes |
| Operability | Queue workers + scheduler for renewals/digests; structured logs; feature flags per tenant (plan-gated modules) |

---

## 11. Implementation Roadmap & Status

| Phase | Scope | Status |
|---|---|---|
| 1 | Unified shell + 12 workspace dashboards + DB-driven menus | **Implemented** |
| 2 | Scoped permissions (school/branch/class/record), guardian record restrictions | **Implemented** |
| 3 | Super Admin school-scoped dashboard metrics + scope transparency UI | **Implemented** |
| 4 | Menu/permission caching with versioned invalidation (Redis-ready) | **Implemented** — version-keyed menu-items cache (10-min TTL backstop) + per-request permission memoization, purged via existing `clear()` hooks |
| 5 | Realtime notifications/tickets/transport via broadcasting | Partial — feed + queues ready; transports at `log` today |
| 6 | Service extraction (comms → marketplace → payments), API v1, domain events/outbox | Planned |
| 7 | Passkeys, access-review reporting, read-replica dashboard aggregates | Planned |

**Acceptance checks per role (excerpt):** a Teacher never sees fee-taking actions;
a Parent with two children sees only linked records and can switch child context;
a Super Admin without a selected school sees platform-wide numbers labelled as
such, and selecting a school visibly rescopes metrics, sidebar context, and feed;
removing a permission in Roles & Permissions removes the corresponding sidebar
item on the affected role's next navigation — and direct URL access still 403s.

---

## Appendix — Key Implementation References

| Concern | Location |
|---|---|
| Workspace catalogue (11 + vendor) | `config/edunexa.php`, `app/Support/WorkspaceRegistry.php` |
| Unified dashboard entry | `app/Http/Controllers/UnifiedDashboardController.php` (`index`, `payloadFor`, `platformPayload`) |
| Per-role dashboard data | `app/Services/RoleDashboardService.php` |
| Shell view-model | `app/Support/DashboardShell.php`, `resources/views/layouts/edunexa.blade.php` |
| Sidebar component | `resources/views/components/app-sidebar.blade.php`, `resources/css/edunexa.css` |
| Menus | `app/Services/MenuService.php` (`getWorkspaceNavigation`, `syncRoleMenuItems`) |
| Permissions | `app/Services/PermissionService.php`, `app/Services/RoleService.php` |
| School/branch/year context | `app/Support/SchoolWorkspace.php`, `TenantContext` / `TenantScope` |
| Super Admin modules (menus, roles, schools) | `app/Http/Controllers/SuperAdminController.php`, `resources/views/super-admin/` |
| Guardian record linkage | `app/Services/GuardianService.php` |
