# SAMS Applicant — Existing-Feature Hardening, Batch 11

## Baseline and safety
- Applies only on Applicant feature branch at user HEAD `b53ec2a`; requires exact Git **tree** `86b60f3466e749d2d800488a7b48cfa25de382f7` and clean local/remote synchronization.
- **Existing features only.** No new admission use cases, table migrations, shared Auth/Router modifications, Docker volume changes, or other stakeholder code changes.

## Confirmed defects and fixes
1. Child form already had a browser `max` date, but the API did not reject future DOBs. A forged/direct API request could record a future child DOB. Reject on the server (422).
2. Unexpected primary-guardian input silently became `0`. Validate the explicit checkbox representation while supporting the expected unchecked HTML form omission (422 for malformed).
3. Child-name and birth-certificate fields could accept invalid UTF-8 and reach utf8mb4 MySQL as a server-side database exception. Return a 422 validation response instead.
4. Changing email/phone reset `*_verified_at` but left any previous **pending** `applicant_contact_verification` challenges unexpired. In the **same transaction**, expire only pending challenges for each changed contact type; keep the historical verified rows untouched. The team's actual OTP issuance/verification workflow still needs integration verification.
5. Profile text and appeal reason with malformed UTF-8 could reach PDO; validate at the model boundary. Search terms are validated before using in notifications SQL.
6. Notifications now discards superseded in-flight responses, preventing stale filter/page data overwriting new results.
7. Profile editor remains disabled until authenticated profile data and its matching CSRF token have both loaded.

## Not changed or claimed
- No official acceptance/decline, reconsideration, results ranking, official letter generation, notification read/unread state, or global JWT invalidation; these are separate approved contracts.
- Avoids changing guardian-edit authority or historic child/application deletion policy without explicit team approval.
- HTTP/DB acceptance, including **contact verification challenge expiration**, remains pending until tested inside the user's isolated QA database. Static/source tests do **not** prove SQL migrations or browser flows.
- No production readiness claim. Other pending tests: real browser end-to-end flow, file-upload edge cases, cross-role integrations, concurrent mutation behavior.

## Validation
- Run every `tests/applicant/*.php` through PHP 8.2+.
- `php -l` each changed PHP file; `node --check` each changed JS file.
- Run `Test-Batch11-QA.ps1` on isolated `samsappqa` (HTTP smoke read-only, no DB mutations). Then separately test contact-change/OTP expiry with a disposable applicant row in isolated MySQL.
- Existing successful Batch 08/09 isolated MySQL reports are historical evidence, **not acceptance of these new fixes**.
