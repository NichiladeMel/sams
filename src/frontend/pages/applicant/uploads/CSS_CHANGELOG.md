# SAMS CSS Refactor Change Log

## Goal
Remove repeated CSS while keeping the current HTML/JavaScript class names working.

## New shared files
- `global.css`: design tokens, resets, base typography, common utilities.
- `layout.css`: Applicant Portal shell, container, sidebar, default mobile topbar, mobile sidebar behavior.
- `components.css`: page header, buttons, cards, summary cards, info label/value pairs, badges, forms, alerts, empty/loading states and modals.

## Page files changed
- `dashboard.css`: now keeps Dashboard-only grid, full desktop topbar/profile menu, progress, dashboard lists and quick actions.
- `application.css`: now keeps filters, application card structure and application progress tracker.
- `children.css`: now keeps child cards, child status area and child-specific form helpers.
- `appeal.css`: now keeps appeal cards, appeal form layout, details and appeal timeline.
- `create-application.css`: now keeps wizard/stepper, selection cards, documents and review UI.
- `notifications.css`: now keeps notification filters/cards/unread styling.
- `profile.css`: now keeps profile summary/profile grid/profile-only overrides.
- `view-application.css`: now keeps official-document layout and print styles.
- `landing.css`: now keeps only public Landing-page styles; shared tokens/base/button rules moved to `global.css`.

## Compatibility decisions
1. Existing HTML class names were NOT renamed in this refactor, to avoid breaking current HTML/JS.
2. `profile.css` still overrides `.summary-card` because the current Profile HTML uses that class for the profile summary. Later, when HTML is refactored, rename it to `.profile-summary-card`.
3. Dashboard keeps its current desktop `.topbar` behavior as a page override. Other Applicant pages keep the shared mobile-only `.topbar`. Later, when shared PHP markup is refactored, these can be unified.
4. `application.css` and `create-application.css` both still use `.step` because existing HTML/JS depend on it. Later rename to `.progress-step-item` and `.wizard-step` when HTML/JS are updated.
5. Landing keeps its existing `--color-*` references through aliases defined in `global.css`; no mass HTML/CSS rename was required.
6. Default shared `.container` is now 1100px. Existing pages that need a narrower width keep a page override. New markup should prefer `.container-narrow`, `.container-medium`, `.container-wide`, or `.container-document`.

## Required CSS load order
For Applicant Portal pages:
```html
<link rel="stylesheet" href="../assets/css/global.css">
<link rel="stylesheet" href="../assets/css/layout.css">
<link rel="stylesheet" href="../assets/css/components.css">
<link rel="stylesheet" href="PAGE.css">
```

For Landing and View Application, load `global.css` first and then the page stylesheet. `components.css` is also required if those pages use shared `.btn`, `.badge`, `.summary-grid` or other shared components.
