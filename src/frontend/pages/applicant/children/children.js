/**
 * SAMS Applicant Children JavaScript
 *
 * Uses the same direct-fetch pattern as the migrated Dashboard/Profile pages.
 * Authentication is handled by the existing HttpOnly JWT cookie.
 */

const CHILDREN_ENDPOINT = '/sams/src/api/applicant/children';

let childrenData = [];

document.addEventListener('DOMContentLoaded', () => {
    document
        .getElementById('btnAddChild')
        ?.addEventListener('click', () => openChildModal('add'));

    document
        .getElementById('btnCloseChildModal')
        ?.addEventListener('click', closeChildModal);

    document
        .getElementById('btnCancelChild')
        ?.addEventListener('click', closeChildModal);

    document
        .getElementById('childForm')
        ?.addEventListener('submit', handleChildSubmit);

    document
        .getElementById('btnCloseDeleteModal')
        ?.addEventListener('click', closeDeleteModal);

    document
        .getElementById('btnCancelDelete')
        ?.addEventListener('click', closeDeleteModal);

    document
        .getElementById('btnConfirmDelete')
        ?.addEventListener('click', executeDelete);

    fetchChildren();
});

async function fetchChildren() {
    try {
        const response = await fetch(CHILDREN_ENDPOINT, {
            method: 'GET',
            credentials: 'include'
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(
                data.message || 'Failed to load children. Please try again.'
            );
        }

        childrenData = Array.isArray(data.data)
            ? data.data
            : [];

        updateSummary(childrenData);
        renderChildren(childrenData);

    } catch (error) {
        console.error('Children fetch error:', error);

        updateSummary([]);
        renderEmptyState(
            error.message || 'Unable to load children.',
            'Unable to load children'
        );
    }
}

function updateSummary(children) {
    let withApplication = 0;
    let withoutApplication = 0;

    children.forEach((child) => {
        if (
            child.application_status &&
            child.application_status !== 'No Application'
        ) {
            withApplication++;
        } else {
            withoutApplication++;
        }
    });

    document.getElementById('count-total').textContent = children.length;
    document.getElementById('count-with-app').textContent = withApplication;
    document.getElementById('count-without-app').textContent = withoutApplication;
}

function renderChildren(children) {
    const container = document.getElementById('childrenList');
    container.innerHTML = '';

    if (children.length === 0) {
        renderEmptyState(
            'Add your child to begin the admission application process.'
        );
        return;
    }

    children.forEach((child) => {
        const hasApplication =
            child.application_status &&
            child.application_status !== 'No Application';

        const badgeClass = hasApplication
            ? 'badge-active'
            : 'badge-none';

        const statusText = hasApplication
            ? child.application_status
            : 'No Application';

        const religionMap = {
            B: 'Buddhist',
            C: 'Christian',
            M: 'Muslim',
            H: 'Hindu',
            O: 'Other'
        };

        const religionDisplay =
            religionMap[child.religion] || child.religion || '-';

        const card = document.createElement('div');
        card.className = 'child-card';

        const header = document.createElement('div');
        header.className = 'child-header';

        const title = document.createElement('div');
        title.className = 'child-title';

        const name = document.createElement('h2');
        name.textContent =
            `${child.first_name || ''} ${child.last_name || ''}`.trim();

        const dob = document.createElement('div');
        dob.className = 'child-meta';
        dob.textContent = `DOB: ${child.dob || '-'}`;

        title.append(name, dob);
        header.appendChild(title);

        const body = document.createElement('div');
        body.className = 'child-body';

        const infoGrid = document.createElement('div');
        infoGrid.className = 'info-grid';

        infoGrid.append(
            createInfoItem('Gender', child.gender || '-'),
            createInfoItem('Religion', religionDisplay),
            createInfoItem(
                'Birth Certificate',
                child.birth_certificate_no || '-'
            ),
            createInfoItem(
                'Relationship',
                `${child.relationship || '-'}${
                    Number(child.is_primary_guardian) === 1
                        ? ' (Primary)'
                        : ''
                }`
            )
        );

        const statusBox = document.createElement('div');
        statusBox.className = 'app-status-box';

        const statusTitle = document.createElement('div');
        statusTitle.className = 'app-status-title';
        statusTitle.textContent = 'Application Status';

        const statusBadge = document.createElement('span');
        statusBadge.className = `app-status-badge ${badgeClass}`;
        statusBadge.textContent = statusText;

        statusBox.append(statusTitle, statusBadge);
        body.append(infoGrid, statusBox);

        const footer = document.createElement('div');
        footer.className = 'child-footer';

        const leftActions = document.createElement('div');
        leftActions.className = 'footer-actions-left';

        const editButton = document.createElement('button');
        editButton.type = 'button';
        editButton.className = 'btn btn-outline';
        editButton.textContent = 'Edit';
        editButton.addEventListener('click', () => {
            openChildModal('edit', Number(child.id));
        });

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'btn btn-text';
        removeButton.setAttribute(
            'aria-label',
            `Remove ${child.first_name || 'child'}`
        );
        removeButton.innerHTML = `
            <svg
                viewBox="0 0 24 24"
                width="18"
                height="18"
                stroke="currentColor"
                stroke-width="2"
                fill="none"
                aria-hidden="true"
            >
                <polyline points="3 6 5 6 21 6"></polyline>
                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
            </svg>
        `;

        removeButton.addEventListener('click', () => {
            confirmRemove(
                Number(child.id),
                child.first_name || 'this child'
            );
        });

        leftActions.append(editButton, removeButton);

        const rightActions = document.createElement('div');
        const applicationLink = document.createElement('a');

        if (hasApplication && child.application_id) {
            applicationLink.href =
                `../Applications/view-application/?application_id=${encodeURIComponent(child.application_id)}`;

            applicationLink.className = 'btn btn-outline';
            applicationLink.textContent = 'View Application';
        } else {
            applicationLink.href =
                `../create-application/?child_id=${encodeURIComponent(child.id)}`;

            applicationLink.className = 'btn btn-primary';
            applicationLink.textContent = 'Start Application';
        }

        rightActions.appendChild(applicationLink);
        footer.append(leftActions, rightActions);

        card.append(header, body, footer);
        container.appendChild(card);
    });
}

function createInfoItem(labelText, valueText) {
    const item = document.createElement('div');
    item.className = 'info-item';

    const label = document.createElement('span');
    label.className = 'info-label';
    label.textContent = labelText;

    const value = document.createElement('span');
    value.className = 'info-value';
    value.textContent = valueText;

    item.append(label, value);

    return item;
}

function renderEmptyState(
    message,
    heading = 'No children added yet'
) {
    const container = document.getElementById('childrenList');
    container.innerHTML = '';

    const state = document.createElement('div');
    state.className = 'empty-state';

    const headingElement = document.createElement('h3');
    headingElement.textContent = heading;

    const paragraph = document.createElement('p');
    paragraph.textContent = message;

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-primary';
    button.textContent = '+ Add Child';
    button.addEventListener('click', () => {
        openChildModal('add');
    });

    state.append(headingElement, paragraph, button);
    container.appendChild(state);
}

function openChildModal(mode, childId = null) {
    const modal = document.getElementById('childModal');
    const form = document.getElementById('childForm');
    const errorMessage = document.getElementById('formError');

    form.reset();
    errorMessage.style.display = 'none';
    errorMessage.textContent = '';

    if (mode === 'add') {
        document.getElementById('modalTitle').textContent = 'Add Child';
        document.getElementById('formAction').value = 'add';
        document.getElementById('childId').value = '';

    } else if (mode === 'edit') {
        document.getElementById('modalTitle').textContent = 'Edit Child';
        document.getElementById('formAction').value = 'edit';

        const child = childrenData.find(
            (item) => Number(item.id) === Number(childId)
        );

        if (!child) {
            errorMessage.textContent =
                'Child information could not be found.';
            errorMessage.style.display = 'block';
            return;
        }

        document.getElementById('childId').value = child.id;
        document.getElementById('firstName').value = child.first_name || '';
        document.getElementById('lastName').value = child.last_name || '';
        document.getElementById('dob').value = child.dob || '';
        document.getElementById('gender').value = child.gender || '';
        document.getElementById('religion').value = child.religion || '';
        document.getElementById('birthCertificate').value =
            child.birth_certificate_no || '';
        document.getElementById('relationship').value =
            child.relationship || '';
        document.getElementById('isPrimary').checked =
            Number(child.is_primary_guardian) === 1;
    }

    modal.setAttribute('aria-hidden', 'false');
}

function closeChildModal() {
    document
        .getElementById('childModal')
        .setAttribute('aria-hidden', 'true');
}

async function handleChildSubmit(event) {
    event.preventDefault();

    const form = document.getElementById('childForm');
    const errorMessage = document.getElementById('formError');
    const saveButton = document.getElementById('saveBtn');

    if (!form.checkValidity()) {
        form.reportValidity();

        errorMessage.textContent =
            'Please fill in all required fields.';
        errorMessage.style.display = 'block';
        return;
    }

    const formData = new FormData(form);

    if (!document.getElementById('isPrimary').checked) {
        formData.set('is_primary_guardian', '0');
    }

    saveButton.disabled = true;
    saveButton.textContent = 'Saving...';
    errorMessage.style.display = 'none';

    try {
        const response = await fetch(CHILDREN_ENDPOINT, {
            method: 'POST',
            credentials: 'include',
            body: formData
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(
                data.message || 'An error occurred while saving.'
            );
        }

        closeChildModal();
        await fetchChildren();

    } catch (error) {
        console.error('Child save error:', error);

        errorMessage.textContent =
            error.message || 'Server communication failed.';
        errorMessage.style.display = 'block';

    } finally {
        saveButton.disabled = false;
        saveButton.textContent = 'Save Child';
    }
}

function confirmRemove(childId, childName) {
    document.getElementById('deleteChildName').textContent = childName;
    document.getElementById('deleteChildId').value = childId;

    document
        .getElementById('deleteModal')
        .setAttribute('aria-hidden', 'false');
}

function closeDeleteModal() {
    document
        .getElementById('deleteModal')
        .setAttribute('aria-hidden', 'true');
}

async function executeDelete() {
    const childId = document.getElementById('deleteChildId').value;

    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('child_id', childId);

    try {
        const response = await fetch(CHILDREN_ENDPOINT, {
            method: 'POST',
            credentials: 'include',
            body: formData
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(
                data.message || 'Failed to remove child.'
            );
        }

        closeDeleteModal();
        await fetchChildren();

    } catch (error) {
        console.error('Child delete error:', error);
        alert(error.message || 'Server communication failed.');
    }
}
