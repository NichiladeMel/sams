# SAMS Applicant MVC — Batch 08: Appeals & Objections

Starting HEAD: `b7c3efd` (125 previously pushed migration commits). Changes are Applicant-only.

## Contract preserved from the user's earlier Applicant module

- `appeal` has only `appeal_id`, `applicant_id`, `list_id`, `type`, `status`, `body`.
- Applicant eligible lists require an existing active application linked through `applicant_child` and an `enlisted_applications` record.
- Allowed types: Ranking / Information / Other. Persist as lowercase. New appeal status: pending.
- Reason is limited to 5000 UTF-8 **bytes**. No invented submission date, deadline, attachments, or outcome timeline.
- Does **not** invent list publication status, official decision changes or reconsideration eligibility.

## Canonical endpoints

| Method | URL | Behavior |
| --- | --- | --- |
| GET | `/applicant/appeals` | Applicant MVC overview |
| GET | `/applicant/appeals/create` | Four-stage appeal creation wizard |
| GET | `/applicant/appeals/{id}` | Applicant MVC details |
| GET | `/api/applicant/appeals-v2` | Own appeal records |
| GET | `/api/applicant/appeal-lists-v2` | Own linked admission lists, response header `X-CSRF-Token` |
| GET | `/api/applicant/appeals-v2/{id}` | Own appeal detail or 404 |
| POST | `/api/applicant/appeals-v2` | `list_id`, `type`, `body` URL-encoded; CSRF header |

## Boundaries

- Official appeal decisions are read-only. No updates to `appeal.status` or any board records.
- The legacy system allows repeat submissions; a duplicate-status constraint is **not** invented. Frontend prevents accidental button double-click only.
- Appeals are linked to *lists*, not individual applications. No unsupported application selection control is introduced.
- `GET` API returns only records linked to logged-in Applicant. POST eligibility is rechecked inside transaction; no client-supplied applicant ID.
- The current schema has no appeal filing window or publication flag. Team must define those before treating this as a production deadline-compliant workflow.

## QA gates

Run new source and validation tests and existing Applicant module regressions. In isolated `sams2qa` MySQL test GET 401, foreign GET 404, CSRF 403, invalid payload 422, ineligible list 403, valid submission 201, persisted pending appeal, foreign visibility, and cleanup. Note: already-seeded appeals exist: do not mutate them. Use an isolated QA applicant and an eligible seeded list, then delete **only** the newly created appeal ID. Full browser wizard and accessibility checks remain separate.
