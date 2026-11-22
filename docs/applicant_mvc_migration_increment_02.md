# Applicant MVC Migration — Batch 02: My Children

## Base and scope

Base: `adeesha/applicant-migrations` at `617eb18` (Batch 01 pushed).
Preserves the legacy My Children list, Add Child, Edit Child, Details and Remove Child UI and data contracts.
New code only under `src/app/`, `src/public/assets/`, `tests/` and `docs/`.
Does **not** alter shared Auth, Router, schema, Board or legacy controllers.

## New URLs

- `GET /applicant/children`
- `GET /applicant/children/add`
- `GET /applicant/children/{id}`
- `GET /applicant/children/{id}/edit`
- `GET /api/applicant/children-v2` — JSON array, `X-CSRF-Token` header
- `POST /api/applicant/children-v2` — `application/x-www-form-urlencoded` (`action=add|edit|delete`), header `X-CSRF-Token`

This is a **parallel v2 route**, not a legacy cutover. Keep the original route for parity testing.

## Preserved rules

- Applicant JWT role and child ownership from authenticated `sub`.
- PDO prepared statements, transaction for child creation + guardian relation, edit and soft delete.
- Unique 6-character birth certificate number, required fields, date/enum validation.
- Removing a child with an active application or multiple guardian links returns HTTP 409.
- No permanent child deletes or new database tables.
- Validation errors use standard `Response::json` envelope.
- JSON data is written to the DOM via `textContent`.
- Added CSRF token tied to current JWT; browser must fetch children first, then send header with write requests.

## Validation required on local Windows QA Docker

**Important:** Batch 01 QA container currently mounts a **temporary copy** of `src/` from its creation time. After applying this batch to `SAMS_2.0`, copy only the *new changed* `src/` tree into the existing QA copy (no database reset), or create another isolated QA stack. Do not assume the current container automatically sees these changes.

Checklist:

1. PHP syntax: `php -l` for modified/new PHP files; JS `node --check` for new/modified JS.
2. Source contract: `php tests/applicant/children-mvc-source-test.php`.
3. Anonymous API GET/POST: 401; anonymous pages: 302. Board role: 403.
4. Authenticated GET returns every linked active child; compare list and application statuses against old implementation.
5. Same-origin authenticated GET exposes a non-empty `X-CSRF-Token` header. POST without/wrong token returns 403 without DB changes.
6. POST add -> 201, child + applicant_child linked in one transaction; duplicate certificate -> 409; validation -> 422.
7. POST edit own child -> 200; foreign child -> 403, no DB changes.
8. POST delete with active application -> 409; with multiple guardians -> 409; sole child without application -> 200, only soft deleted.
9. Browser `/applicant/children`, Add, Details, Edit, Remove actions. Check zero-children and multiple children.
10. Compare old/new endpoint behaviors on disposable test records. **Do not cut over old routes yet.**

Known limitations: full browser and database CRUD testing were not run in the generation environment; user environment must verify. Cosmetic responsive issues stay in later refinement. Other Applicant modules are not yet migrated. Current dashboard child counts reflect at most three children from Batch 01 model (tracked refinement/consistency issue).
