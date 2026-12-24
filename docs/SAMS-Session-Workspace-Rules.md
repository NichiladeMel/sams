# SAMS Session Workspace: Build Plan

Branch: nichila-feature-sessions · 23 December 2026

## Rules

- A session board has four lanes: Not reviewed, Pending verification, Verified, Rejected.
- The board flags only wrong values. One open flag rejects the whole application. Fraud is not marked separately.
- Only fields configured for the session’s evaluation level can be flagged. All other fields are read-only. A configured field of type “score” also needs a value from the writer, such as the distance.
- Every flag needs a written reason.
- The writer flags, comments and marks review complete. The writer and president can both edit flags. Only the president verifies or rejects, one application at a time.
- When the president removes a flag, a reason is required. The writer’s reason stays visible, marked “dismissed by president”.
- Any change to flags or comments on a Verified or Rejected application returns it to Pending verification.
- A session can end only when Pending verification is empty. Flagged but unfinished applications stay in Not reviewed with a “Flagged” badge.
- Decisions carry over to later sessions of the same board and evaluation level. Completing the verification round locks them.
- Documents are stored on the server’s disk. There is no unopened-document warning.

## Lane rule

Check in this order. The first match wins.

| Lane | Condition |
| --- | --- |
| Rejected | The latest sign-off covers the latest change, and at least one flag is open |
| Verified | The latest sign-off covers the latest change, and no flag is open |
| Pending verification | Review was marked complete at some point |
| Not reviewed | Everything else |

## Distance and earlier levels

- A residence field has a distance input beside its flag button. The writer enters the straight-line distance in kilometres from the applicant’s house to the board’s school. It is required before “Review complete” unless the address is flagged. When an institution admin triggers score calculation, the system calculates it from verified data.
- The distance belongs to that school only. Another school reviewing the same application records its own.
- Changing the distance on a Verified or Rejected application returns it to Pending verification.
- A later evaluation level shows all flags, reasons, dismissals, comments and distances from earlier levels of the same school, with the level, person and time.
- Earlier entries are read-only and do not decide the lane at the later level. If the distance field is configured for the later level, the writer can enter a newer value.

## Not added yet:

Bulk sign-off, score calculation (which should read only Verified applications), automatic distance measurement, applicant notifications and appeals. Update the project context document to say that fraud is handled as a normal flag, because it currently says fraud cancels all of a child’s applications.
