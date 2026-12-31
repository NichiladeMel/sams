# SAMS Applicant MVC — Batch 10: Integration Audit and Help Migration

## Baseline and scope

- **Expected user Git HEAD:** `618538f` (nine migration batches already pushed, **185** migration commits).
- Reconstructed locally from user-uploaded `SAMS_2.0.zip` at `b7c3efd` plus the exact Batch 08 and Batch 09 patch archives; the reconstructed Batch 09 **Git tree** matches `36c590bc14bdc13991ec03c730938cc92bee2112` from the Batch 09 manifest. Reconstruction commit hashes are not the user's commit hashes.
- Only existing Applicant views, Applicant controller, routing, Applicant dashboard JS, Applicant assets and Applicant tests/docs changed. No database/schema/seed, shared authentication, or other stakeholder changes.

## Delivered

1. **Help & Support**: migrate the legacy local FAQ page, topic/search/filter UX, internal quick links, and responsive CSS into a guarded MVC page `/applicant/help` using current `/assets/...` paths. No fake ticket submission, hotline, email, or externally sourced advice.
2. **Dashboard fixes**: remove stale `data-not-ready` blockers; correct Application details route (`/applicant/applications/{id}`); enable child details and action previews; link 'View All' to the dedicated Notifications Center; eliminate old Dashboard modal/claim that full editing still needs migration.
3. **Regression tests**: assert real route destinations, role guard, no legacy URLs/disabled links, FAQ fixed-link allowlist, safe DOM operations, and old Applicant source tests.

## Original page inventory vs current MVC

The reviewed legacy source `SAMS (2)(1).zip` contained 17 Applicant entry-page wrappers: dashboard, child add/edit/details/list, school list/details, application create/edit/details/list, appeal list/create/details, notifications, profile, settings, and help. With this Batch 10 **all of those page types have an equivalent MVC route/view**, though child add/edit share one MVC form. This is **page/route parity, not complete admissions business-process parity**.

## Outstanding business-contract decisions (NOT implemented)

| Area | Evidence | Required decision before implementation |
|---|---|---|
| Offer acceptance/decline | `enrollment` stores enrolment, but no applicant offer-response transition is defined by the current schema; Batch 07 deliberately returns `can_accept_offer = false` and `can_decline_offer = false`. | Which actor can accept/decline, eligibility, deadline, idempotency, audit history, and transaction boundaries. |
| Reconsideration distinct from objections | `appeal` stores list, type, body, status only; no filing window, explicit reconsideration stage, or published-list marker. | Official workflow, permissible types, deadline and duplicates policy. |
| Official letters/PDFs | Current Applicant document API serves submitted application uploads, not official admission letters. | Official template, generated vs stored content, provenance and publishing authority. |
| Notification read/unread | `notification_log` contains no recipient read timestamp/state. | Team-owned schema/interaction contract for read receipts before introducing badge semantics. |
| Password session invalidation | Existing shared JWT verifies signatures/expiry, not password rotation. Batch 09 clears the current browser cookie only. | Shared auth token-version or revocation design, including other roles and long-lived sessions. |
| Applicant Help ticketing | No approved support intake endpoint/contact directory. | Ownership, retention/privacy, moderation and administrator workflow. |

## QA status and boundaries

**Local verification**: PHP/JavaScript syntax + 15 Applicant PHP tests, successful replay of this patch pack against the verified base tree. Help page local HTTP role checks (anonymous redirect, wrong-role 403, signed Applicant 200) and local static-asset checks should pass. Browser verification is limited to local offline fixture-driven Help/Dashboard interactions; it does not prove MySQL flows end-to-end.

**User-confirmed earlier QA**: Batch 08 and Batch 09 passed their disposable isolated MySQL QA scripts, with cleanup and original database unchanged. Batch 10 itself does **not** add database writes; it still requires regression in the user's isolated Docker QA before pushing. Actual browser flows of creation/edit/withdrawal/appeal and responsive testing against real API responses are pending acceptance.

**Security**: No secrets in files, no arbitrary/uncategorized external links, role check at MVC entry, no unsupported transaction APIs. Offer/reconsideration/official decision mutations remain disabled.

## Suggested manual final acceptance

- Sign in as Applicant and visit `/applicant/help`; check desktop/mobile FAQ search and topic filtering; open each shortcut and breadcrumbs.
- Dashboard > View Applications, Application 'View', child cards, Action Required 'Review application', Notifications 'View All' should navigate without an unavailable toast and without legacy URLs.
- Retest existing create/edit/withdraw/appeal/profile/password flows in the **isolated** QA stack, including foreign ownership, CSRF, documents and browser Back/Refresh; do not run mutations on seeded production/development records.
- Check mobile 390px width, keyboard tab/focus, contrast, and no horizontal overflow. Confirm session expiry and browser reload behavior.
- Use `Test-Batch10-QA.ps1` read-only source/HTTP smoke and preserve previous read/write MySQL logs. No production-readiness claim before team approval of the outstanding official admission flows.
