# Applicant MVC Batch 09 — Notifications, Profile & Settings

## What is implemented

- `GET /api/applicant/notifications-v2`: applicant-owned notification_log events with server-side search, category/date filtering and pagination. No unread state is fabricated; no mutating notification endpoints.
- `GET/POST /api/applicant/profile-v2`: view/edit applicant identity/contact details with cookie-bound CSRF, schema-safe validation and SQL row locking. NIC and verification status are not editable. Changing email or phone clears its previously verified timestamp; it does not independently modify identity verification_status.
- `GET/POST /api/applicant/password-v2`: current password check, confirmation and bcrypt hash change under DB transaction. On success **only the current browser cookie is cleared**. Existing JWTs may remain valid; the shared authentication service has no password-hash fingerprint or revocation list. No global logout claim is made.
- `/applicant/notifications`, `/applicant/profile`, `/applicant/settings` protected pages in the existing shared Applicant layout. The topbar and sidebar now navigate to them.

## Scope and security limits

- Shared Auth middleware, official-user AuthApiController, database schema and other stakeholder UI are unchanged. Separate Applicant v2 routes are intentional until the team approves shared Auth changes.
- Contact verification requires the existing team-owned verification workflow; do not imply changed contact is verified.
- Notification categories derive from recorded event_trigger keywords; they are visual filters and not legally meaningful official statuses.
- Password changes use existing JWT auth, therefore old sessions are not revoked. Production deployment should implement token_version / session invalidation in the **shared** auth service after team review.
- The MySQL model's functions and UI are syntactically verified locally; successful DB writes and browser UI require separate isolated Docker/real-browser QA.

## Suggested QA

1. Authenticate QA applicant; GET notifications, profile and password CSRF; verify foreign notifications never show.
2. POST wrong/missing CSRF -> 403; invalid profile/password -> 422; correct password mismatch -> 403.
3. In **separately prepared disposable QA-only account**, POST valid profile -> 200 and DB persistence, reset changed contact verification; POST correct current password -> 200, updated bcrypt verify, current cookie cleared. Restore/delete fixture safely.
4. Existing applicant APIs (dashboard, children, schools, applications, lifecycle, appeals) continue returning 200.
5. Real-browser desktop/mobile navigation, notification filters, profile edit, settings form and responsive layouts; concurrent password change/retry audit separately.
