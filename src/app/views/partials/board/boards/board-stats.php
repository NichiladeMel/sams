<?php require_once __DIR__ . '/../icons.php'; ?>
<section class="board-stats-card" aria-label="Application progress">
    <dl class="board-stats-list">
        <div class="board-stat">
            <dt>Assigned</dt>
            <dd><?= number_format($assigned) ?></dd>
        </div>
        <div class="board-stat">
            <dt>Reviewed</dt>
            <dd><?= number_format($reviewed) ?></dd>
        </div>
        <div class="board-stat">
            <dt>Pending</dt>
            <dd class="is-pending"><?= number_format($pending) ?></dd>
        </div>
    </dl>

    <div class="board-stats-progress">
        <div class="board-stats-progress-label">
            <span><?= e($board['stage']) ?></span>
            <strong><?= $progress ?>% reviewed</strong>
        </div>
        <div
            class="board-stats-track"
            role="progressbar"
            aria-label="<?= e($board['stage']) ?> progress"
            aria-valuenow="<?= $progress ?>"
            aria-valuemin="0"
            aria-valuemax="100"
        >
            <span style="width: <?= $progress ?>%"></span>
        </div>
    </div>
</section>
