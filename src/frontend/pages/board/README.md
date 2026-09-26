# Board frontend — merged president/member views

## Why this changed

This folder used to hold two separate page trees: `board president/` (7 pages) and
`board member/` (3 pages), and `login.js` picked one or the other based on a flat
`roles[0]` string from the login response. That didn't match the data model:
`review_board_members` is a many-to-many join table, and `review_board.president_id`
is a **per-board** attribute — a board_member can be president of one board and a
plain member of another at the same time (see `database/schema.sql`, `review_board`
and `review_board_members`). The old flow also had no way to express "president" at
all — the backend never returned that role, and the member's dashboard was the only
place a board official could land.

This is now **one frontend**, and which features are enabled depends on the viewer's
role **on whichever board is currently active**, with a page to switch boards if they
belong to more than one.

## What changed, file by file

- `board president/*` and `board member/*` were merged into this single `pages/board/`
  tree, using the president's page set as the base (it was the superset of
  functionality):
  - `Dashboard/`, `Applicants/`, `Session_management/`, `Sign_off_queue/`,
    `Fraud_flags/`, `Reports/` — moved as-is from `board president/`.
  - `My_board/` was renamed to **`My_boards/`** and rewritten: it no longer shows one
    hardcoded board card, it renders a card per board from the boards array returned
    at login (see below), with a role badge per board and a "Switch to this board"
    button.
  - The member-only `Application_verification` page (the actual
    verify-fields-and-sign-off workflow, which the president's `Applicants` page
    didn't have) was moved under `Applicants/Application_verification/` and linked
    from the Applicants list's "View" action.
  - `Application_list` and `Board_member_dashboard` (the old member-only dashboard/list
    pages) were deleted — `Dashboard` and `Applicants` now cover the same ground for
    both roles.
- **`assets/js/board-context.js`** (new): the shared module every page in this folder
  includes. It holds the "which board, what role" context and applies role-based
  gating. See "How the frontend knows the role" below.
- Every page's sidebar/header markup was made role-aware (`data-user-avatar`,
  `data-role-label` attributes filled in by `board-context.js` instead of the old
  hardcoded "Mr. D. Perera / Board President" text), and every nav icon was replaced
  with one small, consistent icon set instead of the mismatched Feather-style icons
  each page had drifted to.
- Buttons that represent president-only authority (closing a session, assigning the
  session writer, bulk/individual sign-off, confirming a fraud nullification) are
  marked `data-role="president-only"` and get disabled for non-presidents. Everything
  else on these pages stays visible and viewable to plain members — pages are not
  hidden from the nav, only specific actions are locked.

## How the frontend knows the role

There's no client-side router here (still a plain multi-page static site), so board
context is carried through full page reloads via `sessionStorage`, populated once at
login and re-read by every page:

- `sams_boards` — the full array of boards the viewer belongs to (see backend section).
- `sams_current_board` — the single `{boardId, boardName, role}` object for whichever
  board is currently active. `login.js` seeds this with the first board on login;
  `My_boards/sams-my-boards.js` updates it when the viewer switches boards.

`assets/js/board-context.js` exposes:

- `getCurrentBoard()` / `setCurrentBoard(board)` / `getBoards()` — read/write those
  two sessionStorage keys.
- `isPresident()` — `true` when the current board's role is `'president'`.
- `applyRoleGating(rootBasePath)` — called on every page's `DOMContentLoaded`. It
  redirects to `login.html` if there's no board in session (e.g. someone opened a
  board page directly without logging in), fills in the header/sidebar from the
  current board, and disables every `[data-role="president-only"]` control when the
  viewer isn't president on the active board.

This is a per-tab, per-session concern by design — it intentionally is **not** baked
into the JWT, because the same account's role changes depending on which board is
selected.

## How the backend supports this

`src/api/controllers/authController.php`, `loginOfficial()` — the `role_id === 2`
(board_member) branch now also queries every board the member belongs to:

```sql
SELECT rb.board_id AS boardId, rb.name AS boardName,
       CASE WHEN rb.president_id = :memberId THEN "president" ELSE "member" END AS role
FROM review_board_members rbm
JOIN review_board rb ON rb.board_id = rbm.board_id
WHERE rbm.board_member_id = :memberId AND rbm.removed_at IS NULL AND rb.is_deleted = FALSE
```

The result is attached to the login response as `data.boards`, alongside the existing
`data.roles`/`data.userId` fields. **This is additive only** — nothing existing was
removed or reshaped, and the query only runs inside the `board_member` branch, so
applicant logins and `platform_admin`/`institution_admin` logins are completely
unaffected (same queries, same response shape, same redirect targets in `login.js`).

The JWT payload itself is unchanged (`sub`, `roles`, optional `institutionId`) — a
board_member's per-board role is deliberately kept out of the token, since it can
change depending on which board the viewer switches to.

`src/frontend/js/login.js` — on a `board_member` login, reads `data.boards`, stores it
plus a default `sams_current_board` (the first board) in `sessionStorage`, and
redirects to `pages/board/Dashboard/sams-dashboard-v2.html` (previously this branch
went straight to the old member-only dashboard and had no case for presidents at all).

## Known gaps / things to check next

- The seed data only gives most board_members a single board, so the multi-board
  switcher in `My_boards` hasn't been exercised end-to-end — add a second
  `review_board_members` row for one seed member to test switching.
- The viewer's own display name isn't returned by `loginOfficial()` yet, so the
  avatar/header currently falls back to initials derived from the board name rather
  than the person's name. If `official_user`/`board_member` gets a name column, wire
  it into the login response and `board-context.js`'s `initialsOf()`.
- `Reports` has no gated actions (generate/download are treated as available to both
  roles) — flag if that's wrong and specific report actions should be president-only.
