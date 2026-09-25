# SAMS PHP Refactor Change Log

## Goal
Refactor the Applicant backend around the real SAMS `schema(3).sql`, while keeping the current frontend API filenames/actions and response shapes compatible.

## New shared backend files

### `config.php`
Now contains:
- `BASE_URL`
- `ROOT_PATH`
- database settings
- one centralized development-authentication flag
- one development Applicant ID
- upload path
- 5 MB upload limit

### `api.php`
New reusable JSON response helpers:
- `samsJsonResponse()`
- `samsJsonSuccess()`
- `samsJsonError()`

### `db.php`
No endpoint contains its own host/user/password block anymore.
All Applicant backend files use `samsDbConnect()`.

### `auth.php`
Authentication is centralized.
The old files used different local fallbacks (`1`, and View Application even used `2`).
Now one development fallback is controlled by:
- `SAMS_DEV_AUTH_BYPASS`
- `SAMS_DEV_APPLICANT_ID`

`auth.php` also verifies that the Applicant:
- exists,
- is not soft-deleted,
- is active.

## Mock-data policy
Backend database-failure mock responses were removed from:
- Appeals
- Applications
- Children
- Create Application
- Notifications
- Profile

The UI already exists, so backend errors now surface as actual errors instead of silently showing fake records.

## `children.php`
Important schema correction:
- `child.gender` stores `M/F`, but the current HTML sends `Male/Female`.
- `applicant_child.relationship` stores `M/F/G`, but the current HTML sends `Mother/Father/Guardian`.

The API now converts display values to schema codes when saving and converts codes back to display values when reading.

Other changes:
- uses shared DB/auth,
- validates required values,
- validates date,
- respects schema field lengths,
- catches duplicate birth-certificate numbers,
- returns only the latest non-deleted application for the child to avoid duplicate child cards.

### Child delete safety
`child.is_deleted` is global to the child.
The seed data proves one child can have multiple guardians.
Soft-deleting that row would hide the child from every guardian.

The current `applicant_child` table has no soft-delete columns, so `children.php` now prevents global deletion when multiple guardians are linked. A future schema decision is needed for "hide only from my portal".

## `create-application.php`
This file received the largest correctness fix.

### Fixed schema mismatches
The old code incorrectly used:
- `data_field.id`
- `data_field.name`
- `document_field.id`
- `document_field.name`
- `document_field.accepted_types`
- `response_id`

Those columns do not exist in the current schema.

The new code correctly uses:
- `field.field_id`
- `field.label`
- `data_field.data_type`
- `document_field.document_type`
- composite key `(application_id, field_id)` for:
  - `response`
  - `data_response`
  - `document_response`

### Initial wizard data
Now loads:
- current/upcoming admission round,
- Applicant children,
- institutions participating in that round,
- categories belonging to the round's application template,
- data fields for that template,
- document fields for that template.

Important seed-data note:
`seed(3).sql` currently configures forms/categories/fields for Application Template 1. If a newer active round uses Template 2 without its own form configuration, the API will correctly return empty configured-field/category arrays rather than inventing data.

### Submission validation
Now validates:
- round exists and is not complete,
- child belongs to Applicant,
- no duplicate child+round application,
- school-preference limit,
- every selected school participates in the round,
- every selected category belongs to the round template,
- every submitted data/document field belongs to the template,
- required documents exist,
- maximum upload size,
- allowed MIME types.

### Upload handling
Documents are stored under:
`/uploads/applications/{application_id}/`

Allowed:
- PDF
- JPEG
- PNG

If the transaction fails after a file is moved, moved files are removed during rollback cleanup.

## `dashboard.php`
Dashboard HTML is no longer served by `dashboard.php`.
After the HTML refactor:
- `Dashboard/index.php` serves the page.
- `Dashboard/dashboard.php?action=get_data` is API-only.

The local Dashboard auth bypass and local DB credentials were removed.

## `application.php`
Now:
- uses shared auth/DB,
- filters soft-deleted rows,
- checks both the enrollment table and `enrolled_institution_id`,
- preserves the existing frontend payload.

## `appeal.php`
Now:
- uses shared auth/DB,
- removes DB-failure mock records,
- validates allowed appeal types,
- verifies the Applicant is actually enlisted on the selected list,
- filters soft-deleted application/list/child rows,
- preserves current actions:
  - `get_appeals`
  - `get_lists`
  - `submit_appeal`

## `landing.php`
Fake admission-round data was removed.
The public endpoint now reads the current/upcoming non-completed round from MariaDB and keeps the existing Landing JS response shape:
`{ status: "success", data: ... }`

## `notifications.php`
Uses shared auth/DB and real MariaDB data.
Read/unread remains in `localStorage` because the current `notification_log` schema has no `is_read` field.

## `profile.php`
Uses shared auth/DB and adds server-side validation for:
- required profile fields,
- phone format,
- email format,
- database field lengths,
- password confirmation,
- minimum password length.

## `view-application.php`
Removed the local development bypass and now uses the shared Applicant auth.
The response query continues to follow the real composite response schema:
`(application_id, field_id)`.

## `view-document.php`
Removed the local Applicant-ID bypass.
Now:
- uses shared auth/DB,
- verifies Applicant ownership,
- verifies the physical file is inside `/uploads/`,
- detects MIME type from the actual file,
- only displays PDF/JPEG/PNG inline,
- blocks path traversal,
- disables caching of Applicant documents.

## `index.php`
Updated to the HTML refactor structure:
redirects to `/sams_applicant/Landing/`.

## Compatibility decisions
1. Backend filenames are unchanged so current JavaScript fetch calls still work.
2. Current action names are unchanged.
3. Existing JSON shapes were preserved where the supplied JavaScript depends on them.
4. PHP page entry files remain `index.php` from the HTML refactor.
5. Page-level login redirects are not invented yet because Login/Signup implementations were not supplied.
6. API authentication is ready now; development mode remains centralized in `config.php`.

## Before production
Change:
```php
define('SAMS_DEV_AUTH_BYPASS', true);
```
to:
```php
define('SAMS_DEV_AUTH_BYPASS', false);
```

after the real Applicant login flow stores:
```php
$_SESSION['applicant_id']
```
