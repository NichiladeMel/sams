<?php require_once __DIR__ . '/icons.php'; ?>

<aside class="sessions-panel" aria-labelledby="sessions-heading">
    <div class="sessions-panel-heading">
        <h2 id="sessions-heading">Sessions</h2>
        <a class="schedule-link" href="/board/sessions">
            <?= renderBoardIcon('plus', 'icon') ?>
            <span>Schedule</span>
        </a>
    </div>

    <div class="active-session-wrap">
        <?php if ($activeSession !== null): ?>
            <section class="active-session-card" aria-label="Current active session">
                <div class="active-session-meta">
                    <span class="live-status">
                        <span class="live-dot" aria-hidden="true"></span>
                        Live now
                    </span>
                    <span class="session-since">Since <?= e($activeSession['since']) ?></span>
                </div>

                <h3>
                    <?= e($activeSession['board']) ?>
                    <span aria-hidden="true">—</span>
                    <?= e($activeSession['title']) ?>
                </h3>

                <p class="active-session-details">
                    Writer: <?= e($activeSession['writer']) ?>
                    <span aria-hidden="true">·</span>
                    <?= e($activeSession['openedAgo']) ?> running
                </p>

                <a class="enter-session-button" href="/board/sessions">
                    <?= renderBoardIcon('arrow-right', 'icon') ?>
                    <span>Enter Session</span>
                </a>
            </section>
        <?php else: ?>
            <p class="no-active-session">No session is currently live.</p>
        <?php endif; ?>

        <h3 class="upcoming-label">Upcoming</h3>
    </div>

    <ul class="upcoming-session-list">
        <?php if (empty($upcomingSessions)): ?>
            <li class="no-upcoming-sessions">No upcoming sessions scheduled.</li>
        <?php endif; ?>
        <?php foreach ($upcomingSessions as $session): ?>
            <li class="upcoming-session">
                <div class="session-date">
                    <span><?= e($session['month']) ?></span>
                    <strong><?= e($session['day']) ?></strong>
                    <span><?= e($session['weekday']) ?></span>
                </div>

                <div class="upcoming-session-details">
                    <p class="session-time"><?= e($session['time']) ?></p>
                    <p class="upcoming-session-title"><?= e($session['title']) ?></p>
                    <p class="upcoming-session-board"><?= e($session['board']) ?></p>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="sessions-panel-footer">
        <a href="/board/sessions" class="view-sessions-link">
            <span>View all sessions</span>
            <?= renderBoardIcon('arrow-right', 'icon') ?>
        </a>
    </div>
</aside>
