/**
 * SAMS Appeal Page JavaScript
 *
 * Mobile sidebar behavior is handled by assets/js/layout.js.
 */

let appealsData = [];
let eligibleLists = [];

document.addEventListener('DOMContentLoaded', () => {
    loadAppeals();
    loadEligibleLists();
});

function showFormView() {
    document.getElementById('viewAppealsList').style.display = 'none';
    document.getElementById('viewNewAppeal').style.display = 'block';
    document.getElementById('btnShowForm').style.display = 'none';
    document.getElementById('uiAlert').style.display = 'none';
}

function showListView() {
    document.getElementById('viewNewAppeal').style.display = 'none';
    document.getElementById('viewAppealsList').style.display = 'block';
    document.getElementById('btnShowForm').style.display = 'inline-flex';
    document.getElementById('newAppealForm').reset();
}

function showAlert(message, isSuccess) {
    const alertBox = document.getElementById('uiAlert');

    alertBox.textContent = message;
    alertBox.className =
        'alert ' + (isSuccess ? 'alert-success' : 'alert-error');
    alertBox.style.display = 'block';

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}

async function loadAppeals() {
    try {
        const data = await SAMS.fetchJson(
            SAMS.endpoints.appealList()
        );

        if (data.status !== 'success') {
            showEmptyState(
                data.message ||
                'Failed to load appeals. Please try again later.'
            );
            return;
        }

        appealsData = Array.isArray(data.payload)
            ? data.payload
            : [];

        renderSummaryCards();
        renderAppealsList();

    } catch (error) {
        console.error('Appeals fetch error:', error);

        showEmptyState(
            error.message ||
            'Unable to load appeals.'
        );
    }
}

async function loadEligibleLists() {
    try {
        const data = await SAMS.fetchJson(
            SAMS.endpoints.appealEligibleLists()
        );

        if (data.status === 'success') {
            eligibleLists = Array.isArray(data.payload)
                ? data.payload
                : [];

            populateDropdown();
        }

    } catch (error) {
        console.error(
            'Eligible appeal lists fetch error:',
            error
        );

        eligibleLists = [];
        populateDropdown();
    }
}

function renderSummaryCards() {
    const total = appealsData.length;
    let pending = 0;
    let review = 0;
    let resolved = 0;

    appealsData.forEach((appeal) => {
        const status = String(appeal.status || '').toLowerCase();

        if (status === 'pending') {
            pending++;
        } else if (status === 'under review') {
            review++;
        } else if (
            status === 'approved' ||
            status === 'rejected' ||
            status === 'resolved'
        ) {
            resolved++;
        }
    });

    document.getElementById('countTotal').textContent = total;
    document.getElementById('countPending').textContent = pending;
    document.getElementById('countReview').textContent = review;
    document.getElementById('countResolved').textContent = resolved;
}

function renderAppealsList() {
    const container = document.getElementById('appealsContainer');
    container.innerHTML = '';

    if (appealsData.length === 0) {
        showEmptyState(
            "You don't currently have any appeals. " +
            'If you believe your admission result requires ' +
            'reconsideration, you can submit an appeal.'
        );
        return;
    }

    appealsData.forEach((appeal) => {
        let badgeClass = 'badge-pending';
        const status = String(appeal.status || '').toLowerCase();

        if (status === 'under review') {
            badgeClass = 'badge-review';
        } else if (status === 'approved') {
            badgeClass = 'badge-approved';
        } else if (status === 'rejected') {
            badgeClass = 'badge-rejected';
        } else if (status === 'resolved') {
            badgeClass = 'badge-resolved';
        }

        // list_name, type and short_body are already escaped by appeal.php.
        const card = document.createElement('div');
        card.className = 'card';

        card.innerHTML = `
            <div class="appeal-card-header">
                <div class="appeal-title">
                    <h2>Appeal #${Number(appeal.appeal_id)}</h2>
                    <div class="appeal-meta">List: ${appeal.list_name}</div>
                </div>

                <div>
                    <span class="badge ${badgeClass}">
                        ${SAMS.escapeHtml(appeal.status)}
                    </span>
                </div>
            </div>

            <div class="appeal-card-body">
                <div class="info-group">
                    <span class="info-label">Appeal Type</span>
                    <span class="info-value">${appeal.type}</span>
                </div>

                <div class="info-group">
                    <span class="info-label">Submitted Date</span>
                    <span class="info-value">
                        ${SAMS.escapeHtml(appeal.submitted_date)}
                    </span>
                </div>

                <div class="info-reason">
                    <strong>Reason:</strong> ${appeal.short_body}
                </div>
            </div>

            <div class="appeal-card-footer">
                <button
                    type="button"
                    class="btn btn-outline"
                    data-appeal-id="${Number(appeal.appeal_id)}"
                >
                    View Details
                </button>
            </div>
        `;

        card
            .querySelector('[data-appeal-id]')
            .addEventListener('click', () => {
                openDetailsModal(
                    Number(appeal.appeal_id)
                );
            });

        container.appendChild(card);
    });
}

function showEmptyState(message) {
    const container = document.getElementById('appealsContainer');
    container.innerHTML = '';

    const state = document.createElement('div');
    state.className = 'empty-state';

    const heading = document.createElement('h3');
    heading.textContent = 'No Appeals Yet';

    const paragraph = document.createElement('p');
    paragraph.textContent = message;

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-primary';
    button.textContent = 'Submit an Appeal';
    button.addEventListener('click', showFormView);

    state.append(heading, paragraph, button);
    container.appendChild(state);
}

function populateDropdown() {
    const select = document.getElementById('inputListId');

    select.innerHTML =
        '<option value="">Select an admission list...</option>';

    if (eligibleLists.length === 0) {
        select.innerHTML =
            '<option value="">No eligible lists found</option>';
        return;
    }

    eligibleLists.forEach((list) => {
        const option = document.createElement('option');
        option.value = list.list_id;
        option.textContent = list.list_name;
        select.appendChild(option);
    });
}

function openConfirmationModal(event) {
    event.preventDefault();

    const form = document.getElementById('newAppealForm');

    if (form.checkValidity()) {
        document
            .getElementById('confirmModal')
            .setAttribute('aria-hidden', 'false');
    } else {
        form.reportValidity();
    }
}

function closeConfirmationModal() {
    document
        .getElementById('confirmModal')
        .setAttribute('aria-hidden', 'true');
}

async function executeAppealSubmission() {
    const button = document.getElementById('btnConfirmSubmit');
    const form = document.getElementById('newAppealForm');

    button.disabled = true;
    button.textContent = 'Submitting...';

    const formData = new FormData(form);
    formData.append('action', 'submit_appeal');

    try {
        const data = await SAMS.fetchJson(
            SAMS.endpoints.appeals(),
            {
                method: 'POST',
                body: formData
            }
        );

        closeConfirmationModal();

        if (data.status === 'success') {
            showAlert(
                data.message ||
                'Your appeal has been submitted successfully.',
                true
            );

            showListView();
            await loadAppeals();

        } else {
            showAlert(
                data.message ||
                'Failed to submit appeal.',
                false
            );
        }

    } catch (error) {
        closeConfirmationModal();

        showAlert(
            error.message ||
            'Server connection error.',
            false
        );

        console.error('Appeal submit error:', error);

    } finally {
        button.disabled = false;
        button.textContent = 'Confirm Submission';
    }
}

function openDetailsModal(id) {
    const appeal = appealsData.find(
        (item) => Number(item.appeal_id) === Number(id)
    );

    if (!appeal) {
        return;
    }

    document.getElementById('detailId').textContent =
        `#${appeal.appeal_id}`;

    document.getElementById('detailStatus').textContent =
        appeal.status;

    document.getElementById('detailList').textContent =
        decodeApiText(appeal.list_name);

    document.getElementById('detailType').textContent =
        decodeApiText(appeal.type);

    document.getElementById('detailBody').textContent =
        appeal.body;

    updateTimeline(appeal.status);

    document
        .getElementById('detailsModal')
        .setAttribute('aria-hidden', 'false');
}

function closeDetailsModal() {
    document
        .getElementById('detailsModal')
        .setAttribute('aria-hidden', 'true');
}

function updateTimeline(status) {
    const timeline = document.getElementById('detailTimeline');
    const normalizedStatus = String(status || '').toLowerCase();

    const reviewActive = [
        'under review',
        'approved',
        'rejected',
        'resolved'
    ].includes(normalizedStatus);

    const decisionActive = [
        'approved',
        'rejected',
        'resolved'
    ].includes(normalizedStatus);

    timeline.innerHTML = `
        <div class="timeline-step active">
            <div class="timeline-dot"></div>
            <div class="timeline-label">Submitted</div>
        </div>

        <div class="timeline-step ${reviewActive ? 'active' : ''}">
            <div class="timeline-dot"></div>
            <div class="timeline-label">Under Review</div>
        </div>

        <div class="timeline-step ${decisionActive ? 'active' : ''}">
            <div class="timeline-dot"></div>
            <div class="timeline-label">Decision</div>
        </div>
    `;
}

function decodeApiText(value) {
    const textarea = document.createElement('textarea');
    textarea.innerHTML = String(value ?? '');
    return textarea.value;
}
