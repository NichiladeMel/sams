<?php
/*
  Mirrors partials/board/pipeline-progress.php's server-rendered approach for the
  first paint (stepper + board progress for $selectedRound, looped via PHP, no JS
  needed just to see the page). Unlike board's dashboard, this one is interactive
  (click a round, edit dates, assign a board) with no backend to call yet, so a
  JSON island carries the same mock data to dashboard.js, which takes over after
  the first paint without ever disagreeing with what PHP already rendered.
*/

$stepCount = count($pipelineSteps);
$selectedStage = null;
foreach ($pipelineSteps as $stage) {
    if ($stage['label'] === $selectedRound) {
        $selectedStage = $stage;
        break;
    }
}
$selectedBoards = $boardProgressByRound[$selectedRound] ?? [];
?>

<section class="panel dash-hero" aria-labelledby="dashHeroTitle">
    <button type="button" class="dash-hero-edit-btn" id="editStagesBtn" aria-label="Edit evaluation rounds">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path></svg>
    </button>

    <div class="dash-hero-stepper-wrap">
        <ol class="dash-hero-stepper" id="heroStepper">
            <?php foreach ($pipelineSteps as $index => $stage): ?>
                <?php
                $isLast = $index === $stepCount - 1;
                $isSelected = $stage['label'] === $selectedRound;
                $classes = 'dash-hero-step';
                if ($stage['state'] !== '') {
                    $classes .= ' is-' . $stage['state'];
                }
                if ($isSelected) {
                    $classes .= ' is-selected';
                }
                ?>
                <li class="<?= e($classes) ?>" data-round="<?= e($stage['label']) ?>">
                    <?php if (!$isLast): ?>
                        <span class="dash-hero-step-connector<?= $stage['state'] === 'done' ? ' is-done' : '' ?>" aria-hidden="true"></span>
                    <?php endif; ?>

                    <button type="button" class="dash-hero-step-btn" data-round-btn="<?= e($stage['label']) ?>" aria-pressed="<?= $isSelected ? 'true' : 'false' ?>" aria-label="Show board progress for <?= e($stage['label']) ?>">
                        <span class="dash-hero-step-dot"><?= $stage['state'] === 'done' ? '&check;' : e((string) ($index + 1)) ?></span>
                        <span class="dash-hero-step-label">
                            <?= e($stage['label']) ?>
                            <span class="dash-hero-step-dates"><?= e($stage['startDate']) ?> &ndash; <?= e($stage['endDate']) ?></span>
                        </span>
                    </button>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>

    <div class="dash-hero-summary">
        <p class="dash-hero-eyebrow">Current Admission Round</p>
        <h2 class="dash-hero-title" id="dashHeroTitle"><span id="heroApplicantsCount"><?= e((string) ($selectedStage['startingApplicants'] ?? 0)) ?></span> Applications</h2>
    </div>
</section>

<section class="panel" aria-labelledby="progressTitle">
    <div class="panel-header">
        <h2 class="panel-title" id="progressTitle">Board Evaluation Progress<span id="progressRoundLabel"><?= $selectedRound !== '' ? ' — ' . e($selectedRound) : '' ?></span></h2>
        <button type="button" class="btn-primary" id="assignBoardBtn">Assign Board</button>
    </div>

    <ul class="dash-progress-list" id="boardProgressList">
        <?php if (!$selectedBoards): ?>
            <li class="dash-empty-note">No boards are active during this round.</li>
        <?php else: ?>
            <?php foreach ($selectedBoards as $board): ?>
                <?php
                $percent = $board['completed'] ? 100 : (int) round(($board['reviewed'] / max($board['total'], 1)) * 100);
                ?>
                <li class="dash-progress-item<?= $board['completed'] ? ' is-complete' : '' ?>">
                    <div class="dash-progress-heading">
                        <span>
                            <?= e($board['name']) ?>
                            <?php if ($board['completed']): ?>
                                <span class="dash-progress-complete-badge">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"></path></svg>
                                    Round completed
                                </span>
                            <?php endif; ?>
                        </span>
                        <span class="dash-progress-percent"><?= e((string) $percent) ?>%</span>
                    </div>
                    <div class="dash-progress-track">
                        <span class="dash-progress-fill" style="width: <?= e((string) $percent) ?>%"></span>
                    </div>
                    <p class="dash-progress-caption">
                        <?php if ($board['completed']): ?>
                            Round completed &mdash; <?= e((string) $board['total']) ?>/<?= e((string) $board['total']) ?> applications reviewed
                        <?php else: ?>
                            <strong><?= e((string) $board['reviewed']) ?> of <?= e((string) $board['total']) ?></strong> applications reviewed
                        <?php endif; ?>
                    </p>
                </li>
            <?php endforeach; ?>
        <?php endif; ?>
    </ul>
</section>

<script type="application/json" id="dashboardData">
<?= json_encode([
    'pipelineSteps' => $pipelineSteps,
    'boardProgressByRound' => $boardProgressByRound,
    'allBoards' => $allBoards,
    'selectedRound' => $selectedRound,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>
</script>

<div class="dash-modal-overlay" id="dashModalBackdrop"></div>

<div class="dash-modal-overlay" id="stagesModalOverlay">
    <div class="dash-modal" role="dialog" aria-modal="true" aria-labelledby="stagesModalTitle">
        <form id="stagesForm">
            <div class="dash-modal-head">
                <h2 id="stagesModalTitle">Edit Evaluation Rounds</h2>
                <button type="button" class="dash-modal-close" id="closeStagesModal" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"></path></svg>
                </button>
            </div>
            <div class="dash-modal-body">
                <p class="readonly-note" style="margin-bottom: 12px;">Drag a round to reorder it. Expand a round to edit its dates &mdash; only rounds that haven't started yet can be changed.</p>
                <ul class="dash-stage-list" id="stageRows"></ul>
                <button type="button" class="btn-secondary" id="addStageBtn">+ Add Evaluation Round</button>
            </div>
            <div class="dash-modal-foot">
                <button type="button" class="btn-secondary" id="cancelStages">Cancel</button>
                <button type="submit" class="btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<div class="dash-modal-overlay" id="assignBoardModalOverlay">
    <div class="dash-modal" role="dialog" aria-modal="true" aria-labelledby="assignBoardModalTitle">
        <form id="assignBoardForm">
            <div class="dash-modal-head">
                <h2 id="assignBoardModalTitle">Assign Board</h2>
                <button type="button" class="dash-modal-close" id="closeAssignBoardModal" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"></path></svg>
                </button>
            </div>
            <div class="dash-modal-body">
                <p class="readonly-note" id="assignBoardRoundNote" style="margin-bottom: 12px;"></p>
                <div class="form-group">
                    <label for="assignBoardSelect">Board</label>
                    <select id="assignBoardSelect"></select>
                </div>
                <div class="form-group">
                    <label for="assignBoardCount">Applications to assign</label>
                    <input type="number" id="assignBoardCount" min="1" step="1" required placeholder="e.g. 20">
                </div>
                <p id="assignBoardMessage" role="status" style="font-size: 13px; margin-top: 10px;"></p>
            </div>
            <div class="dash-modal-foot">
                <button type="button" class="btn-secondary" id="cancelAssignBoard">Cancel</button>
                <button type="submit" class="btn-primary">Assign</button>
            </div>
        </form>
    </div>
</div>
