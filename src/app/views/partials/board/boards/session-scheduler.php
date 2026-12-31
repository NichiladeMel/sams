<?php require_once __DIR__ . '/../icons.php'; ?>

<form class="board-inline-form" id="session-scheduler-form" novalidate>
    <p class="board-form-intro">
        Scheduling a session for <strong><?= e($board['name']) ?></strong>.
        All members will be notified.
    </p>

    <div class="session-scheduler-grid">
        <div class="board-form-field">
            <label for="session-title">Session name</label>
            <input
                id="session-title"
                name="title"
                type="text"
                value="Verification batch <?= count($board['sessions']) + 1 ?>"
                required
            >
            <p class="board-field-error" data-error-for="title"></p>
        </div>

        <div class="board-form-field">
            <label for="session-date">Date</label>
            <input id="session-date" name="date" type="date" required>
            <p class="board-field-error" data-error-for="date"></p>
        </div>

        <div class="board-form-field">
            <label for="session-time">Start time</label>
            <input id="session-time" name="time" type="time" value="09:00" required>
            <p class="board-field-error" data-error-for="time"></p>
        </div>

        <div class="board-form-field">
            <label for="session-writer">Writer</label>
            <select id="session-writer" name="writer" required>
                <option value="">Select a member</option>
                <?php foreach ($board['members'] as $member): ?>
                    <option value="<?= e($member['id']) ?>" data-name="<?= e($member['name']) ?>">
                        <?= e($member['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="board-field-error" data-error-for="writer"></p>
        </div>
    </div>

    <div class="board-form-actions">
        <button class="board-secondary-button" type="button" id="cancel-session">
            Cancel
        </button>
        <button class="board-primary-button" type="submit" id="submit-session">
            Schedule session
        </button>
    </div>
</form>
