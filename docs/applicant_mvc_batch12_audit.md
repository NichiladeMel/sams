# SAMS Applicant — Batch 12 Source Audit and Targeted Fixes

## Source and scope

- Audited input: `SAMS_3.0_Batch12_Audit_Source.zip`, Git archive comment `829432a6844847add6a267e7f4f44b114108b6ff`.
- Intended integration branch: `adeesha/applicant-fix` in `D:\Projects\SAMS\SAMS_3.0`.
- Archived paths include `src/app`, `src/api`, `src/public`, `tests/applicant`, `database/schema.sql`, and `docker/Dockerfile`.
- The archive omits compose files, database seed, `.env` and the real database. Do not infer runtime acceptance from source-only testing.
- No changes to `dev`, shared authentication, shared routing, schema, other stakeholder modules, or GitHub.

## Fixed, source-confirmed findings

1. **Misleading child application status**: `ApplicantChild::listForApplicant()` previously used only `application.enrolled_institution_id` and `submitted_at`. Actual enrollments may instead exist in `enrollment`, while completed rounds were never reflected. The status projection now observes both cases, keeping the child card consistent with `ApplicantApplication::status()` while retaining the existing `Application Draft` wording for a non-submitted child card.
2. **Stale applications-page notice**: the page said editing/withdrawal controls would be migrated later, despite these routes and policy checks already being present.
3. **Document picker feedback**: application creation only checked file size when progressing to the next step and did not update the selected filename text immediately. Selecting a zero-byte or oversized file now shows an immediate message; backend `finfo` and server-side upload checks remain authoritative.
4. **Malformed date input**: `DateTimeImmutable::createFromFormat()` can raise `ValueError` for embedded NUL bytes, which caused an unhandled exception in Child validation and a generic server error for dynamic application date answers. Strict `YYYY-MM-DD` format checks now precede date parsing in three existing codepaths. Calendar validity is still verified by `DateTimeImmutable`.

## Explicitly not changed — requires team contract, deeper review, or runtime QA

| Risk | Severity | Evidence / boundary | Needed next |
|---|---|---|---|
| Child identity can be edited after submission | HIGH, policy-dependent | `ApplicantChild::update()` locks the linked `child` and updates DOB, birth certificate, and names, but does not consult submitted applications or official verification state. Current `ApplicantApplicationEdit::permission()` enforces stricter 24-hour and processing gates only for application answers. | Team decision on whether and until when guardians may edit a child linked to one or more submitted applications; implement server policy + concurrency tests before changing behavior. |
| API fallback from MVC to legacy controller | REVIEW | `src/public/index.php` falls through for unknown `/api/` paths to `src/api/index.php`; the current archive includes both API versions. | Enumerate legacy call sites and confirm unhandled paths do not bypass intended auth/authorization checks; coordinate with team before changing shared routing. |
| Other browser sessions remain valid after Applicant password changes | REVIEW | `ApplicantProfileApiController::changePassword()` clears only the current auth cookie and explicitly reports `other_sessions_revoked = false`. Shared `Auth::user()` accepts unexpired JWTs. | Shared auth contract for token revocation or session versioning; no Applicant-only workaround. |
| Appeal deadlines and official publication | REVIEW | `ApplicantAppeal::eligibleLists()` verifies list membership, not official appeal period. Existing UI itself warns that dates/status aren't available through current API. | Agree on admission/list publication and deadline rules with team. |
| File upload capacity, multipart edge cases and rollback | QA GAP | `ApplicantApplicationSubmission` and `ApplicantApplicationEdit` cap individual documents at 5 MiB and write files outside public root. Actual PHP `post_max_size`, `upload_max_filesize`, directory permissions and rollback must be verified in Docker. | Verify multiple files near request limit, invalid MIME, symlinks, rollback and the authenticated document viewer under isolated MySQL/HTTP tests. |
| Full cross-stakeholder runtime integration | QA GAP | PHP/source tests and syntax checks do not exercise `dev` Board/official flows, admin assignment or admission round transitions. | Disposable MySQL + authenticated browser E2E and concurrency testing before PR merge. |

## Validation results in isolated source environment

- 18/18 Applicant PHP tests PASS, including new pure-behavior status/date test.
- 100/100 PHP files under `src/app` pass `php -l`.
- 13/13 Applicant JavaScript files pass `node --check`.
- No live Docker or MySQL run was performed in this audit environment.
- This does not establish production readiness or completion of absent Applicant use cases.
