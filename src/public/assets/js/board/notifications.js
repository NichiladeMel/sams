
document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    const storageKey = 'sams-board-notifications-read-v1';

    const rows = Array.from(
        document.querySelectorAll('[data-page-notification]')
    );

    const filterButtons = Array.from(
        document.querySelectorAll(
            '.notifications-page [data-notification-filter]'
        )
    );

    const unreadCountLabel = document.querySelector(
        '[data-page-unread-count]'
    );

    const emptyMessage = document.querySelector(
        '[data-page-empty]'
    );

    let activeFilter = 'all';
    let readIds = [];

    try {
        const saved = JSON.parse(
            localStorage.getItem(storageKey) || '[]'
        );

        readIds = Array.isArray(saved) ? saved : [];
    } catch (error) {
        readIds = [];
    }

    function saveReadIds() {
        try {
            localStorage.setItem(
                storageKey,
                JSON.stringify(readIds)
            );
        } catch (error) {
            // Continue working when browser storage is unavailable.
        }
    }

    function isUnread(row) {
        const id = row.dataset.notificationId;

        return row.dataset.unread === '1'
            && !readIds.includes(id);
    }

    function updateDisplay() {
        let unreadCount = 0;
        let visibleCount = 0;

        rows.forEach(function (row) {
            const unread = isUnread(row);
            const dot = row.querySelector(
                '[data-page-unread-dot]'
            );

            row.classList.toggle('is-unread', unread);
            row.classList.toggle('is-read', !unread);

            if (dot) {
                dot.hidden = !unread;
            }

            if (unread) {
                unreadCount++;
            }

            const visible =
                activeFilter === 'all' || unread;

            row.hidden = !visible;

            if (visible) {
                visibleCount++;
            }
        });

        if (unreadCountLabel) {
            unreadCountLabel.textContent = unreadCount;
        }

        if (emptyMessage) {
            emptyMessage.hidden = visibleCount !== 0;
            emptyMessage.textContent =
                activeFilter === 'unread'
                    ? 'You have no unread notifications.'
                    : 'No notifications available.';
        }

        filterButtons.forEach(function (button) {
            const active =
                button.dataset.notificationFilter === activeFilter;

            button.classList.toggle('is-active', active);
            button.setAttribute(
                'aria-selected',
                active ? 'true' : 'false'
            );
        });
    }

    function markRead(row) {
        const id = row.dataset.notificationId;

        if (id && !readIds.includes(id)) {
            readIds.push(id);
            saveReadIds();
        }

        row.dataset.unread = '0';
        updateDisplay();
    }

    filterButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            activeFilter = button.dataset.notificationFilter;
            updateDisplay();
        });
    });

    rows.forEach(function (row) {
        const link = row.querySelector(
            '.notifications-list-link'
        );

        if (link) {
            link.addEventListener('click', function () {
                markRead(row);
            });
        }
    });

    // Opening a notification from the popup passes its ID in the URL.
    const selectedId = new URLSearchParams(
        window.location.search
    ).get('id');

    if (selectedId) {
        const selectedRow = rows.find(function (row) {
            return row.dataset.notificationId === selectedId;
        });

        if (selectedRow) {
            markRead(selectedRow);
        }
    }

    updateDisplay();
});
