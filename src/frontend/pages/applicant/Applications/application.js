/**
 * SAMS Applicant Applications JavaScript
 *
 * Mobile sidebar behavior is handled by assets/js/layout.js.
 */

const APPLICATIONS_ENDPOINT = '/sams/src/api/applicant/applications';

let applicationsData = [];


document.addEventListener('DOMContentLoaded', () => {
    initFilterTabs();
    fetchApplications();
});


function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}


function initFilterTabs() {
    const tabs = document.querySelectorAll('.filter-tab');

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            tabs.forEach((item) => {
                item.classList.remove('active');
            });

            tab.classList.add('active');

            filterApplications(
                tab.getAttribute('data-filter') || 'All'
            );
        });
    });
}


async function fetchApplications() {
    try {
        const response = await fetch(APPLICATIONS_ENDPOINT, {
            method: 'GET',
            credentials: 'include'
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(
                data.message ||
                'Error loading applications. Please try again.'
            );
        }

        applicationsData = Array.isArray(data.data)
            ? data.data
            : [];

        updateSummaryCards(applicationsData);
        renderApplications(applicationsData);

    } catch (error) {
        console.error('Applications fetch error:', error);

        showEmptyState(
            error.message ||
            'Unable to load applications.'
        );
    }
}


function updateSummaryCards(apps) {
    const counts = {
        total: apps.length,
        draft: 0,
        submitted: 0,
        review: 0,
        completed: 0
    };

    apps.forEach((app) => {
        if (app.status === 'Draft') {
            counts.draft++;

        } else if (app.status === 'Submitted') {
            counts.submitted++;

        } else if (
            app.status === 'Under Review' ||
            app.status === 'Document Verification'
        ) {
            counts.review++;

        } else if (
            app.status === 'Completed' ||
            app.status === 'Enrolled'
        ) {
            counts.completed++;
        }
    });

    document.getElementById('count-total').textContent = counts.total;
    document.getElementById('count-draft').textContent = counts.draft;
    document.getElementById('count-submitted').textContent = counts.submitted;
    document.getElementById('count-review').textContent = counts.review;
    document.getElementById('count-completed').textContent = counts.completed;
}


function filterApplications(category) {
    let filtered = [];

    if (category === 'All') {
        filtered = applicationsData;

    } else if (category === 'Draft') {
        filtered = applicationsData.filter(
            (app) => app.status === 'Draft'
        );

    } else if (category === 'Active') {
        filtered = applicationsData.filter((app) => {
            return [
                'Submitted',
                'Under Review',
                'Document Verification'
            ].includes(app.status);
        });

    } else if (category === 'Completed') {
        filtered = applicationsData.filter((app) => {
            return [
                'Completed',
                'Enrolled'
            ].includes(app.status);
        });
    }

    renderApplications(filtered);
}


function renderApplications(apps) {
    const container = document.getElementById('applicationList');
    container.innerHTML = '';

    if (apps.length === 0) {
        showEmptyState(
            "You haven't created any applications in this category yet."
        );
        return;
    }

    apps.forEach((app) => {
        const preferences = Array.isArray(app.preferences)
            ? app.preferences
            : [];

        const preferencesHtml = preferences.length > 0
            ? `
                <ol class="pref-list">
                    ${preferences
                        .map((preference) => {
                            return `<li>${escapeHtml(preference)}</li>`;
                        })
                        .join('')}
                </ol>
            `
            : '<span class="text-muted">No schools selected yet</span>';

        const progressHtml = app.status !== 'Draft'
            ? buildProgressTracker(app.status)
            : '';

        const card = document.createElement('div');
        card.className = 'app-card';

        card.innerHTML = `
            <div class="app-header">
                <div class="app-title">
                    <h2>${escapeHtml(app.child_name)}</h2>

                    <div class="app-meta">
                        Application #${Number(app.application_id)}
                        •
                        ${escapeHtml(app.round_name)}
                    </div>
                </div>

                <div class="app-status">
                    <span class="badge ${getBadgeClass(app.status)}">
                        ${escapeHtml(app.status)}
                    </span>
                </div>
            </div>

            <div class="app-body">
                <div class="info-column">
                    <div class="info-group">
                        <div class="info-label">Submitted Date</div>
                        <div class="info-value">
                            ${escapeHtml(app.submitted_date || 'Not submitted')}
                        </div>
                    </div>

                    <div class="info-group">
                        <div class="info-label">Last Updated</div>
                        <div class="info-value">
                            ${escapeHtml(app.last_updated || '-')}
                        </div>
                    </div>
                </div>

                <div class="info-column">
                    <div class="info-group">
                        <div class="info-label">School Preferences</div>
                        ${preferencesHtml}
                    </div>
                </div>

                ${progressHtml}
            </div>

            <div class="app-footer"></div>
        `;

        const footer = card.querySelector('.app-footer');
        footer.appendChild(
            buildApplicationAction(app)
        );

        container.appendChild(card);
    });
}


function getBadgeClass(status) {
    switch (status) {
        case 'Draft':
            return 'badge-draft';

        case 'Submitted':
            return 'badge-submitted';

        case 'Under Review':
        case 'Document Verification':
            return 'badge-review';

        case 'Completed':
        case 'Enrolled':
            return 'badge-success';

        default:
            return 'badge-draft';
    }
}


function buildApplicationAction(app) {
    const link = document.createElement('a');

    link.className = app.status === 'Draft'
        ? 'btn btn-primary'
        : 'btn btn-outline';

    link.href =
        `view-application/view-application.html?application_id=${encodeURIComponent(app.application_id)}`;

    link.textContent = app.status === 'Draft'
        ? 'View Draft'
        : 'View Application';

    return link;
}


function buildProgressTracker(currentStatus) {
    const stages = [
        'Application Submitted',
        'Document Verification',
        'Evaluation',
        'Result',
        'Enrollment'
    ];

    const currentIndexMap = {
        Submitted: 0,
        'Document Verification': 1,
        'Under Review': 2,
        Completed: 3,
        Enrolled: 4
    };

    const currentIndex = currentIndexMap[currentStatus] ?? 0;

    const stepsHtml = stages
        .map((stage, index) => {
            let stepClass = '';

            if (index < currentIndex) {
                stepClass = 'completed';
            } else if (index === currentIndex) {
                stepClass = 'current';
            }

            return `
                <div class="step ${stepClass}">
                    <div class="step-dot"></div>
                    <div class="step-label">
                        ${escapeHtml(stage)}
                    </div>
                </div>
            `;
        })
        .join('');

    return `
        <div class="progress-tracker">
            <div class="progress-title">
                Application Progress
            </div>

            <div class="progress-steps">
                ${stepsHtml}
            </div>
        </div>
    `;
}


function showEmptyState(message) {
    const container = document.getElementById('applicationList');
    container.innerHTML = '';

    const state = document.createElement('div');
    state.className = 'empty-state';

    const heading = document.createElement('h3');
    heading.textContent = 'No applications found';

    const paragraph = document.createElement('p');
    paragraph.textContent = message;

    const link = document.createElement('a');
    link.href = '../create-application/create-application.html';
    link.className = 'btn btn-primary';
    link.textContent = '+ Create New Application';

    state.append(heading, paragraph, link);
    container.appendChild(state);
}
