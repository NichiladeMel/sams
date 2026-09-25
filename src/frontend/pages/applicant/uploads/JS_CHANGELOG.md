# SAMS JavaScript Refactor Change Log

## Goal
Make the Applicant JavaScript consistent with the completed CSS, HTML and PHP refactors while keeping the project fully Vanilla JavaScript.

## New shared JavaScript files

### `assets/js/sams.js`
Centralizes:
- project `BASE_URL`,
- Applicant page routes,
- backend endpoint URLs,
- JSON fetch/error handling,
- a small HTML escaping helper.

This removes repeated hard-coded URLs from individual page scripts.

### `assets/js/layout.js`
Contains the shared Applicant mobile-sidebar behavior.

The duplicated mobile-navigation functions were removed from:
- Dashboard
- Applications
- Create Application
- Children
- Appeals
- Notifications
- Profile

Landing keeps its own mobile navigation because it is a separate public layout.

## Page-entry integration
Each PHP page entry now exposes:

`data-base-url="<?= BASE_URL ?>"`

on the `<html>` element.

All pages load:

`assets/js/sams.js`

before their page-specific JavaScript.

Applicant Portal pages also load:

`assets/js/layout.js`

before their page-specific JavaScript.

## Route corrections

### View Application
All Applicant pages now use:

`/Applications/view-application/?application_id=ID`

instead of old routes such as:

`/application/view/ID`

### Secure document viewer
View Application now links to:

`/Applications/view-application/view-document.php?application_id=ID&field_id=ID`

The old JS used `../view-document.php`, which moved one directory too high.

### Create Application
Child cards now use:

`/create-application/?child_id=ID`

Create Application reads this `child_id` and automatically preselects that child when it belongs to the Applicant.

### Removed unsupported routes
The supplied codebase does not currently contain:
- `/application/edit/{id}`
- `/enrollment/view/{id}`
- `/child/view/{id}`
- `/add-child`

The new JavaScript does not invent those endpoints.

Draft applications currently use **View Draft** and open the read-only Application page until a real edit-application workflow is implemented.

Dashboard child links use the real Children page.

## Safer rendering
Dynamic database/user-facing text was tightened:

- Children cards are built with DOM methods and `textContent`.
- Create Application selection/review UI is built with DOM methods and `textContent`.
- View Application uses DOM methods and `textContent`.
- Landing admission cards use DOM methods and `textContent`.
- Applications and Dashboard escape dynamic values where HTML templates are still useful.

Appeals and Notifications preserve compatibility with the current PHP endpoints, which already escape specific fields used inside their remaining templates.

## `children.js`
Changes:
- duplicate mobile-menu code removed,
- shared API helper used,
- View Application route fixed,
- Start Application route fixed,
- child name is no longer inserted into inline `onclick`,
- generated buttons now use event listeners,
- backend validation/error messages are shown to the user.

## `create-application.js`
Changes:
- duplicate mobile-menu code removed,
- supports `?child_id=...` preselection,
- school/category IDs normalized as numbers,
- empty configuration states added,
- selectable cards support keyboard Enter/Space,
- DB labels/names rendered safely,
- file checks match the PHP backend:
  - maximum 5 MB,
  - PDF/JPEG/PNG,
- review screen uses DOM rendering instead of raw DB values in template strings,
- shared endpoint/error handling used.

## `application.js`
Changes:
- duplicate mobile-menu code removed,
- all internal routes corrected,
- non-existent edit/enrollment links removed,
- Draft uses **View Draft**,
- dynamic text escaped,
- progress logic simplified to the statuses currently returned by PHP.

## `dashboard.js`
Changes:
- shared layout JS owns the mobile sidebar,
- Dashboard JS now keeps only Dashboard-specific profile-menu behavior,
- broken/non-existent routes removed,
- greeting changes between morning/afternoon/evening,
- Draft progress no longer claims individual wizard steps were completed because the current DB does not store that information,
- dynamic Applicant/database text is rendered more safely.

## `appeal.js`
Changes:
- duplicate mobile navigation removed,
- shared endpoints used,
- generated View Details buttons use event listeners,
- shared error handling used,
- current PHP escaping behavior preserved.

## `notifications.js`
Changes:
- duplicate mobile navigation removed,
- View Application route fixed,
- Applications route fixed,
- malformed localStorage read-state data is safely reset,
- notification IDs are normalized to numbers,
- read/unread continues to use localStorage because the schema has no `is_read`.

## `profile.js`
Changes:
- duplicate mobile navigation removed,
- shared API helper/endpoints used,
- backend error messages are surfaced,
- existing edit/profile/password hooks preserved.

## `view-application.js`
Changes:
- shared API/route helpers used,
- document link path fixed,
- backend `Round Completed` status supported,
- PHP-provided religion label used,
- submission date formatted for display,
- DB values rendered with `textContent`.

## `landing.js`
Changes:
- public mobile navigation remains page-specific,
- shared backend request helper used,
- admission-round values rendered with `textContent`.

## Compatibility
All current inline HTML handlers were preserved, including:
- `applyFilters`
- `markAllAsRead`
- `openChildModal`
- `handleChildSubmit`
- `executeDelete`
- `showFormView`
- `openConfirmationModal`
- `executeAppealSubmission`
- `enableEditMode`
- `handleProfileUpdate`
- `enablePasswordMode`
- `handlePasswordChange`
- Create Application wizard functions.

The scripts remain normal browser scripts rather than ES modules, so those named functions remain accessible to the existing HTML.
