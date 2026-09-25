/**
 * SAMS Applicant Dashboard JavaScript
 *
 * Shared mobile sidebar behavior is handled by assets/js/layout.js.
 */

document.addEventListener('DOMContentLoaded', () => {
    initDashboardInteractions();
    loadDashboardData();
});

function initDashboardInteractions() {
    const profileButton =
        document.getElementById('profileBtn');

    const profileDropdown =
        document.getElementById('profileDropdown');

    if (!profileButton || !profileDropdown) {
        return;
    }

    profileButton.addEventListener('click', (event) => {
        event.stopPropagation();

        const expanded =
            profileButton.getAttribute('aria-expanded') === 'true';

        profileButton.setAttribute(
            'aria-expanded',
            expanded ? 'false' : 'true'
        );

        profileDropdown.classList.toggle(
            'active',
            !expanded
        );
    });

    document.addEventListener('click', (event) => {
        if (
            !profileButton.contains(event.target) &&
            !profileDropdown.contains(event.target)
        ) {
            profileButton.setAttribute(
                'aria-expanded',
                'false'
            );

            profileDropdown.classList.remove('active');
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            profileButton.setAttribute(
                'aria-expanded',
                'false'
            );

            profileDropdown.classList.remove('active');
        }
    });
}

async function loadDashboardData() {
    try {
        const data = await SAMS.fetchJson(
            SAMS.endpoints.dashboard()
        );

        if (data.status !== 'success') {
            throw new Error(
                data.message ||
                'Unable to load dashboard.'
            );
        }

        populateDashboard(data.payload);

    } catch (error) {
        console.error(
            'Dashboard data error:',
            error
        );

        renderEmptyState(
            'ui-actions-container',
            'Unable to load actions.',
            error.message || 'Please refresh the page.'
        );

        renderEmptyState(
            'ui-applications-container',
            'Unable to load applications.',
            ''
        );
    }
}

function populateDashboard(data) {
    const applicant = data.applicant || {};
    const fullName = applicant.full_name || 'Applicant';
    const firstName = fullName.split(' ')[0] || 'Applicant';

    const nameElement =
        document.getElementById('ui-applicant-name');

    const greetingElement =
        document.getElementById('ui-greeting');

    if (nameElement) {
        nameElement.textContent = firstName;
    }

    if (greetingElement) {
        greetingElement.textContent =
            `${getGreeting()}, ${firstName}`;
    }

    renderActionRequired(data.action_required || []);
    renderApplications(data.applications || []);
    renderProgress(data.applications || []);
    renderChildren(data.children || []);
    renderNotifications(data.notifications || []);
}

function getGreeting() {
    const hour = new Date().getHours();

    if (hour < 12) {
        return 'Good morning';
    }

    if (hour < 18) {
        return 'Good afternoon';
    }

    return 'Good evening';
}

function renderActionRequired(actions) {
    const container =
        document.getElementById('ui-actions-container');

    container.innerHTML = '';

    if (!actions || actions.length === 0) {
        container.innerHTML = `
            <div class="empty-state card">
                <svg
                    viewBox="0 0 24 24"
                    width="32"
                    height="32"
                    stroke="currentColor"
                    stroke-width="2"
                    fill="none"
                    aria-hidden="true"
                >
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>

                <h3>You're all caught up.</h3>
                <p>There are no pending actions requiring your attention.</p>
            </div>
        `;

        return;
    }

    actions.forEach((action) => {
        const card = document.createElement('div');
        card.className = 'card action-card';

        const heading = document.createElement('h3');
        heading.textContent = 'Application needs attention';

        const paragraph = document.createElement('p');
        paragraph.textContent =
            `${action.child_name}'s application is incomplete. ` +
            'Review the draft before continuing.';

        const link = document.createElement('a');
        link.href =
            SAMS.routes.applicationView(
                action.application_id
            );

        link.className = 'btn btn-outline';
        link.textContent = 'View Draft →';

        card.append(heading, paragraph, link);
        container.appendChild(card);
    });
}

function renderApplications(applications) {
    const container =
        document.getElementById(
            'ui-applications-container'
        );

    container.innerHTML = '';

    if (!applications || applications.length === 0) {
        const state = document.createElement('div');
        state.className = 'empty-state card';

        const heading = document.createElement('h3');
        heading.textContent =
            "You haven't started an application yet.";

        const paragraph = document.createElement('p');
        paragraph.textContent =
            'Start an application to begin the admission process.';

        const link = document.createElement('a');
        link.href =
            SAMS.routes.createApplication();

        link.className = 'btn btn-primary';
        link.textContent = 'Start Application';

        state.append(heading, paragraph, link);
        container.appendChild(state);

        return;
    }

    applications.forEach((application) => {
        let badgeClass = 'badge-draft';

        if (
            application.status === 'Submitted' ||
            application.status === 'Under Review'
        ) {
            badgeClass = 'badge-info';
        } else if (
            application.status === 'Verification' ||
            application.status === 'Document Verification'
        ) {
            badgeClass = 'badge-warning';
        } else if (
            application.status === 'Enrolled' ||
            application.status === 'Selected'
        ) {
            badgeClass = 'badge-success';
        }

        const card = document.createElement('div');
        card.className = 'card app-card';

        card.innerHTML = `
            <div class="app-details">
                <h3>
                    ${SAMS.escapeHtml(application.child_name)}
                </h3>

                <div class="app-meta">
                    <span>
                        Application #${Number(application.application_id)}
                    </span>

                    <span>
                        ${SAMS.escapeHtml(application.round_name)}
                    </span>
                </div>

                <div class="app-meta">
                    <span>
                        Submitted:
                        ${SAMS.escapeHtml(application.submitted_at || 'Not submitted')}
                    </span>
                </div>

                <span class="badge ${badgeClass}">
                    ${SAMS.escapeHtml(application.status)}
                </span>
            </div>

            <div class="app-actions"></div>
        `;

        const link = document.createElement('a');

        link.href =
            SAMS.routes.applicationView(
                application.application_id
            );

        link.className = 'btn btn-outline';
        link.textContent = 'View Application';

        card
            .querySelector('.app-actions')
            .appendChild(link);

        container.appendChild(card);
    });
}

function renderProgress(applications) {
    const section =
        document.getElementById('section-progress');

    const container =
        document.getElementById(
            'ui-progress-container'
        );

    const draftApplication =
        applications.find(
            (application) =>
                application.status === 'Draft'
        );

    if (!draftApplication) {
        section.style.display = 'none';
        return;
    }

    section.style.display = 'block';

    // The current database does not store wizard-step progress,
    // so do not claim individual draft steps were completed.
    container.innerHTML = `
        <div class="progress-step current">
            <div class="step-icon"></div>

            <div class="step-content">
                <div class="step-label">Draft Application</div>
                <div class="step-status">
                    Review this application before submission.
                </div>
            </div>
        </div>

        <div class="progress-step">
            <div class="step-icon"></div>

            <div class="step-content">
                <div class="step-label">Submit Application</div>
                <div class="step-status">Remaining</div>
            </div>
        </div>
    `;
}

function renderChildren(children) {
    const container =
        document.getElementById(
            'ui-children-container'
        );

    container.innerHTML = '';

    if (!children || children.length === 0) {
        const state = document.createElement('div');
        state.className = 'empty-state p-md';

        const paragraph =
            document.createElement('p');

        paragraph.textContent =
            'No children have been added yet.';

        const link = document.createElement('a');

        link.href = SAMS.routes.children();
        link.className = 'btn btn-outline';
        link.textContent = 'Add Child';

        state.append(paragraph, link);
        container.appendChild(state);

        return;
    }

    children.forEach((child) => {
        const row = document.createElement('div');
        row.className = 'list-group-item';

        const text = document.createElement('div');
        text.className = 'list-group-item-text';

        const heading = document.createElement('h4');
        heading.textContent =
            `${child.first_name} ${child.last_name}`.trim();

        const paragraph = document.createElement('p');
        paragraph.textContent =
            `DOB: ${child.dob || '-'} | Religion: ${child.religion || '-'}`;

        text.append(heading, paragraph);

        const link = document.createElement('a');
        link.href = SAMS.routes.children();
        link.className =
            'btn btn-outline btn-small';
        link.textContent = 'View';

        row.append(text, link);
        container.appendChild(row);
    });

    const footer = document.createElement('div');
    footer.className = 'list-footer';

    const link = document.createElement('a');
    link.href = SAMS.routes.children();
    link.textContent = '+ Add another child';

    footer.appendChild(link);
    container.appendChild(footer);
}

function renderNotifications(notifications) {
    const container =
        document.getElementById(
            'ui-notifications-container'
        );

    container.innerHTML = '';

    if (!notifications || notifications.length === 0) {
        const state = document.createElement('div');
        state.className = 'empty-state p-md';

        const paragraph =
            document.createElement('p');

        paragraph.textContent =
            'No new notifications.';

        state.appendChild(paragraph);
        container.appendChild(state);

        return;
    }

    notifications.forEach((notification) => {
        const row = document.createElement('div');

        row.className =
            'list-group-item notification-item';

        const text =
            document.createElement('div');

        text.className =
            'list-group-item-text';

        const heading =
            document.createElement('h4');

        heading.textContent =
            notification.message;

        const time =
            document.createElement('div');

        time.className = 'time';

        time.textContent =
            notification.application_id
                ? `${notification.timestamp} · App #${notification.application_id}`
                : notification.timestamp;

        text.append(heading, time);
        row.appendChild(text);
        container.appendChild(row);
    });

    const footer =
        document.createElement('div');

    footer.className = 'list-footer';

    const link =
        document.createElement('a');

    link.href =
        SAMS.routes.notifications();

    link.textContent =
        'View all notifications';

    footer.appendChild(link);
    container.appendChild(footer);
}

function renderEmptyState(containerId, title, text) {
    const container =
        document.getElementById(containerId);

    if (!container) {
        return;
    }

    container.innerHTML = '';

    const state =
        document.createElement('div');

    state.className = 'empty-state card';

    const heading =
        document.createElement('h3');

    heading.textContent = title;

    const paragraph =
        document.createElement('p');

    paragraph.textContent = text;

    state.append(heading, paragraph);
    container.appendChild(state);
}
