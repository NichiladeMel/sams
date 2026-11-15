# Applicant MVC Migration — Increment 01: Dashboard

**Base:** team `dev` snapshot at `93885e9`. **Source:** the Applicant refactor at `8d22e04` (plus the previously reviewed MVC Dashboard increment).

## Included

- New protected page at `/applicant/dashboard` with `ApplicantController`, MVC view/layout, sidebar/topbar, original Dashboard styling and images.
- New read-only comparison API at `/api/applicant/dashboard-v2` using the Applicant Dashboard model and the shared `Database::connect()` PDO connection.
- Applicant-specific login redirect changed to the new clean route. Official/Board redirects remain untouched.
- The existing legacy `/api/applicant/dashboard` route, shared authentication/router code, database schema and other stakeholders' modules remain untouched.
- Navigation links to Applicant pages that are **not yet migrated** are intentionally blocked with a visible message instead of sending users to broken legacy URLs.

## Team migration procedure

Follow `docs/backend_convensions.md`, especially Section 10. The `-v2` API name is temporary: do not cut over/remove the legacy route until old vs new API behavior has been compared on a controlled local database with valid test accounts. The new dashboard page already uses the temporary `-v2` URL for initial testing.

## Testing completed in the analysis environment

- PHP syntax checks of all changed PHP files: **passed**.
- JavaScript syntax checks: **passed**.
- `php tests/applicant/dashboard-mvc-source-test.php`: **passed**.
- Local PHP built-in server HTTP smoke with local, non-production JWT secret: **passed** for:
  - anonymous dashboard page: **302** `/login`;
  - valid Applicant JWT: **200** page;
  - valid Board JWT: **403** page;
  - anonymous v2 API: **401** JSON;
  - valid Board JWT: **403** JSON;
  - CSS and SVG: **200**.

**Not verified:** the authenticated v2 dashboard DB success path. This container has no configured MySQL/PDO-MySQL driver; the attempt received HTTP **500** (`could not find driver`), which is an environment limitation, **not a passing endpoint test**. The browser automation environment blocked navigation to local or intercepted HTTP hosts, so real-browser UI acceptance is **not yet verified**. No database records or user's Git repository were changed. No live Docker tests were performed.

## Local verification required before API cutover

Use a **dedicated test database** populated according to the team instructions, not production. In Git Bash:

```bash
cd docker
docker compose up -d
# Test redirect (anonymous)
curl -i http://localhost:8080/applicant/dashboard
# Login using *your own* disposable applicant test credentials. Use a cookie jar outside the repo.
curl -i -c /tmp/sams-applicant-mvc-jar -X POST http://localhost:8080/api/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"nic":"TEST_APPLICANT_NIC","password":"TEST_PASSWORD","loginType":"applicant"}'
# Verify page and new read-only API:
curl -i -b /tmp/sams-applicant-mvc-jar http://localhost:8080/applicant/dashboard
curl -i -b /tmp/sams-applicant-mvc-jar http://localhost:8080/api/applicant/dashboard-v2
```

Compare legacy `/api/applicant/dashboard` responses with v2 **only after reconciling legacy JWT/CSRF requirements with the shared login flow**. Do not remove any legacy endpoint just because one request appears to pass. Have the team review changed shared `src/public/assets/js/pages/login.js` independently if required.

## Pending increments

1. Children listing and CRUD with models and authenticated API ownership checks.
2. Schools browsing; Applications submission, details, editing, lifecycle.
3. Appeals/Objections; Notifications; Profile; Settings; Help (pending scope confirmation).
4. Reconcile Applicant mutation CSRF/password invalidation with shared Auth **without weakening security**. Coordinate shared-auth modifications with the team.
5. Full integration regressions, seed-based old/new parity, document-security and concurrency tests, then final refinement and Viva rebuild preparation.

## Known inherited limitation

Dashboard model fetches **up to three children** for the preview and the JavaScript renders that length as "Registered Children"; with more than three children this is not the total. This is preserved from the legacy code for parity and must be addressed with a separate, approved model/API refinement and tests. Other inherited authentication concerns (cookie CSRF on logout, password-version invalidation) remain open and must be reconciled before production deployment.

## Batch 01 installation note

Apply the ten patches in order to a clean `adeesha/applicant-migrations` branch at `93885e9`. The patch sequence only targets Applicant MVC files, one login redirect change and the migration test/document. It does not copy `.git`, uploads, secrets or Docker files. Tests in this package are static and limited HTTP smoke: a real MySQL/browser test is required on the local Docker setup before claiming full acceptance.
