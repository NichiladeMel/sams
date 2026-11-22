# SAMS Applicant MVC — Batch 06: Full Application Edit

**Starting Git commit:** `5018792`. This batch changes only Applicant routes, controllers, views, models, assets, tests and documentation. No schema, Auth, Router or Board changes.

## API contract

- `GET /api/applicant/applications-v2/{id}/edit` returns application-scoped configuration, `permissions`, active template metadata, existing selections and `X-CSRF-Token`.
- `POST /api/applicant/applications-v2/{id}/edit` accepts `multipart/form-data`, `preferences` (JSON integer list), `categories` (JSON integer list), `details` (JSON field-ID/string map), optional `document_{fieldId}` files and an `X-CSRF-Token` header.
- `GET /applicant/applications/{id}/edit` is a role-guarded MVC page.

## Non-negotiable checks

1. No authenticated request: 401 API / redirect web. Wrong role: 403.
2. Foreign or nonexistent application: 404; no data is disclosed.
3. A submitted application can only be edited in its first 24 hours **while its round is open** and it has no official processing, fraud or enrollment restriction.
4. Permission checked again under row-level lock inside a transaction before every write.
5. School/category/field IDs belong to original round/template; required answers and documents validated server-side.
6. File uploads limited to PDF/JPEG/PNG, 5 MB, field-specific allowed types and private storage.
7. On DB failure, rollback and delete only newly moved files; on success, clean replaced files only if no longer referenced.

## QA status

- Patch replay / PHP lint / JavaScript syntax / source contracts: automated locally.
- Live MySQL edit success, temporary 24-hour fixture, multipart replacement, external browser, concurrency and malicious upload edge cases: **NOT VERIFIED** in package build. Require isolated `sams2qa` QA testing before GitHub push.

## Important implementation note

Changing categories deactivates associated data/document responses; the parent `response` row is intentionally retained because official verification tables can reference it. No permanent change to the main database or shared schema is made by this package.
