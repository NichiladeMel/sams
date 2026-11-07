
(function () {
    'use strict';

    var sidebar = document.getElementById('board-sidebar');
    var overlay = document.querySelector('[data-sidebar-overlay]');
    var openButton = document.querySelector('[data-sidebar-open]');
    var closeButton = document.querySelector('[data-sidebar-close]');
    var greetingElement = document.getElementById('greeting');

    function updateGreeting() {
        if (!greetingElement) {
            return;
        }

        var hour = new Date().getHours();

        if (hour < 12) {
            greetingElement.textContent = 'Good morning';
        } else if (hour < 17) {
            greetingElement.textContent = 'Good afternoon';
        } else {
            greetingElement.textContent = 'Good evening';
        }
    }

    function openSidebar() {
        if (!sidebar || !overlay) {
            return;
        }

        sidebar.classList.add('is-open');
        overlay.hidden = false;
        document.body.classList.add('board-menu-open');

        if (openButton) {
            openButton.setAttribute('aria-expanded', 'true');
        }

        if (closeButton) {
            closeButton.focus();
        }
    }

    function closeSidebar() {
        if (!sidebar || !overlay) {
            return;
        }

        sidebar.classList.remove('is-open');
        overlay.hidden = true;
        document.body.classList.remove('board-menu-open');

        if (openButton) {
            openButton.setAttribute('aria-expanded', 'false');
        }
    }

    if (openButton) {
        openButton.addEventListener('click', openSidebar);
    }

    if (closeButton) {
        closeButton.addEventListener('click', closeSidebar);
    }

    if (overlay) {
        overlay.addEventListener('click', closeSidebar);
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 1023) {
            closeSidebar();
        }
    });

    updateGreeting();
})();


/* Notification dropdown */
(function () {
    'use strict';

    var menu = document.querySelector('[data-notifications-menu]');

    if (!menu) {
        return;
    }

    var toggle = menu.querySelector('[data-notifications-toggle]');
    var popover = menu.querySelector('[data-notification-popover]');
    var rows = Array.prototype.slice.call(
        menu.querySelectorAll('[data-notification-item]')
    );
    var dot = menu.querySelector('[data-notification-dot]');
    var countLabel = menu.querySelector('[data-unread-count]');
    var emptyMessage = menu.querySelector('[data-notification-empty]');
    var filterButtons = Array.prototype.slice.call(
        menu.querySelectorAll('[data-notification-filter]')
    );

    var storageKey = 'sams-board-notifications-read-v1';
    var activeFilter = 'all';
    var readIds = [];

    try {
        readIds = JSON.parse(localStorage.getItem(storageKey) || '[]');

        if (!Array.isArray(readIds)) {
            readIds = [];
        }
    } catch (error) {
        readIds = [];
    }

    function saveReadIds() {
        try {
            localStorage.setItem(storageKey, JSON.stringify(readIds));
        } catch (error) {
            // The dropdown still works if browser storage is unavailable.
        }
    }

    function updateRow(row) {
        var id = row.dataset.notificationId;
        var unread = row.dataset.unread === '1' && readIds.indexOf(id) === -1;
        var indicator = row.querySelector('[data-unread-indicator]');

        row.dataset.unread = unread ? '1' : '0';
        row.classList.toggle('is-unread', unread);
        row.classList.toggle('is-read', !unread);

        if (indicator) {
            indicator.hidden = !unread;
        }

        return unread;
    }

    function updateDisplay() {
        var unreadCount = 0;
        var visibleCount = 0;

        rows.forEach(function (row) {
            var unread = updateRow(row);

            if (unread) {
                unreadCount += 1;
            }

            var visible = activeFilter === 'all' || unread;
            row.hidden = !visible;

            if (visible) {
                visibleCount += 1;
            }
        });

        if (countLabel) {
            countLabel.textContent = unreadCount;
        }

        var sidebarBadge = document.querySelector(
            '.sidebar-nav-link[href="/board/notifications"] .nav-badge'
        );

        if (sidebarBadge) {
            sidebarBadge.textContent = unreadCount;
            sidebarBadge.hidden = unreadCount === 0;
            sidebarBadge.setAttribute('aria-label', unreadCount + ' unread');
        }

        if (dot) {
            dot.hidden = unreadCount === 0;
        }

        if (toggle) {
            toggle.setAttribute(
                'aria-label',
                'Notifications, ' + unreadCount + ' unread'
            );
        }

        if (emptyMessage) {
            emptyMessage.hidden = visibleCount !== 0;
        }

        filterButtons.forEach(function (button) {
            var active = button.dataset.notificationFilter === activeFilter;

            button.classList.toggle('is-active', active);
            button.setAttribute('aria-selected', active ? 'true' : 'false');
        });
    }

    function markRead(row) {
        var id = row.dataset.notificationId;

        if (id && readIds.indexOf(id) === -1) {
            readIds.push(id);
            saveReadIds();
        }

        updateDisplay();
    }

    function closeMenu() {
        popover.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
    }

    rows.forEach(function (row) {
        if (readIds.indexOf(row.dataset.notificationId) !== -1) {
            row.dataset.unread = '0';
        }

        var link = row.querySelector('[data-notification-open]');

        if (link) {
            link.addEventListener('click', function () {
                markRead(row);
            });
        }
    });

    toggle.addEventListener('click', function () {
        var opening = popover.hidden;

        popover.hidden = !opening;
        toggle.setAttribute('aria-expanded', opening ? 'true' : 'false');
    });

    document.addEventListener('click', function (event) {
        if (!menu.contains(event.target)) {
            closeMenu();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeMenu();
        }
    });

    filterButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            activeFilter = button.dataset.notificationFilter;
            updateDisplay();
        });
    });
    updateDisplay();
})();
