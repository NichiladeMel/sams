# SAMS Applicant MVC — Batch 03: Schools

## What migrated
- Applicant-only directory page at `/applicant/schools` and school details at `/applicant/schools/{id}`.
- School search (name/address/email), admission-round and status filters, card/list toggle, pagination.
- School detail overview, admission rounds, contact tabs, accessible text rendering, not-found states.
- Authenticated read-only `GET /api/applicant/institutions-v2`, backed by a PDO model; response envelope through `Response::json()`.
- Existing `dev` public `/schools`, shared Auth/Router, Board, schema, and legacy Applicant endpoints remain untouched.

## Data contract
Uses `institution`, `institution_admission_round`, `admission_round`, and `application_template`. School type, district, teaching medium, admission zone and grade range do not exist in the current schema and are NOT fabricated. Admission status derives from published dates; it is not a real-time availability claim. Deleted institutions and deleted admission rounds are excluded.

## Verification
- `php tests/applicant/schools-mvc-source-test.php`
- `php tests/applicant/children-mvc-source-test.php`
- `php tests/applicant/dashboard-mvc-source-test.php`
- `node --check src/public/assets/js/applicant/schools.js`
- All changed PHP files: `php -l <file>`
- Isolated Docker + MySQL: login as Applicant and request `/api/applicant/institutions-v2`; compare with old endpoint shape on a matching dataset; check role isolation. Browse both screens.

## Not yet verified
Authenticated real MySQL data, responsive browser rendering, old/new API parity on a live sample dataset; carry these to the user's isolated QA environment. Cosmetic refinement is deliberately deferred.
