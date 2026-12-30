
<?php
require_once __DIR__ . '/icons.php';

$currentStage = $roundStages[$currentStageIndex] ?? null;
$totalApplications = array_sum(array_column($boardProgress, 'total'));
$completedApplications = array_sum(array_column($boardProgress, 'completed'));
?>

<section class="pipeline-card" aria-labelledby="pipeline-heading">
    <div class="pipeline-stepper-wrap">
        <ol class="pipeline-stepper" aria-label="Admission pipeline stages">
            <?php foreach ($roundStages as $index => $stage): ?>
                <?php
                $done = $index < $currentStageIndex;
                $current = $index === $currentStageIndex;
                $last = $index === count($roundStages) - 1;
                ?>
                <li class="pipeline-step<?= $done ? ' is-done' : '' ?><?= $current ? ' is-current' : '' ?>"
                    <?= $current ? 'aria-current="step"' : '' ?>>

                    <?php if (!$last): ?>
                        <span class="step-connector<?= $done ? ' is-complete' : '' ?>"
                              aria-hidden="true"></span>
                    <?php endif; ?>

                    <span class="step-circle">
                        <?php if ($done): ?>
                            <?= renderBoardIcon('check', 'icon step-check') ?>
                        <?php else: ?>
                            <?= $index + 1 ?>
                        <?php endif; ?>
                    </span>

                    <span class="step-label"><?= e($stage) ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>

    <div class="pipeline-summary">
        <p class="pipeline-eyebrow">
            <?php if ($currentStage !== null): ?>
                Current stage — Stage <?= $currentStageIndex + 1 ?>
                of <?= count($roundStages) ?>
            <?php else: ?>
                All stages complete
            <?php endif; ?>
        </p>

        <h2 id="pipeline-heading">
            <?= $currentStage !== null ? e($currentStage) . ' in progress' : 'Pipeline complete' ?>
        </h2>

        <p class="pipeline-description">
            <strong><?= number_format($completedApplications) ?>
                of <?= number_format($totalApplications) ?></strong>
            applications done across your boards.
        </p>
    </div>

    <ul class="board-progress-list">
        <?php foreach ($boardProgress as $board): ?>
            <?php
            $percent = $board['total'] > 0
                ? (int) round(($board['completed'] / $board['total']) * 100)
                : 0;
            ?>
            <li class="board-progress-item">
                <div class="progress-heading">
                    <span><?= e($board['name']) ?></span>
                    <span class="progress-percent"><?= $percent ?>%</span>
                </div>

                <div
                    class="progress-track"
                    role="progressbar"
                    aria-label="<?= e($board['name'] . ' ' . ($currentStage ?? 'pipeline') . ' progress') ?>"
                    aria-valuenow="<?= $percent ?>"
                    aria-valuemin="0"
                    aria-valuemax="100"
                >
                    <span class="progress-fill" style="width: <?= $percent ?>%"></span>
                </div>

                <p class="progress-caption">
                    <strong><?= (int) $board['completed'] ?> /
                        <?= (int) $board['total'] ?></strong>
                    applications done
                </p>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
