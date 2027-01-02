# Automated score calculation on "Complete verification round"

## Context

When a board president clicks **Complete verification round**, the system should compute each application's score in every category it was reviewed under, using rules the platform admin configured when the admission round's application template was built — mirroring how the Ministry of Education's Grade 1 circular ("Grade-1-Application-2026") assigns points (document checks, tiered durations, lookup tables, distance, manual achievement marks).

This was **broken, not just missing**: `InstitutionIntake::recalculateScores()` (`src/app/models/InstitutionIntake.php:1149`) already called `ScoreCalculator::calculate($fields)`, but `ScoreCalculator.php` didn't exist anywhere in the repo — a fatal error the moment it's invoked (reachable via `InstitutionIntakeApiController::stagePipeline()`, action `recalculate_scores`). The only `scoring_type` the code recognized was the literal string `'verified_points'`, and `field.scoring_criteria` was unstructured free text — nowhere near enough to express the circular's rules:

- **Fixed points** for a verified document (ownership deed, tenancy letter, etc.)
- **Tiered brackets** by elapsed time (ownership duration → 100/80/60/40/20/10/5% of max)
- **Lookup tables** for multi-person combinations (electoral registry years for mother/father/spouse → a score from a 6-row table)
- **Manual/subjective entries** board members type in directly (achievements, extracurricular, service records), capped at a max
- **Distance/competing-school deductions** (proximity category: max score minus a step per closer eligible government school)

Decisions made: build a **full generic rule engine** (not a stopgap), **fully automate** the competing-schools proximity count using institution geodata (each institution admin already enters their school's `lat`/`lng`; boards must be able to see and verify the auto-counted competing schools on the map, not blindly trust them), and **recalculate both on round completion and whenever a later appeal/correction changes a field's verified state or an application's fraud flag.**

## Architecture overview

Two subsystems already exist and stay separate:
1. **Per-field verification** (`review_history`, `session_application_signoff`) — board judges whether a submitted answer/document is valid. Unchanged by this design.
2. **Per-category scoring** (`application_category.score`) — a real, configurable engine replacing the broken stub, fed by the verified state + entered values from (1).

### 1. Data model changes (`database/schema.sql`) — IMPLEMENTED

**`field` table** — the free-text `scoring_criteria` stays as the admin-facing description; a new structured `scoring_config` column carries the strategy's parameters; `scoring_type` now names one of five supported strategies:

```sql
field.scoring_config JSON  -- strategy parameters consumed by ScoreCalculator
-- scoring_type values: 'fixed_on_verification' | 'bucketed' | 'lookup_table' | 'manual_entry' | 'proximity_deduction'
```

- `fixed_on_verification`: `scoring_config` unused (or `{}`); score = `max_score` if the field's live lane (from `review_history`, same logic `Session::applicationLane()` already derives) is verified/not-flagged, else 0.
- `bucketed`: input is numeric (a parsed date turned into elapsed years/months via a configurable reference date, or a plain numeric `data_response.value` like distance in km). Config:
  ```json
  {"input": "years_since_field_value", "reference_date": "admission_round.applications_close_date",
   "buckets": [{"min_years": 5, "score_pct": 100}, {"min_years": 4, "score_pct": 80}, ...]}
  ```
  or, for a direct linear formula (e.g. per-competing-school deduction without enumerating every bucket):
  ```json
  {"input": "value_prompt_numeric", "formula": "linear", "start": 50, "step": 5, "floor": 0}
  ```
- `lookup_table`: board/applicant picks a coded option (an `options`-backed `data_field`, e.g. the 6 electoral-registry rows); config is `{"input": "field_value", "table": {"i": 25, "ii": 22.5, ...}}`.
- `manual_entry`: board types a raw number via the existing `value_prompt` mechanism; engine just clamps `0..max_score`. Config `{}`.
- `proximity_deduction`: the one genuinely new automated strategy (see §3).

**`category` table** — gained `max_total_score DECIMAL(6,2) NOT NULL DEFAULT 100`, an explicit score ceiling so category totals are capped independent of how many fields sum into it (the circular always uses 100, but this is admin-configurable per round). `category.percentage` is unchanged — it's the seat-quota weight (e.g. 50%/25%/14%/6%/4%/1%), used by the separate list/ranking step, not by score computation.

**`institution` table** — gained `gender_type` (`'boys'|'girls'|'mixed'`) and `has_primary_section` (physical attributes the proximity engine needs to decide whether a nearby school is actually a *competing* alternative). Medium is **not** a single value — a school can teach Sinhala-only, Tamil-only, English-only, any bilingual pair, or trilingual — so it's modeled as a join table instead of an enum column:
```sql
CREATE TABLE institution_medium (
    institution_id INT NOT NULL,
    medium CHAR(1) NOT NULL,   -- 'S'-sinhala 'T'-tamil 'E'-english
    PRIMARY KEY (institution_id, medium),
    FOREIGN KEY (institution_id) REFERENCES institution(institution_id)
);
```
A school's medium set is just its rows in `institution_medium` (one row = monolingual, two = bilingual, three = trilingual) — the competing-school test is simply "does the other school have a row for the medium this child applied under".

`institution_religious_quota` already existed per `institution_admission_round` (religion → percentage) — reused as-is for the "≥10% of this religion" eligibility test the circular requires (§11.3).

**New table** for the auto-computed-and-board-verified competing school list (so boards can see exactly which schools were counted and override it, per application):
```sql
CREATE TABLE application_competing_school (
    application_id INT NOT NULL,
    field_id INT NOT NULL,                 -- the proximity_deduction field this count feeds
    institution_id INT NOT NULL,           -- the competing school found
    distance_km DECIMAL(6,2) NOT NULL,
    is_excluded BOOLEAN NOT NULL DEFAULT FALSE, -- board can uncheck a wrongly-matched school (e.g. river/highway exception)
    excluded_reason VARCHAR(255) NULL,
    excluded_by INT NULL,                  -- board_member.id
    updated_at DATETIME,
    PRIMARY KEY (application_id, field_id, institution_id),
    FOREIGN KEY (application_id) REFERENCES application(application_id),
    FOREIGN KEY (field_id) REFERENCES field(field_id),
    FOREIGN KEY (institution_id) REFERENCES institution(institution_id),
    FOREIGN KEY (excluded_by) REFERENCES board_member(id)
);
```

> Note: interview-allocation tables (`interview_slot`/`interview_slot_assignment`/shortlisting) were **not** touched — that's handled via the existing `list`/`enlisted_applications` tables and is out of scope here. A `pipeline_stage` column was considered to reconcile drift against `InstitutionIntake::savePipelineStage()`/`activePipelineRounds()`, which already read/write it, but it was rejected: it stores a single fixed stage sequence (`applications_open → verification → interviews → list_generation → enrollment`) as an enum, which doesn't hold — institutions can have different pipelines/orders, and list generation is a derived side effect at the end of most stages, not a stage a round sits "in". That code path needs its own rework (likely deriving current phase the way `Session::applicationLane()` derives lane state, rather than storing it) — tracked as follow-up, not patched around here.

### 2. Scoring engine (`src/app/models/scoring/`) — NOT YET IMPLEMENTED

- `ScoreCalculator.php` — the orchestrator `InstitutionIntake::recalculateScores()` already expects. Given the fields+responses for one `(application_id, category_id)` group, resolves each field's strategy, sums, clamps to `category.max_total_score`, returns `null` if any field is still `pending` (not yet reviewed) so the caller can distinguish "pending" from "calculated" exactly as the existing `$counts` bucket already does.
- `ScoringStrategy` interface: `score(array $field, array $response, array $context): ?float`.
- Concrete strategies: `FixedOnVerificationStrategy`, `BucketedStrategy`, `LookupTableStrategy`, `ManualEntryStrategy`, `ProximityDeductionStrategy` — one class per `scoring_type`, each reading its own `scoring_config` shape. `ScoringStrategyFactory::for(string $scoringType)` replaces the current `array_unique(...) !== ['verified_points']` short-circuit — any unrecognized type still falls into `unsupported` (fail safe, never silently miscompute).
- Rewrite `InstitutionIntake::recalculateScores()` read query (`InstitutionIntake.php:1161`) to also select `f.scoring_config`, `r.value` (via `data_response`)/document status, and the live per-field lane (reuse the same derivation `Session::applicationLane()` uses over `review_history`, factored into a small shared helper rather than duplicated).

### 3. Automated proximity / competing-schools module — NOT YET IMPLEMENTED

New model `src/app/models/ProximityCalculator.php`:
- Given an application's confirmed `applicant_child.house_lat/lng` and the target institution, query all *other* institutions (same admission round's eligible set — i.e. other government schools with `has_primary_section = TRUE`) within the configured radius (haversine on `institution.lat/lng`, radius taken from `scoring_config.formula` params or a round-level setting), then filter to ones that are actually competing per the circular's own test (§6.1 III / §6.4 etc.): shares at least one row in `institution_medium` with the medium the child applied under, `gender_type` compatibility (mixed always competes), and — if the target school has a religious quota — the child's religion has ≥10% quota at that other school too (`institution_religious_quota`).
- Writes one `application_competing_school` row per match (idempotent upsert), distance computed and stored.
- `ProximityDeductionStrategy::score()` reads the **non-excluded** rows for that `(application_id, field_id)` and applies the configured linear formula (`max_score - step * count`, floored).
- Board workspace UI (`session-workspace.js` / a new partial) shows the list of auto-matched competing schools on the existing distance-map widget (`distance-map.js` already renders the applicant's pin and the target school; extend it to plot the matched competitors too), with a checkbox per school to exclude it with a reason (writes to `application_competing_school.is_excluded`) — mirrors the existing flag/dismiss pattern in `ApplicationVerification`, so reuse its authorization (`canWrite()`/writer-or-president, round-not-locked) rather than inventing new rules.
- Excluding/re-including a competing school must re-trigger that one field's score recompute (see §4).

### 4. Trigger wiring — NOT YET IMPLEMENTED

**On "Complete verification round"** (required): `BoardApiController::completeRound()` → `Session::completeRound()` (`Session.php:865`) currently only updates `review_board_assignment`. After it returns `true`, call a new `InstitutionIntake::recalculateScoresForBoard(int $boardId, int $evaluationLevelId)` — same logic as `recalculateScores()` but scoped via `application_board_allocation` to just the applications allocated to this board/level (avoids recomputing unrelated applications and matches "this board's round" semantics). Wrap both the `review_board_assignment` update and the score recompute in one transaction so a recompute failure rolls back the completion too (don't let the round show "complete" with stale/broken scores).

**On appeals/corrections**: any code path that changes a field's verified lane after a round is already complete (appeal overturning a rejection, fraud flag toggled via `application.is_marked_fraud`/`marked_fraud_by`, or a competing-school exclusion toggle from §3) must re-run `ScoreCalculator` for just that `(application_id, category_id)` pair — add a small `InstitutionIntake::recalculateScoreFor(int $applicationId, int $categoryId)` used by all of these call sites instead of duplicating the read/compute/save logic. Identify and wire these call sites: wherever `review_history` gets a post-completion `flagged`/`flag_removed`/`dismissed` row outside the normal pre-completion flow, wherever `application.is_marked_fraud` is set/cleared, and the new proximity-exclusion endpoint.

### 5. Platform admin configuration UI — NOT YET IMPLEMENTED

When the platform admin builds a year's `application_template` → `form` → `category` → `field` tree, extend the field editor to:
- Pick `scoring_type` from the 5 strategies (dropdown)
- Render a strategy-specific structured sub-form instead of a free-text box — bucket table builder (add/remove rows), lookup table builder (option → score pairs keyed to that field's `options` rows), linear-formula fields (start/step/floor), or "no extra config" for fixed/manual — serialize to `scoring_config` JSON server-side so admins never hand-write JSON.
- Category editor gains a `max_total_score` input alongside the existing `percentage` weight.
- Institution profile screen gains a medium multi-select (checkboxes: Sinhala / Tamil / English, any combination) backed by `institution_medium`, plus `gender_type`/`has_primary_section` fields (institution admin, not platform admin, since these are per-school physical attributes — confirm ownership during implementation).

### 6. Board session workspace UI changes — NOT YET IMPLEMENTED

Today `session-workspace.js` + `ApplicationVerification::workspace()` render every field the same way: a label, the submitted value/document, and flag/dismiss/verify controls. With 5 scoring strategies now in play, the board is looking at materially different things per field when an application is open, so the workspace must branch per `field.scoring_type`:

- `fixed_on_verification` — **unchanged**: existing flag/verify/reject controls only.
- `bucketed` (date-driven, e.g. ownership duration) — read-only: show the applicant-submitted date/value plus the *computed* bracket and tier score inline (e.g. "4 yrs 2 mo → 80% tier"), so the board verifies the underlying document/date, not the arithmetic.
- `bucketed` (numeric, e.g. plain distance-in-km bands from §6.4.5/6.4.6) — same read-only annotation pattern, but the numeric source may itself be a `value_prompt` field the board enters (see `manual_entry`/distance-map reuse below) rather than applicant-submitted.
- `lookup_table` — the applicant/board picks one row from the field's `options` (already rendered as a select for `data_field`s with options today); workspace additionally shows the resulting looked-up score next to the selected option once saved.
- `manual_entry` — generalize the existing distance-only `value_prompt` input (`ApplicationVerification::saveDistance()`) into a generic "board-entered value" control: numeric input, bounded live in the UI to `0..max_score`, saved via a new generic `saveValue()` endpoint (distance stays a special case of this that also shows the map pin).
- `proximity_deduction` — richest new UI: embed the distance-map widget (already built) showing the applicant's pin and the target school, now also plotting every matched row from `application_competing_school` as secondary markers; list them below the map with distance + an exclude checkbox/reason box per school (writer/president only, same as today's flag reason requirement); show the live computed deduction total that updates when a school is excluded/re-included.

Implementation shape: `ApplicationVerification::workspace()` response gains a `scoring_type`/`scoring_display` block per field (computed tier/score, lookup result, or competing-school list as applicable); `session-workspace.js`'s field-rendering switch gets one new branch per strategy instead of the current single rendering path.

### 7. Key files to touch

- `database/schema.sql` — done (see §1)
- `src/app/models/InstitutionIntake.php` — fix `recalculateScores()`, add `recalculateScoresForBoard()`, `recalculateScoreFor()`
- `src/app/models/scoring/ScoreCalculator.php` + `ScoringStrategy.php` + the 5 strategy classes (new)
- `src/app/models/ProximityCalculator.php` (new)
- `src/app/models/Session.php` — `completeRound()` (line 865) to call the new recalculation
- `src/app/models/ApplicationVerification.php` — generalize `saveDistance()`/add an exclusion endpoint for `application_competing_school`
- `src/app/controllers/api/BoardApiController.php`, `ApplicationVerificationApiController.php` — wire new endpoints/responses
- `src/public/assets/js/shared/distance-map.js`, `src/public/assets/js/board/session-workspace.js` — render/exclude competing schools
- Platform admin template-builder views + institution profile view

### 8. Verification plan

- Unit-test each strategy class against the circular's actual worked examples (e.g. 4-year-old deed → 80% of max; the 6-row electoral table; a 3-competing-school proximity deduction) as fixtures.
- Exercise `InstitutionIntake::recalculateScoresForBoard()` end-to-end against seeded test data (`database/seed.sql` or the existing `tests/board/` fixtures) covering: all fields verified (calculated), some pending (excluded from calculation, counted as pending), a fraud-marked application (excluded/zeroed), and an appeal that flips a field after completion (re-triggers recompute).
- Manually click through: board completes a round → scores appear in `application_category` → platform admin appeal overturns a flag → score updates without re-clicking "complete round".
- Confirm the proximity map UI against a seeded pair of schools within radius of different mediums (should NOT count) and same medium (should count), and that excluding a school on the map immediately reflects in the recalculated score.

## Step-by-step execution breakdown

Each step is small, independently committable, and testable before moving to the next. Earlier steps intentionally keep the existing (broken) call path dormant/unused until the engine is ready, so the app never sits in a half-migrated state.

1. ~~Reconcile scoring-adjacent schema drift~~ (done — `institution_admission_round.pipeline_stage` added; interview-allocation tables intentionally left untouched, handled via `list`/`enlisted_applications`).
2. ~~Schema migration A — `field.scoring_config`.~~ Done.
3. ~~Schema migration B — `category.max_total_score`.~~ Done.
4. ~~Schema migration C — institution geodata attributes (`gender_type`, `has_primary_section`, `institution_medium`).~~ Done.
5. ~~Schema migration D — `application_competing_school`.~~ Done.
6. **Build the strategy interface + 4 non-proximity strategies in isolation.** `ScoringStrategy` interface, `FixedOnVerificationStrategy`, `BucketedStrategy`, `LookupTableStrategy`, `ManualEntryStrategy`, plus `ScoringStrategyFactory`. Unit-test each against the circular's worked examples purely as PHP objects — no DB, no controller wiring yet.
7. **Build `ScoreCalculator`** using the factory from step 6, operating on plain arrays (fields + responses + context) passed in by a caller — still not wired to `InstitutionIntake`.
8. **Fix `InstitutionIntake::recalculateScores()`.** Point it at the new `ScoreCalculator`, update its read query to pull `scoring_config` and the live per-field lane (factor lane derivation out of `Session::applicationLane()` into a shared helper rather than duplicating it). Verify via the existing `recalculate_scores` admin action (`InstitutionIntakeApiController::stagePipeline()`) — this alone fixes the fatal-error bug, independent of the board-president trigger.
9. **Add `InstitutionIntake::recalculateScoresForBoard()` and `recalculateScoreFor()`**, scoped via `application_board_allocation` / a single `(application_id, category_id)` pair respectively, reusing the same read/compute/save path as step 8.
10. **Wire the board-president trigger.** `Session::completeRound()` calls `recalculateScoresForBoard()` in the same transaction as the `review_board_assignment` update. Manually test: complete a round, confirm `application_category.score` populates for exactly that board's applications.
11. **Build `ProximityCalculator`** (haversine + medium/gender/religion-quota eligibility filtering) writing to `application_competing_school`, independent of the UI. Unit/integration-test against seeded institutions at known distances and medium combinations.
12. **Add `ProximityDeductionStrategy`**, reading non-excluded `application_competing_school` rows, and register it in the factory from step 6.
13. **Wire appeal/correction re-trigger.** Find and hook every post-completion write path (appeal overturning a flag, fraud flag toggle, competing-school exclusion) to call `recalculateScoreFor()`.
14. **Board session workspace UI — read side first.** Extend `ApplicationVerification::workspace()` to return a `scoring_display` block per field (computed tier/lookup result/competing-school list); update `session-workspace.js` to render it per `scoring_type` (still read-only for proximity at this point — no exclude action yet).
15. **Board session workspace UI — write side.** Generalize `saveDistance()` into `saveValue()` for `manual_entry`/numeric `bucketed` fields; add the competing-school exclude/include endpoint and map-marker UI, wired into the same authorization (`canWrite()`/writer-or-president/round-not-locked) as existing field actions.
16. **Platform admin configuration UI.** Field editor's `scoring_type` dropdown + strategy-specific structured sub-forms; category editor's `max_total_score` input; institution profile's medium checkboxes/gender_type/has_primary_section fields.
17. **End-to-end pass.** Walk a seeded admission round through: template authoring with all 5 scoring types → applicant submission → board verification (including competing-school review) → complete round → scores populated → an appeal that changes a score after completion.
