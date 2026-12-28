<?php
$statusCounts = [
    'Not reviewed' => $pending,
    'Pending Signoff' => $pendingSignoff,
    'Verified' => $verified,
    'Rejected' => $rejected,
];
?>
<section class="review-kanban board-session-summary<?= $board['isPresident'] ? ' has-round-action' : '' ?>" aria-label="Application progress" tabindex="0">
    <?php foreach ($statusCounts as $status => $total): ?>
        <div class="review-lane">
            <header><h2><?= e($status) ?></h2></header>
            <p class="review-total"><?= number_format($total) ?></p>
        </div>
    <?php endforeach; ?>
    <?php if ($board['isPresident']): ?>
        <div class="verification-round-action">
            <h2>Verification round</h2>
            <?php if ($roundCompletedAt !== null): ?>
                <p>Completed by <?= e($roundCompletedBy ?? 'a board member') ?> on <?= e($roundCompletedAt) ?>.</p>
                <button type="button" class="board-primary-button" id="complete-verification-round" disabled>Verification round complete</button>
            <?php else: ?>
                <p>Notify the institution admin when verification is complete.</p>
                <button
                    type="button"
                    class="board-primary-button"
                    id="complete-verification-round"
                    <?= $roundReady ? '' : 'disabled' ?>
                >Complete verification round</button>
            <?php endif; ?>
            <p id="verification-round-feedback" role="status" hidden></p>
        </div>
    <?php endif; ?>
</section>
