<?php require_once __DIR__ . '/../icons.php'; ?>

<div class="board-sessions-content">
    <?php require __DIR__ . '/verification-summary.php'; ?>

    <section class="board-data-card">
        <div class="board-toolbar board-sessions-toolbar">
            <div>
                <h2>Sessions</h2>
            </div>

            <button
                type="button"
                class="board-primary-button"
                id="show-session-form"
                aria-expanded="false"
                aria-controls="session-scheduler"
            >
                <?= renderBoardIcon('plus', 'icon') ?>
                Schedule session
            </button>
        </div>

        <div id="session-scheduler" hidden>
            <?php require __DIR__ . '/session-scheduler.php'; ?>
        </div>

        <?php if (!$sessions): ?>
            <div class="board-empty-state">
                <span class="board-empty-icon"><?= renderBoardIcon('sessions') ?></span>
                <h2>No sessions scheduled</h2>
                <p>Schedule the first session to start reviewing applications.</p>
            </div>
        <?php else: ?>
            <div class="board-table-wrap">
                <table class="board-table board-sessions-table">
                    <thead>
                        <tr>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                            <th scope="col">Date</th>
                            <th scope="col">Session</th>
                            <th scope="col">Writer</th>
                            <th scope="col" class="numeric-cell">Reviewed</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody id="sessions-table-body" data-board-id="<?= e($board['id']) ?>">
                        <?php foreach ($sessions as $session): ?>
                            <?php
                            $status = $session['status'];
                            $statusLabels = [
                                'live' => 'Live now',
                                'scheduled' => 'Scheduled',
                                'completed' => 'Completed',
                            ];
                            $timestamp = strtotime($session['date']);
                            $formattedDate = $timestamp
                                ? date('D j M', $timestamp)
                                : $session['date'];
                            $timeParts = explode(':', $session['time']);
                            $hour = (int) ($timeParts[0] ?? 0);
                            $minute = $timeParts[1] ?? '00';
                            $formattedTime = (($hour % 12) ?: 12) . ':' . $minute . ' ' . ($hour >= 12 ? 'PM' : 'AM');
                            ?>
                            <tr
                                data-session-row
                                data-session-id="<?= e($session['id']) ?>"
                                data-board-id="<?= e($board['id']) ?>"
                                data-writer-ids="<?= e($session['writerIds'] ?? '') ?>"
                                data-status="<?= e($status) ?>"
                                data-date="<?= e($session['date']) ?>"
                                data-time="<?= e($session['time']) ?>"
                                data-search="<?= e(strtolower(
                                    $session['title'] . ' ' .
                                    $session['writer']
                                )) ?>"
                            >
                                <td class="board-session-enter-cell">
                                    <?php if ($session['status'] === 'live'): ?>
                                        <button
                                            type="button"
                                            class="board-session-enter-button"
                                            aria-label="<?= e('Enter ' . $session['title']) ?>"
                                            title="Enter session"
                                        >
                                            <?= renderBoardIcon('chevron-right') ?>
                                        </button>
                                    <?php endif; ?>
                                </td>
                                <td class="session-date-cell">
                                    <strong><?= e($formattedDate) ?></strong>
                                    <span><?= e($formattedTime) ?></span>
                                </td>
                                <td class="session-title-cell"><?= e($session['title']) ?></td>
                                <td><?= e($session['writer']) ?></td>
                                <td class="numeric-cell"><?= $session['reviewed'] === null ? '—' : (int) $session['reviewed'] ?></td>
                                <td>
                                    <span class="session-status-label is-<?= e($status) ?>">
                                        <span class="status-dot"></span>
                                        <?= e($statusLabels[$status] ?? ucfirst($status)) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/../session-details-drawer.php'; ?>
