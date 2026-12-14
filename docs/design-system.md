# EduNexa Design System — Calm Command Center

Direction: one shell, many workspaces. Dense enough for ERP work, visually
calm and predictable. Release 1 changes **presentation before interaction**:
existing URLs, labels, form fields and primary action locations are
unchanged. Innovation lives in non-disruptive shell layers.

## Ownership (no duplicate primitives across namespaces)

| Namespace | Owns | Notes |
| --- | --- | --- |
| `components/ui/*` | All generic primitives: `badge`, `button`, `card`, `input`, `select`, `checkbox`, `radio`, `search`, `filter-bar`, `breadcrumb`, `pagination`, `modal`, `drawer`, `toast`, `alert`, `avatar`, `empty-state`, `loading-state`, `error-state`, `stat`, `kpi`, `list`, `list-item`, `timeline`, `tabs`, `dropdown`, `table`, `bulk-bar`, `command-palette`, `page-header` | Canonical for every module. Former `edunexa.*` primitives and `ui.bootstrap-*` variants were deleted; callers were repointed to these files. |
| `components/edunexa/*` | Shell composites only: `topbar`, `module-card`, `workspace-tile` | Workspace-specific composition, not generic primitives. |
| `components/app-sidebar`, `components/tenant-switcher` | The single sidebar and tenant/school switchers | Used by `layouts/edunexa` for every portal. |
| `components/rd/*` | School-admin record dialogs/lists | Module-owned records UI; not part of the shared primitive set. |

One confirmation system exists: `form[data-confirm]` → the shared
`window.LarevionUI.confirm` dialog in `resources/js/app.js`. The former
Bootstrap modal (`ui.bootstrap-confirmation` + `super-admin.js` Modal wiring)
was removed. One toast system: `window.LarevionUI.toast` via
`workspace-toasts.js` and the flash partial.

CSS ownership follows the same split: `resources/css/app.css` holds the
`--ui-*` tokens and `ui-*` primitives (plus module styles);
`resources/css/edunexa.css` (imported by `edunexa.js`) holds the `ex-*` shell.
Both are loaded by the shell layout; neither is dead code.

## Inventory status

| Primitive | Component | Status |
| --- | --- | --- |
| App shell | `layouts/edunexa` | ✅ single shell for all portals |
| Sidebar | `x-app-sidebar` | ✅ collapse + mobile drawer |
| Top bar | `x-edunexa.topbar` | ✅ + Display preferences menu |
| Workspace switcher | sidebar switcher + `x-tenant-switcher` | ✅ |
| Breadcrumbs | `x-ui.breadcrumb` | ✅ (map and list item shapes) |
| Page header | `x-ui.page-header` | ✅ optional contextual-help drawer |
| KPI card | `x-ui.kpi`, `x-ui.stat` | ✅ |
| Data table | `x-ui.table` | ✅ + bulk bar, select-all |
| Search/filter bar | `x-ui.filter-bar` | ✅ + saved views |
| Form field / Select | `x-ui.input`, `x-ui.select` | ✅ |
| Modal / Drawer | `x-ui.modal`, `x-ui.drawer` | ✅ |
| Toast | `x-ui.toast` + flash partial | ✅ |
| Badge | `x-ui.badge` | ✅ status/variant/tone aliases |
| Empty / Loading / Error | `x-ui.empty-state`, `x-ui.loading-state`, `x-ui.error-state` | ✅ |
| Pagination | `x-ui.pagination` | ✅ |
| Confirmation dialog | `LarevionUI.confirm` | ✅ single system |
| Activity timeline | `x-ui.timeline` | ✅ adopted on dashboard activity |
| Bulk bar | `x-ui.bulk-bar` | ✅ confirm + `cc:bulk-action` event |
| Command palette | `x-ui.command-palette` | ✅ ⌘K/Ctrl+K |

## Innovation layers (non-disruptive)

- **Command palette** — ⌘K/Ctrl+K anywhere in the shell. Items are harvested
  from the already permission-filtered sidebar, workspace switcher and
  top-bar quick actions; no new endpoint or permission surface. Arrow keys,
  Home/End, Enter, Esc; ARIA combobox/listbox pattern.
- **Recently used** — palette selections and sidebar navigations are kept in
  `localStorage` (`cc-recents`, newest first, max 6) and shown first.
- **Saved filters/views** — `x-ui.filter-bar` forms (`[data-cc-filter-bar]`)
  persist named field sets per path (`cc-views:<path>`) on the device and
  reapply them from the views select. The underlying GET form is unchanged.
- **Role-specific quick actions** — the existing top-bar “Create” menu items
  (built per role by the shell view-model) are indexed by the palette.
- **Inline table actions + bulk operations** — `x-ui.table` row actions stay
  in place; checkbox selection reveals `x-ui.bulk-bar`, every action requires
  explicit confirmation, then a cancelable `cc:bulk-action` CustomEvent
  (`{action, label, ids}`) is dispatched for the owning module. No endpoint
  is assumed by the bar itself.
- **Activity timeline** — `x-ui.timeline` renders record activity (dashboard
  school-admin activity adopted in release 1).
- **Progressive loading** — `x-ui.loading-state` skeleton rows honour
  reduced-motion; KPI counters already animate progressively.
- **Contextual help** — `x-ui.page-header` can open an `x-ui.drawer` help
  panel (adopted on Schools & branches).
- **Personalizable cards** — any element with `[data-cc-widget="key"]` can be
  hidden per device (`cc-hidden-widgets`); “Reset” in the Display menu clears
  personal layout preferences. Per-widget hide controls are a later release.
- **Accessibility preferences** — Display menu in the top bar: density
  (comfortable/compact) and motion (full/reduced), persisted in
  `localStorage` (`cc-density`, `cc-motion`) and applied pre-paint by
  `partials/workspace-theme.blade.php`. OS `prefers-reduced-motion` is the
  default when no preference is stored.

## Tokens

Defined in `app.css` (`:root`, Calm Command Center section): `--ui-space-*`,
`--ui-control-h(-sm)`, `--ui-row-pad-*`, `--ui-focus-ring`, `--ui-header-h`,
on top of the existing `--ui-*` colour/elevation tokens. Density compact
shrinks controls/rows; `html[data-motion="reduced"]` neutralises transitions
and animations. Status colour is never the only signal — badge labels carry
the meaning as text.

## Migration notes

- Prefer `route()` names and existing labels/fields exactly as before;
  component renames are internal (`x-edunexa.card` → `x-ui.card`, etc.).
- New pages should start from `x-ui.page-header` + `x-ui.filter-bar` +
  `x-ui.table` instead of module-specific toolbars, adopting incrementally.
- Deprecated and deleted in release 1: `ui.bootstrap-breadcrumbs`,
  `ui.bootstrap-empty`, `ui.bootstrap-stat`, `ui.bootstrap-confirmation`,
  and the duplicate `edunexa.*` primitives listed above.
