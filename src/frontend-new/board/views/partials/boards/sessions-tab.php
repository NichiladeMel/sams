
<?php
$sessionStatusOrder = ['live' => 0, 'scheduled' => 1, 'completed' => 2];

$sessions = $board['sessions'];
usort($sessions, static function (array $a, array $b) use ($sessionStatusOrder): int {
    $statusComparison = $sessionStatusOrder[$a['status']] <=> $sessionStatusOrder[$b['status']];

    if ($statusComparison !== 0) {
        return $statusComparison;
    }

    if ($a['status'] === 'completed') {
        return strcmp($b['date'], $a['date']);
    }

    return strcmp($a['date'], $b['date']);
});

$assigned = (int) $board['assigned'];
$reviewed = (int) $board['reviewed'];
$pending = max(0, $assigned - $reviewed);
$progress = $assigned > 0 ? (int) round(($reviewed / $assigned) * 100) : 0;
$upcomingCount = count(array_filter(
    $sessions,
    static fn(array $session): bool => $session['status'] === 'scheduled'
));
?>
<div class="board-sessions-content">
    <?php require $frontendRoot . '/board/views/partials/boards/board-stats.php'; ?>

    <section class="board-data-card">
        <div class="board-toolbar board-sessions-toolbar">
            <div>
                <h2>Sessions</h2>
                <p><?= count($sessions) ?> total · <?= $upcomingCount ?> upcoming</p>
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
            <?php require $frontendRoot . '/board/views/partials/boards/session-scheduler.php'; ?>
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
                            <th scope="col">Date</th>
                            <th scope="col">Session</th>
                            <th scope="col">Writer</th>
                            <th scope="col" class="numeric-cell">Reviewed</th>
                            <th scope="col">Status</th>
                            <th scope="col"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody id="sessions-table-body">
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
                            <tr data-session-row data-status="<?= boardEscape($status) ?>">
                                <td class="session-date-cell">
                                    <strong><?= boardEscape($formattedDate) ?></strong>
                                    <span><?= boardEscape($formattedTime) ?></span>
                                </td>
                                <td class="session-title-cell"><?= boardEscape($session['title']) ?></td>
                                <td><?= boardEscape($session['writer']) ?></td>
                                <td class="numeric-cell"><?= $session['reviewed'] === null ? '—' : (int) $session['reviewed'] ?></td>
                                <td>
                                    <span class="session-status-label is-<?= boardEscape($status) ?>">
                                        <span class="status-dot"></span>
                                        <?= boardEscape($statusLabels[$status] ?? ucfirst($status)) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($status === 'live'): ?>
                                        <a class="session-enter-link" href="/official/sessions">
                                            Enter <?= renderBoardIcon('arrow-right', 'icon') ?>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
