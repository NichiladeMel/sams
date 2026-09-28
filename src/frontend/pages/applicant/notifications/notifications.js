/**
 * SAMS Applicant Notifications JavaScript
 *
 * Read/unread state remains in localStorage because the current
 * notification_log schema has no is_read field.
 *
 * Mobile sidebar behavior is handled by assets/js/layout.js.
 */

const NOTIFICATIONS_ENDPOINT = '/sams/src/api/applicant/notifications';

let allNotifications = [];
let readStatusMap = loadReadStatus();


document.addEventListener('DOMContentLoaded', () => {
    const statusFilter = document.getElementById('filterStatus');
    const typeFilter = document.getElementById('filterType');
    const markAllButton = document.getElementById('btnMarkAllRead');

    statusFilter?.addEventListener('change', applyFilters);
    typeFilter?.addEventListener('change', applyFilters);
    markAllButton?.addEventListener('click', markAllAsRead);

    fetchNotifications();
});


function loadReadStatus() {
    try {
        const stored = JSON.parse(
            localStorage.getItem('sams_read_notifications')
        );

        return Array.isArray(stored)
            ? stored.map(Number).filter(Number.isFinite)
            : [];

    } catch (error) {
        console.warn(
            'Invalid notification read-state data was reset.',
            error
        );

        localStorage.removeItem('sams_read_notifications');
        return [];
    }
}


function saveReadStatus() {
    localStorage.setItem(
        'sams_read_notifications',
        JSON.stringify(readStatusMap)
    );
}


async function fetchNotifications() {
    try {
        const response = await fetch(NOTIFICATIONS_ENDPOINT, {
            method: 'GET',
            credentials: 'include'
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(
                data.message ||
                'Error loading notifications. Please try again.'
            );
        }

        allNotifications = Array.isArray(data.data)
            ? data.data
            : [];

        applyFilters();

    } catch (error) {
        console.error('Notifications fetch error:', error);

        renderEmptyState(
            error.message ||
            'Unable to load notifications.'
        );
    }
}


function applyFilters() {
    const statusFilter =
        document.getElementById('filterStatus')?.value || 'All';

    const typeFilter =
        document.getElementById('filterType')?.value || 'All';

    const filtered = allNotifications.filter((notification) => {
        const id = Number(notification.notification_id);
        const isRead = readStatusMap.includes(id);

        if (statusFilter === 'Unread' && isRead) {
            return false;
        }

        if (statusFilter === 'Read' && !isRead) {
            return false;
        }

        if (
            typeFilter !== 'All' &&
            notification.friendly_type !== typeFilter
        ) {
            return false;
        }

        return true;
    });

    updateSummaryCards();
    renderNotificationsList(filtered);
}


function updateSummaryCards() {
    const total = allNotifications.length;
    let unread = 0;
    let applicationUpdates = 0;

    allNotifications.forEach((notification) => {
        const id = Number(notification.notification_id);

        if (!readStatusMap.includes(id)) {
            unread++;
        }

        if (notification.friendly_type !== 'General') {
            applicationUpdates++;
        }
    });

    document.getElementById('count-total').textContent = total;
    document.getElementById('count-unread').textContent = unread;
    document.getElementById('count-updates').textContent = applicationUpdates;
}


function renderNotificationsList(notifications) {
    const container = document.getElementById('notificationList');
    container.innerHTML = '';

    if (notifications.length === 0) {
        renderEmptyState(
            "You don't have any notifications matching this filter."
        );
        return;
    }

    notifications.forEach((notification) => {
        const id = Number(notification.notification_id);
        const isRead = readStatusMap.includes(id);

        const card = document.createElement('div');
        card.className = isRead
            ? 'notif-card'
            : 'notif-card unread';

        const icon = document.createElement('div');
        icon.className = 'notif-icon';
        icon.innerHTML = `
            <svg
                viewBox="0 0 24 24"
                width="20"
                height="20"
                stroke="currentColor"
                stroke-width="2"
                fill="none"
                aria-hidden="true"
            >
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
            </svg>
        `;

        const content = document.createElement('div');
        content.className = 'notif-content';

        const header = document.createElement('div');
        header.className = 'notif-header';

        const title = document.createElement('div');
        title.className = 'notif-title';

        const indicator = document.createElement('span');
        indicator.className = 'notif-indicator';

        const titleText = document.createElement('span');
        titleText.textContent = notification.friendly_type || 'General';

        title.append(indicator, titleText);

        const time = document.createElement('div');
        time.className = 'notif-time';
        time.textContent = notification.formatted_date || '-';

        header.append(title, time);

        const message = document.createElement('div');
        message.className = 'notif-message';
        message.textContent = notification.message || '';

        content.append(header, message);

        if (notification.application_id) {
            const meta = document.createElement('div');
            meta.className = 'notif-meta';

            const childLine = document.createElement('span');
            childLine.textContent = notification.child_name || '-';

            const applicationLine = document.createElement('span');
            applicationLine.textContent =
                `App #${notification.application_id}`;

            meta.append(childLine, applicationLine);
            content.appendChild(meta);
        }

        const actions = document.createElement('div');
        actions.className = 'notif-actions';

        if (notification.application_id) {
            const viewLink = document.createElement('a');
            viewLink.href =
                `../Applications/view-application/view-application.html?application_id=${encodeURIComponent(notification.application_id)}`;
            viewLink.className = 'btn btn-outline btn-small';
            viewLink.textContent = 'View Application';
            actions.appendChild(viewLink);
        }

        if (!isRead) {
            const markButton = document.createElement('button');
            markButton.type = 'button';
            markButton.className = 'btn-text';
            markButton.textContent = 'Mark as read';
            markButton.addEventListener('click', () => {
                markAsRead(id);
            });

            actions.appendChild(markButton);
        }

        if (actions.childElementCount > 0) {
            content.appendChild(actions);
        }

        card.append(icon, content);
        container.appendChild(card);
    });
}


function markAsRead(notificationId) {
    const id = Number(notificationId);

    if (!readStatusMap.includes(id)) {
        readStatusMap.push(id);
        saveReadStatus();
        applyFilters();
    }
}


function markAllAsRead() {
    allNotifications.forEach((notification) => {
        const id = Number(notification.notification_id);

        if (!readStatusMap.includes(id)) {
            readStatusMap.push(id);
        }
    });

    saveReadStatus();
    applyFilters();
}


function renderEmptyState(message) {
    const container = document.getElementById('notificationList');
    container.innerHTML = '';

    const state = document.createElement('div');
    state.className = 'empty-state';

    const heading = document.createElement('h3');
    heading.textContent = 'No notifications found';

    const paragraph = document.createElement('p');
    paragraph.textContent = message;

    const link = document.createElement('a');
    link.href = '../Applications/application.html';
    link.className = 'btn btn-primary';
    link.textContent = 'Go to Applications';

    state.append(heading, paragraph, link);
    container.appendChild(state);
}
