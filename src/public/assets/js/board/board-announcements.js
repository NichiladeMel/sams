
document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    const root = document.querySelector('[data-board-announcements]');

    if (!root) return;

    /* Switch between announcement details and composer */
    const newAnnouncementButton = root.querySelector('#show-announcement-form');

    const announcementComposer = root.querySelector('#announcement-composer');

    const announcementDetails = root.querySelector('#announcement-detail-content');

    if (
        newAnnouncementButton &&
        announcementComposer &&
        announcementDetails
    ) {
        newAnnouncementButton.addEventListener('click', function () {
            const opening = announcementComposer.hidden;

            // Show one area at a time
            announcementComposer.hidden = !opening;
            announcementDetails.hidden = opening;

            newAnnouncementButton.setAttribute(
                'aria-expanded',
                String(opening)
            );

            if (opening) {
                const firstField = announcementComposer.querySelector(
                    'input:not([type="hidden"]), textarea, select'
                );

                if (firstField) {
                    firstField.focus();
                }
            }
        });
    }

    /* Cancel announcement creation and restore details */
    if (announcementComposer && announcementDetails) {
        const cancelButtons = announcementComposer.querySelectorAll(
            '[data-announcement-cancel], ' +
            '#cancel-announcement, ' +
            'button[type="reset"]'
        );

        cancelButtons.forEach(function (button) {
            button.addEventListener('click', function (event) {
                event.preventDefault();

                announcementComposer.hidden = true;
                announcementDetails.hidden = false;

                if (newAnnouncementButton) {
                    newAnnouncementButton.setAttribute(
                        'aria-expanded',
                        'false'
                    );
                }
            });
        });
    }

    const form = root.querySelector('#announcement-form');

    if (form) {
        const submitButton = form.querySelector('#submit-announcement');
        const feedback = form.querySelector('#announcement-feedback');
        const boardId = encodeURIComponent(form.dataset.boardId);

        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (submitButton.disabled) return;

            submitButton.disabled = true;
            feedback.textContent = '';

            try {
                const result = await window.SAMSApi.post(`/api/board/boards/${boardId}/announcements`, {
                    title: form.elements.namedItem('title').value.trim(),
                    body: form.elements.namedItem('body').value.trim()
                });

                const url = new URL(window.location.href);
                url.searchParams.set('tab', 'announcements');
                url.searchParams.set('announcement', String(result.data.announcement_id));
                window.location.assign(url.toString());
            } catch (error) {
                const fieldErrors = Object.values(error.data?.errors ?? {});
                feedback.textContent = fieldErrors.join(' ')
                    || error.data?.message
                    || 'Could not post the announcement. Please try again.';
            } finally {
                submitButton.disabled = false;
            }
        });
    }

    const actionError = root.querySelector('[data-announcement-action-error]');

    root.querySelectorAll('[data-delete-announcement]').forEach(function (button) {
        button.addEventListener('click', async function () {
            if (button.disabled || !window.confirm('Delete this announcement?')) return;

            button.disabled = true;
            actionError.hidden = true;
            actionError.textContent = '';

            const boardId = encodeURIComponent(root.dataset.boardId);
            const announcementId = encodeURIComponent(button.dataset.deleteAnnouncement);

            try {
                await window.SAMSApi.request(
                    `/api/board/boards/${boardId}/announcements/${announcementId}`,
                    { method: 'DELETE' }
                );

                const url = new URL(window.location.href);
                if (url.searchParams.get('announcement') === button.dataset.deleteAnnouncement) {
                    url.searchParams.delete('announcement');
                }
                window.location.replace(url.toString());
            } catch (error) {
                actionError.textContent = error.data?.message || 'Could not delete the announcement.';
                actionError.hidden = false;
                button.disabled = false;
            }
        });
    });

    const storageKey = 'sams-board-notifications-read-v1';
    const rows = Array.from(
        root.querySelectorAll('[data-board-announcement-item]')
    );
    const buttons = Array.from(
        root.querySelectorAll('[data-board-announcement-filter]')
    );
    const count = root.querySelector('[data-board-unread-count]');
    const empty = root.querySelector('[data-board-announcements-empty]');

    let filter = 'all';
    let readIds = [];

    try {
        const saved = JSON.parse(localStorage.getItem(storageKey) || '[]');
        readIds = Array.isArray(saved) ? saved : [];
    } catch (error) {
        readIds = [];
    }

    function save() {
        try {
            localStorage.setItem(storageKey, JSON.stringify(readIds));
        } catch (error) {
            // Continue if browser storage is unavailable.
        }
    }

    function update() {
        let unreadCount = 0;
        let visibleCount = 0;

        rows.forEach(function (row) {
            const id = row.dataset.notificationId;
            const unread = row.dataset.unread === '1'
                && !readIds.includes(id);

            row.classList.toggle('is-unread', unread);

            const dot = row.querySelector('[data-board-unread-dot]');
            if (dot) dot.hidden = !unread;

            if (unread) unreadCount++;

            const visible = filter === 'all' || unread;
            row.hidden = !visible;

            if (visible) visibleCount++;
        });

        if (count) count.textContent = unreadCount;

        if (empty) {
            empty.hidden = visibleCount > 0;
            empty.textContent = filter === 'unread'
                ? 'You have no unread announcements.'
                : 'No announcements available.';
        }

        buttons.forEach(function (button) {
            const active = button.dataset.boardAnnouncementFilter === filter;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-pressed', String(active));
        });
    }

    function markRead(id) {
        if (id && !readIds.includes(id)) {
            readIds.push(id);
            save();
        }
    }

    rows.forEach(function (row) {
        const link = row.querySelector('.notifications-list-link');

        if (link) {
            link.addEventListener('click', function () {
                markRead(row.dataset.notificationId);
            });
        }
    });

    buttons.forEach(function (button) {
        button.addEventListener('click', function () {
            filter = button.dataset.boardAnnouncementFilter;
            update();
        });
    });

    const selectedId = new URLSearchParams(
        window.location.search
    ).get('announcement');

    if (selectedId && rows.some(
        row => row.dataset.notificationId === selectedId
    )) {
        markRead(selectedId);
    }

    update();
});
