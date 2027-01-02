# Applicant MVC Batch 07 — Lifecycle & Withdrawal

## Scope

- `GET /api/applicant/applications-v2/{id}/lifecycle` returns applicant-owned evidence-backed stages, raw school preference statuses, conservative withdrawal availability, and an HMAC CSRF header.
- `POST /api/applicant/applications-v2/{id}/withdraw` requires authenticated Applicant identity and a matching `X-CSRF-Token`, repeats eligibility checks under an application row lock, then soft-deletes the application in a transaction.
- The Application Details page shows recorded stages and a confirmation dialog only while withdrawal is eligible. On success the applicant returns to My Applications.
- PHP/SQL remains in the model; controllers use `Auth::requireApiRole` and `Response::json`; JS uses `textContent`.

## Policy boundaries — team review required

1. A withdrawal is allowed only during an open admission round, after submission, before round completion, **and before** board allocation, verification, assessment, list entry, enrollment, fraud restrictions, or preference decisions. It is deliberately conservative relative to historical code.
2. The schema has no applicant `offer_response` / `confirmed_offer` / `declined_offer` record or approved state transitions. The portal therefore **does not** change `institution_preference.status` or `enrollment` to simulate accept/decline. These operations require team-agreed schema/business APIs.
3. Reconsideration belongs to the appeals/list policy; the `appeal` table alone does not confirm eligibility, filing windows, or distinction between objection and reconsideration. Migrate only after resolving the official workflow.
4. Withdrawal remains **soft-delete**, retaining historical responses and FK references; decide final withdrawal window and multi-guardian authorization with the team before production.
5. The timeline displays **existing database evidence** only. Admission-list membership is not proof of publication, an offer, or final admission.

## Acceptance evidence and remaining QA

Run `php tests/applicant/application-lifecycle-policy-test.php` and `php tests/applicant/application-lifecycle-mvc-source-test.php` plus earlier Applicant regression tests.

On the isolated `sams2qa` stack, verify anonymous `401`, foreign `404`, owned `200`, invalid CSRF `403`, and seeded completed/processed/closed application `409` on withdrawal. Then create **disposable QA-only** round/application fixtures to verify `POST 200` soft deletion, repeated request rejection, retained FK records, and no other guardian/application changes. **Do not run withdrawal against seeded historical applications** or original databases. Confirm browser dialog and mobile layout separately.

The installer never pushes Git history or modifies the database. Sync script changes only the QA source snapshot. Verified SQL mutations and real browser acceptance are NOT supplied by local static/source smoke checks.
