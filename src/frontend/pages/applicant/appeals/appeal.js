/**
 * SAMS Applicant Appeals JavaScript
 *
 * Migrated architecture:
 * appeal.html -> appeal.js -> shared API router -> ApplicantController
 */

const APPEALS_API_URL = '/sams/src/api/applicant/appeals';
const APPEAL_LISTS_API_URL = '/sams/src/api/applicant/appeal-lists';

let appealsData = [];
let eligibleLists = [];


document.addEventListener('DOMContentLoaded', () => {
    bindAppealEvents();
    loadAppeals();
    loadEligibleLists();
});


function bindAppealEvents() {
    document
        .getElementById('btnShowForm')
        ?.addEventListener('click', showFormView);

    document
        .getElementById('btnCancelAppeal')
        ?.addEventListener('click', showListView);

    document
        .getElementById('newAppealForm')
        ?.addEventListener('submit', openConfirmationModal);

    document
        .getElementById('btnCloseConfirm')
        ?.addEventListener('click', closeConfirmationModal);

    document
        .getElementById('btnReviewAgain')
        ?.addEventListener('click', closeConfirmationModal);

    document
        .getElementById('btnConfirmSubmit')
        ?.addEventListener('click', executeAppealSubmission);

    document
        .getElementById('btnCloseDetailsTop')
        ?.addEventListener('click', closeDetailsModal);

    document
        .getElementById('btnCloseDetailsBottom')
        ?.addEventListener('click', closeDetailsModal);
}


async function requestJson(url, options = {}) {
    const response = await fetch(url, {
        credentials: 'include',
        ...options
    });

    let result;

    try {
        result = await response.json();
    } catch (error) {
        throw new Error('The server returned an invalid response.');
    }

    if (!response.ok || !result.success) {
        throw new Error(
            result.message ||
            'The request could not be completed.'
        );
    }

    return result;
}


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
        const result = await requestJson(APPEALS_API_URL);

        appealsData = Array.isArray(result.data)
            ? result.data
            : [];

        renderSummaryCards();
        renderAppealsList();

    } catch (error) {
        console.error('Appeals fetch error:', error);

        appealsData = [];
        renderSummaryCards();
        showEmptyState(
            error.message ||
            'Unable to load appeals.'
        );
    }
}


async function loadEligibleLists() {
    try {
        const result = await requestJson(APPEAL_LISTS_API_URL);

        eligibleLists = Array.isArray(result.data)
            ? result.data
            : [];

        populateDropdown();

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

        const card = document.createElement('div');
        card.className = 'card';

        const header = document.createElement('div');
        header.className = 'appeal-card-header';

        const titleWrap = document.createElement('div');
        titleWrap.className = 'appeal-title';

        const title = document.createElement('h2');
        title.textContent = `Appeal #${Number(appeal.appeal_id)}`;

        const meta = document.createElement('div');
        meta.className = 'appeal-meta';
        meta.textContent = `List: ${appeal.list_name || '-'}`;

        titleWrap.append(title, meta);

        const badgeWrap = document.createElement('div');
        const badge = document.createElement('span');
        badge.className = `badge ${badgeClass}`;
        badge.textContent = appeal.status || '-';
        badgeWrap.appendChild(badge);

        header.append(titleWrap, badgeWrap);

        const body = document.createElement('div');
        body.className = 'appeal-card-body';

        body.append(
            createInfoGroup('Appeal Type', appeal.type || '-'),
            createInfoGroup(
                'Submitted Date',
                appeal.submitted_date || 'Recent'
            )
        );

        const reason = document.createElement('div');
        reason.className = 'info-reason';

        const reasonLabel = document.createElement('strong');
        reasonLabel.textContent = 'Reason: ';

        reason.append(
            reasonLabel,
            document.createTextNode(appeal.short_body || '')
        );

        body.appendChild(reason);

        const footer = document.createElement('div');
        footer.className = 'appeal-card-footer';

        const detailsButton = document.createElement('button');
        detailsButton.type = 'button';
        detailsButton.className = 'btn btn-outline';
        detailsButton.textContent = 'View Details';
        detailsButton.addEventListener('click', () => {
            openDetailsModal(Number(appeal.appeal_id));
        });

        footer.appendChild(detailsButton);
        card.append(header, body, footer);
        container.appendChild(card);
    });
}


function createInfoGroup(labelText, valueText) {
    const group = document.createElement('div');
    group.className = 'info-group';

    const label = document.createElement('span');
    label.className = 'info-label';
    label.textContent = labelText;

    const value = document.createElement('span');
    value.className = 'info-value';
    value.textContent = valueText;

    group.append(label, value);

    return group;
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
    select.innerHTML = '';

    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = eligibleLists.length > 0
        ? 'Select an admission list...'
        : 'No eligible lists found';

    select.appendChild(placeholder);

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

    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }

    document
        .getElementById('confirmModal')
        .setAttribute('aria-hidden', 'false');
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

    try {
        const result = await requestJson(
            APPEALS_API_URL,
            {
                method: 'POST',
                body: formData
            }
        );

        closeConfirmationModal();

        showAlert(
            result.message ||
            'Your appeal has been submitted successfully.',
            true
        );

        showListView();
        await Promise.all([
            loadAppeals(),
            loadEligibleLists()
        ]);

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
        appeal.status || '-';

    document.getElementById('detailList').textContent =
        appeal.list_name || '-';

    document.getElementById('detailType').textContent =
        appeal.type || '-';

    document.getElementById('detailBody').textContent =
        appeal.body || '-';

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

    timeline.innerHTML = '';

    timeline.append(
        createTimelineStep('Submitted', true),
        createTimelineStep('Under Review', reviewActive),
        createTimelineStep('Decision', decisionActive)
    );
}


function createTimelineStep(labelText, active) {
    const step = document.createElement('div');
    step.className = active
        ? 'timeline-step active'
        : 'timeline-step';

    const dot = document.createElement('div');
    dot.className = 'timeline-dot';

    const label = document.createElement('div');
    label.className = 'timeline-label';
    label.textContent = labelText;

    step.append(dot, label);

    return step;
}
