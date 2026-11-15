<form
    class="board-inline-form"
    id="announcement-form"
    data-author-name="<?= e($officialUser['name']) ?>"
    data-author-initials="<?= e($officialUser['initials']) ?>"
    novalidate
    data-board-id="<?= (int) $board['databaseId'] ?>"
>
    <p class="board-form-intro">
        Posting to all members of
        <strong><?= e($board['name']) ?></strong>
    </p>

    <div class="board-form-field">
        <label for="announcement-title">Title</label>
        <input
            id="announcement-title"
            name="title"
            type="text"
            maxlength="150"
            placeholder="Title"
            required
        >
        <p class="board-field-error" data-error-for="title"></p>
    </div>

    <div class="board-form-field">
        <label for="announcement-body">Message</label>
        <textarea
            id="announcement-body"
            name="body"
            rows="4"
            maxlength="600"
            placeholder="Write your announcement…"
            required
        ></textarea>
        <div class="board-character-row">
            <p class="board-field-error" data-error-for="body"></p>
            <span id="announcement-character-count">0 / 600</span>
        </div>
    </div>

    <p id="announcement-feedback" role="status"></p>
    
    <div class="board-form-actions">
        <button class="board-secondary-button" data-announcement-cancel type="button" id="cancel-announcement">
            Cancel
        </button>
        <button class="board-primary-button" type="submit" id="submit-announcement">
            Post announcement
        </button>
    </div>
</form>
