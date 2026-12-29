<?php
require_once __DIR__ . '/../../partials/board/icons.php';

$selectedBoard = (string) ($_GET['board'] ?? 'all');
$sessionCount = count($sessions ?? []);

$formatSessionDate = static function (string $date): string {
    try {
        return (new DateTimeImmutable($date))->format('D, j F');
    } catch (Throwable $exception) {
        return $date;
    }
};

$formatSessionTime = static function (string $time): string {
    try {
        return (new DateTimeImmutable('2000-01-01 ' . $time))
            ->format('g:i A');
    } catch (Throwable $exception) {
        return $time;
    }
};
?>

<main class="board-page-content session-manager-page">

    <div class="board-page-heading session-manager-heading">
        <div>
            <h1>Session Manager</h1>
        </div>

        <span class="session-count" id="session-count">
            <?= $sessionCount ?> <?= $sessionCount === 1 ? 'Session' : 'Sessions' ?>
        </span>
    </div>

    <section class="session-manager-card">

        <!-- Search and actions -->
        <div class="session-toolbar">

            <label class="session-search">
                <span class="visually-hidden">Search sessions</span>
                <span class="session-search-icon" aria-hidden="true">
                    ⌕
                </span>
                <input
                    type="search"
                    id="session-search"
                    placeholder="Search sessions"
                    autocomplete="off"
                >
            </label>

            <div class="session-toolbar-actions">

                <div class="session-filter-wrap">
                    <button
                        type="button"
                        class="session-filter-button"
                        id="session-filter-toggle"
                        aria-expanded="false"
                        aria-controls="session-filter-panel"
                    >
                        ☷
                        <span>Filters</span>
                        <span class="session-filter-count" id="session-filter-count" hidden>0</span>
                    </button>

                    <div class="session-filter-panel" id="session-filter-panel" hidden>

                        <fieldset>
                            <legend>Board</legend>

                            <label>
                                <input type="radio" name="session-board" value="all"
                                    <?= $selectedBoard === 'all' ? 'checked' : '' ?>>
                                All boards
                            </label>

                            <?php foreach ($boards as $board): ?>
                                <label>
                                    <input
                                        type="radio"
                                        name="session-board"
                                        value="<?= e($board['id']) ?>"
                                        <?= $selectedBoard === $board['id'] ? 'checked' : '' ?>
                                    >
                                    <?= e($board['name']) ?>
                                </label>
                            <?php endforeach; ?>
                        </fieldset>

                        <fieldset>
                            <legend>Status</legend>

                            <label>
                                <input type="radio" name="session-status" value="all" checked>
                                All
                            </label>

                            <label>
                                <input type="radio" name="session-status" value="live">
                                Live now
                            </label>

                            <label>
                                <input type="radio" name="session-status" value="scheduled">
                                Scheduled
                            </label>
                        </fieldset>

                        <button type="button" id="session-clear-filters">
                            Clear all filters
                        </button>
                    </div>
                </div>

                <button
                    type="button"
                    class="session-schedule-button"
                    id="session-schedule-toggle"
                >
                    <span aria-hidden="true">+</span>
                    Schedule session
                </button>

            </div>
        </div>

        <!-- Active board filter -->
        <div class="session-active-filter" id="session-active-filter" hidden>
            <span>
                Board:
                <strong id="session-active-board-name"></strong>
            </span>
            <button type="button" id="session-clear-board" aria-label="Clear board filter">
                &times;
            </button>
        </div>

        <!-- Schedule session form -->
        <form class="session-scheduler" id="session-scheduler" hidden>

            <div class="session-scheduler-heading">
                <div>
                    <h2>Schedule a session</h2>
                    <p>Enter the details for the new board session.</p>
                </div>

                <button
                    type="button"
                    id="session-scheduler-close"
                    aria-label="Close scheduling form"
                >
                    &times;
                </button>
            </div>

            <div class="session-form-grid">

                <label>
                    Board
                    <select name="boardId" id="schedule-board" required>
                        <?php foreach ($boards as $board): ?>
                            <option
                                value="<?= e($board['id']) ?>"
                                data-writers="<?= e(json_encode(array_column($board['members'], 'name'))) ?>"
                            >
                                <?= e($board['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label>
                    Session title
                    <input type="text" name="title" id="schedule-title"
                        placeholder="e.g. Verification batch 7" required>
                </label>

                <label>
                    Date
                    <input type="date" name="date" id="schedule-date" required>
                </label>

                <label>
                    Start time
                    <input type="time" name="time" id="schedule-time" required>
                </label>

                <label>
                    Session writer
                    <select name="writer" id="schedule-writer" required>
                        <option value="">Select a writer</option>
                    </select>
                </label>

            </div>

            <div class="session-form-actions">
                <button type="button" class="session-cancel-button" id="session-scheduler-cancel">
                    Cancel
                </button>
                <button type="submit" class="session-save-button">
                    Schedule session
                </button>
            </div>

        </form>

        <!-- Sessions table -->
        <div class="session-table-wrap" id="session-table-wrap">

            <table class="session-table">
                <thead>
                    <tr>
                        <th class="session-enter-heading">
                            <span class="visually-hidden">Enter session</span>
                        </th>
                        <th>Session</th>
                        <th>Board</th>
                        <th>Date</th>
                        <th>Start time</th>
                        <th>Writer</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody id="session-table-body">

                    <?php foreach ($sessions as $session): ?>
                        <tr
                            data-session-row
                            data-session-id="<?= e($session['id']) ?>"
                            data-board-id="<?= e($session['boardId']) ?>"
                            data-status="<?= e($session['status']) ?>"
                            data-sort-date="<?= e($session['date'] . $session['time']) ?>"
                            data-search="<?= e(strtolower(
                                $session['title'] . ' ' .
                                $session['boardName'] . ' ' .
                                $session['writer']
                            )) ?>"
                        >
               
                            <td class="session-enter-cell">
                                <?php if ($session['status'] === 'live'): ?>
                                    <button
                                        type="button"
                                        class="session-enter-button"
                                        aria-label="<?= e('Enter ' . $session['title']) ?>"
                                        title="Enter session"
                                    >
                                        <?= renderBoardIcon('chevron-right') ?>
                                    </button>
                                <?php endif; ?>
                            </td>

                            <td class="session-title-cell">
                                <?= e($session['title']) ?>
                            </td>

                            <td><?= e($session['boardName']) ?></td>

                            <td><?= e($formatSessionDate($session['date'])) ?></td>

                            <td class="session-time-cell">
                                <?= e($formatSessionTime($session['time'])) ?>
                            </td>

                            <td><?= e($session['writer']) ?></td>

                            <td>
                                <span class="session-status status-<?= e($session['status']) ?>">
                                    <span class="session-status-dot"></span>
                                    <?= ['live' => 'Live now', 'completed' => 'Completed'][$session['status']] ?? 'Scheduled' ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                </tbody>
            </table>

        </div>

        <!-- Empty state -->
        <div class="session-empty-state" id="session-empty-state"
            <?= $sessionCount > 0 ? 'hidden' : '' ?>>
            <span class="session-empty-icon">
                ▦
            </span>
            <h2>No upcoming sessions</h2>
            <p id="session-empty-message">
                Schedule a session to get started.
            </p>
        </div>

        <!-- Pagination -->
        <div class="session-pagination" id="session-pagination">
            <button type="button" id="session-previous" disabled>
                Previous
            </button>

            <div id="session-page-numbers"></div>

            <button type="button" id="session-next">
                Next
            </button>
        </div>

    </section>
</main>
<?php require __DIR__ . '/../../partials/board/session-details-drawer.php'; ?>