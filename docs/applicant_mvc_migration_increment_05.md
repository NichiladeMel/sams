# SAMS Applicant MVC — Application Creation & Submission (Batch 05)

## Scope

- Applicant-only `/applicant/applications/create` five-step wizard: Child → Answers → Schools → Categories & Documents → Review.
- Authenticated `GET /api/applicant/application-create-v2` returns the selected open/upcoming/recent round, linked children with DOB eligibility, round schools, category forms, dynamic data fields/options, and document requirements.
- `POST /api/applicant/application-create-v2` uses multipart form data with a signed-cookie-bound `X-CSRF-Token`, strictly checked selections and official admission window checks.
- PDO transactional inserts across `application`, `institution_preference`, `application_category`, `response`, `data_response` and `document_response`; child row lock prevents concurrent active duplicate submission for the same child and round.
- Files are validated via finfo (PDF/JPEG/PNG; 5 MiB each), stored under private `src/uploads/applications/{id}`, with moved-file cleanup on transaction rollback.
- Read-only Application list/details and previous Applicant module APIs retained. Shared Router, Auth, Database and other stakeholder modules unchanged. No database migrations.

## Important data / QA constraints

1. The provided seed has admission windows **2025-09-01 → 2025-10-31** (round 1) and **2026-09-01 → 2026-10-31** (round 2). Both are **closed on November 14, 2026**. A genuine submit request should return HTTP 422, not create data.
2. Seed round 2 has no participating schools or template forms. The wizard can show its configuration and a clear closed-round warning; successful submission is intentionally impossible with unchanged seed.
3. **Do not silently modify, reseed or extend date windows in the shared database** to make a test pass. To test HTTP 201 end-to-end, use a disposable QA-only database fixture with an open round, eligible owned test child, participating schools, categories and required documents; keep all prior database/volume snapshots intact.
4. `src/uploads/` is private and writable by PHP in production and QA (never place uploaded files under `src/public`). This requires a deployment permissions check.
5. Round-related status remains decided by authoritative MariaDB/MySQL `CURRENT_DATE`, not JavaScript clock.
6. Stage 06 will cover editing/withdrawal, including 24-hour rules. This batch only supports creation/submission; no fictitious working edit actions were added.
7. Browser/mobile/accessibility and real-upload checks are **pending until observed on the user's QA environment**. Local static HTTP route checks do not prove MySQL writes work.

## Security checks

- 401: anonymous GET/POST API requests.
- 403: invalid CSRF; unlinked child **during a truly open round**.
- 422: malformed JSON, empty selections, unsupported round, DOB out of range, closed round, invalid template field, missing required answer/document, invalid MIME, overlong values.
- 409: duplicate active application for same child/round **during an open round**.
- 201: only after all checks, file moves and DB transaction commit.
- Repeated submissions by different guardians of the same child are serialized by a locking read of the child row.

## Suggested manual browser QA

- Authenticate as the isolated QA applicant; open `/applicant/applications/create`.
- Verify open/closed round banner, response when no eligible children/schools/categories, keyboard navigation, small-screen controls, and absence of console errors.
- With a disposable open-round fixture, submit valid PDF/JPEG/PNG and invalid masqueraded document, check private document viewer, duplicate prevention, and transaction rollback.
- Re-run Dashboard, My Children, Schools and My Applications source/HTTP regression checks.
