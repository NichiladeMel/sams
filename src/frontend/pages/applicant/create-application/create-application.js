/**
 * SAMS Create Application JavaScript
 *
 * Controls the 7-step wizard and communicates with the
 * schema-aligned PHP backend.
 *
 * Mobile sidebar behavior is handled by assets/js/layout.js.
 */

const appState = {
    currentStep: 1,
    maxSchools: 1,
    roundId: null,
    childId: null,
    preferences: [],
    categories: [],
    details: {},
    documents: {}
};

let availableChildren = [];
let availableSchools = [];
let availableCategories = [];
let formFields = [];
let documentFields = [];

const CREATE_APPLICATION_API_URL = '/sams/src/api/applicant/create-application';
const LOGOUT_API_URL = '/sams/src/api/auth/logout';
const LOGIN_PAGE_URL = '/sams/src/frontend/login.html';

document.addEventListener('DOMContentLoaded', () => {
    bindCreateApplicationEvents();
    loadApplicationData();
});

function bindCreateApplicationEvents() {
    document.querySelectorAll('[data-next-step]').forEach((button) => {
        button.addEventListener('click', () => {
            nextStep(Number(button.dataset.nextStep));
        });
    });

    document.querySelectorAll('[data-prev-step]').forEach((button) => {
        button.addEventListener('click', () => {
            prevStep(Number(button.dataset.prevStep));
        });
    });

    document
        .getElementById('btnOpenConfirm')
        ?.addEventListener('click', openConfirmationModal);

    document
        .getElementById('btnCloseConfirm')
        ?.addEventListener('click', closeConfirmationModal);

    document
        .getElementById('btnReviewAgain')
        ?.addEventListener('click', closeConfirmationModal);

    document
        .getElementById('btnConfirmSubmit')
        ?.addEventListener('click', submitApplication);

    document
        .getElementById('logoutBtn')
        ?.addEventListener('click', handleLogout);
}

async function requestJson(url, options = {}) {
    const response = await fetch(url, {
        credentials: 'include',
        ...options
    });

    let data = null;

    try {
        data = await response.json();
    } catch (error) {
        throw new Error('Server returned an invalid response.');
    }

    if (response.status === 401) {
        window.location.href = LOGIN_PAGE_URL;
        throw new Error('Authentication required.');
    }

    if (!response.ok || !data.success) {
        throw new Error(
            data?.message ||
            'Request failed.'
        );
    }

    return data;
}

async function handleLogout(event) {
    event.preventDefault();

    try {
        await requestJson(LOGOUT_API_URL, {
            method: 'POST'
        });
    } catch (error) {
        console.error('Logout error:', error);
    } finally {
        window.location.href = LOGIN_PAGE_URL;
    }
}

async function loadApplicationData() {
    try {
        const data = await requestJson(
            CREATE_APPLICATION_API_URL
        );

        const payload = data.data;

        if (!payload) {
            showGlobalError(
                'Failed to load application data.'
            );
            return;
        }

        if (!payload.round_config) {
            showGlobalError(
                'No admission round is currently available.'
            );
            return;
        }

        appState.maxSchools =
            Number(
                payload.round_config.max_school_preferences
            ) || 1;

        appState.roundId =
            Number(
                payload.round_config.admission_round_id
            );

        document.getElementById('ui-round-name').textContent =
            payload.round_config.name || 'Admission Round';

        document.getElementById('ui-max-prefs').textContent =
            appState.maxSchools;

        availableChildren = Array.isArray(payload.children)
            ? payload.children
            : [];

        availableSchools = Array.isArray(payload.schools)
            ? payload.schools
            : [];

        availableCategories = Array.isArray(payload.categories)
            ? payload.categories
            : [];

        formFields = Array.isArray(payload.form_fields)
            ? payload.form_fields
            : [];

        documentFields = Array.isArray(payload.document_fields)
            ? payload.document_fields
            : [];

        preselectChildFromUrl();

        renderChildren();
        renderSchools();
        renderCategories();
        renderDetailsForm();
        renderDocumentUploads();

    } catch (error) {
        console.error('Create application load error:', error);

        showGlobalError(
            error.message ||
            'Cannot connect to the server.'
        );
    }
}

function preselectChildFromUrl() {
    const params = new URLSearchParams(window.location.search);

    const requestedChildId = Number(
        params.get('child_id')
    );

    if (!requestedChildId) {
        return;
    }

    const exists = availableChildren.some(
        (child) =>
            Number(child.id) === requestedChildId
    );

    if (exists) {
        appState.childId = requestedChildId;
    }
}

function nextStep(current) {
    if (!validateStep(current)) {
        return;
    }

    document
        .getElementById(`step-${current}`)
        .classList.remove('active');

    document
        .getElementById(`step-${current + 1}`)
        .classList.add('active');

    document
        .getElementById(`indicator-${current}`)
        .classList.add('completed');

    document
        .getElementById(`indicator-${current}`)
        .classList.remove('active');

    document
        .getElementById(`indicator-${current + 1}`)
        .classList.add('active');

    const lines =
        document.querySelectorAll('.step-line');

    if (lines[current - 1]) {
        lines[current - 1].classList.add('completed');
    }

    appState.currentStep = current + 1;
    window.scrollTo(0, 0);

    if (appState.currentStep === 7) {
        generateReviewSummary();
    }
}

function prevStep(current) {
    document
        .getElementById(`step-${current}`)
        .classList.remove('active');

    document
        .getElementById(`step-${current - 1}`)
        .classList.add('active');

    document
        .getElementById(`indicator-${current}`)
        .classList.remove('active');

    document
        .getElementById(`indicator-${current - 1}`)
        .classList.remove('completed');

    document
        .getElementById(`indicator-${current - 1}`)
        .classList.add('active');

    const lines =
        document.querySelectorAll('.step-line');

    if (lines[current - 2]) {
        lines[current - 2].classList.remove('completed');
    }

    appState.currentStep = current - 1;
    window.scrollTo(0, 0);
}

function goToStep(targetStep) {
    if (appState.currentStep !== 7) {
        return;
    }

    const lines =
        document.querySelectorAll('.step-line');

    for (let step = 7; step >= targetStep; step--) {
        document
            .getElementById(`step-${step}`)
            .classList.remove('active');

        document
            .getElementById(`indicator-${step}`)
            .classList.remove('active', 'completed');

        if (lines[step - 1]) {
            lines[step - 1].classList.remove('completed');
        }

        if (
            lines[step - 2] &&
            step > targetStep
        ) {
            lines[step - 2].classList.remove('completed');
        }
    }

    document
        .getElementById(`step-${targetStep}`)
        .classList.add('active');

    document
        .getElementById(`indicator-${targetStep}`)
        .classList.add('active');

    appState.currentStep = targetStep;
    window.scrollTo(0, 0);
}

function validateStep(step) {
    hideGlobalError();

    if (step === 1 && !appState.childId) {
        showGlobalError(
            'Please select a child to continue.'
        );
        return false;
    }

    if (
        step === 2 &&
        appState.preferences.length === 0
    ) {
        showGlobalError(
            'Please select at least one school preference.'
        );
        return false;
    }

    if (
        step === 3 &&
        appState.categories.length === 0
    ) {
        showGlobalError(
            'Please select at least one admission category.'
        );
        return false;
    }

    if (step === 4) {
    
        for (const field of formFields) {
        
            const input =
                document.getElementById(
                    `field_${field.id}`
                );
            
            if (!input) {
                continue;
            }
        
            // Validate only fields belonging to Step 4.
            if (!input.checkValidity()) {
                input.reportValidity();
                return false;
            }
        
            // Save the entered value into application state.
            appState.details[field.id] =
                input.value;
        }
    }

    if (step === 5) {
        const missingRequiredDocument =
            documentFields.some((documentField) => {
                return (
                    documentField.is_required &&
                    !appState.documents[documentField.id]
                );
            });

        if (missingRequiredDocument) {
            showGlobalError(
                'Please upload all required documents.'
            );
            return false;
        }
    }

    if (step === 6) {
        const checkbox =
            document.getElementById(
                'declarationConfirm'
            );

        if (!checkbox.checked) {
            showGlobalError(
                'You must accept the declaration to proceed.'
            );
            return false;
        }
    }

    return true;
}

function renderChildren() {
    const container =
        document.getElementById('ui-children-list');

    container.innerHTML = '';

    if (availableChildren.length === 0) {
        const message = document.createElement('p');
        message.className = 'text-muted';
        message.textContent =
            'No eligible children found. ' +
            'Please add a child to your profile first.';

        container.appendChild(message);
        return;
    }

    availableChildren.forEach((child) => {
        const card = document.createElement('div');

        const selected =
            Number(appState.childId) === Number(child.id);

        card.className =
            `selectable-card${selected ? ' selected' : ''}`;

        card.tabIndex = 0;
        card.setAttribute('role', 'button');
        card.setAttribute(
            'aria-pressed',
            selected ? 'true' : 'false'
        );

        card.addEventListener('click', () => {
            selectChild(Number(child.id));
        });

        card.addEventListener('keydown', (event) => {
            if (
                event.key === 'Enter' ||
                event.key === ' '
            ) {
                event.preventDefault();
                selectChild(Number(child.id));
            }
        });

        const title = document.createElement('div');
        title.className = 'card-title';
        title.textContent =
            `${child.first_name} ${child.last_name}`.trim();

        const details = document.createElement('div');
        details.className = 'card-details';
        details.style.whiteSpace = 'pre-line';
        details.textContent =
            `DOB: ${child.dob || '-'}\n` +
            `Gender: ${child.gender || '-'}\n` +
            `Religion: ${child.religion || '-'}`;

        const badge = document.createElement('div');
        badge.className = 'pref-badge';
        badge.textContent = '✓';

        card.append(title, details, badge);
        container.appendChild(card);
    });
}

function selectChild(id) {
    appState.childId = Number(id);
    renderChildren();
}

function renderSchools() {
    const container =
        document.getElementById('ui-schools-list');

    container.innerHTML = '';

    if (availableSchools.length === 0) {
        const message = document.createElement('p');
        message.className = 'text-muted';
        message.textContent =
            'No schools are configured for this admission round.';

        container.appendChild(message);
        return;
    }

    availableSchools.forEach((school) => {
        const schoolId = Number(school.id);
        const index =
            appState.preferences.indexOf(schoolId);

        const selected = index !== -1;

        const card = document.createElement('div');
        card.className =
            `selectable-card${selected ? ' selected' : ''}`;

        card.tabIndex = 0;
        card.setAttribute('role', 'button');
        card.setAttribute(
            'aria-pressed',
            selected ? 'true' : 'false'
        );

        card.addEventListener('click', () => {
            toggleSchool(schoolId);
        });

        card.addEventListener('keydown', (event) => {
            if (
                event.key === 'Enter' ||
                event.key === ' '
            ) {
                event.preventDefault();
                toggleSchool(schoolId);
            }
        });

        const title = document.createElement('div');
        title.className = 'card-title';
        title.textContent = school.name;

        const details = document.createElement('div');
        details.className = 'card-details';
        details.textContent = school.address || '-';

        const badge = document.createElement('div');
        badge.className = 'pref-badge';

        if (selected) {
            badge.style.display = 'flex';
            badge.textContent = String(index + 1);
        } else {
            badge.style.display = 'none';
        }

        card.append(title, details, badge);
        container.appendChild(card);
    });
}

function toggleSchool(id) {
    const schoolId = Number(id);
    const index =
        appState.preferences.indexOf(schoolId);

    if (index !== -1) {
        appState.preferences.splice(index, 1);

    } else {
        if (
            appState.preferences.length >=
            appState.maxSchools
        ) {
            showGlobalError(
                `You can only select up to ${appState.maxSchools} schools.`
            );
            return;
        }

        appState.preferences.push(schoolId);
    }

    renderSchools();
}

function renderCategories() {
    const container =
        document.getElementById('ui-categories-list');

    container.innerHTML = '';

    if (availableCategories.length === 0) {
        const message = document.createElement('p');
        message.className = 'text-muted';
        message.textContent =
            'No application categories are configured for this admission round.';

        container.appendChild(message);
        return;
    }

    availableCategories.forEach((category) => {
        const categoryId = Number(category.id);

        const selected =
            appState.categories.includes(categoryId);

        const card = document.createElement('div');
        card.className =
            `selectable-card${selected ? ' selected' : ''}`;

        card.tabIndex = 0;
        card.setAttribute('role', 'button');
        card.setAttribute(
            'aria-pressed',
            selected ? 'true' : 'false'
        );

        card.addEventListener('click', () => {
            toggleCategory(categoryId);
        });

        card.addEventListener('keydown', (event) => {
            if (
                event.key === 'Enter' ||
                event.key === ' '
            ) {
                event.preventDefault();
                toggleCategory(categoryId);
            }
        });

        const title = document.createElement('div');
        title.className = 'card-title';
        title.textContent = category.name;

        const badge = document.createElement('div');
        badge.className = 'pref-badge';
        badge.textContent = '✓';

        card.append(title, badge);
        container.appendChild(card);
    });
}

function toggleCategory(id) {
    const categoryId = Number(id);
    const index =
        appState.categories.indexOf(categoryId);

    if (index !== -1) {
        appState.categories.splice(index, 1);
    } else {
        appState.categories.push(categoryId);
    }

    renderCategories();
}

function renderDetailsForm() {
    const container =
        document.getElementById('ui-details-form');

    container.innerHTML = '';

    if (formFields.length === 0) {
        const message = document.createElement('p');
        message.className = 'text-muted';
        message.textContent =
            'No additional details are required for this application type.';

        container.appendChild(message);
        return;
    }

    formFields.forEach((field) => {
        const group = document.createElement('div');
        group.className = 'form-group';

        const label = document.createElement('label');
        label.htmlFor = `field_${field.id}`;
        label.textContent = field.label;

        if (field.is_required) {
            const required = document.createElement('span');
            required.className = 'required';
            required.textContent = ' *';
            label.appendChild(required);
        }

        const input = document.createElement('input');

        let inputType = 'text';

        if (field.type === 'date') {
            inputType = 'date';
        } else if (field.type === 'number') {
            inputType = 'number';
        }

        input.type = inputType;
        input.id = `field_${field.id}`;
        input.name = `field_${field.id}`;
        input.className = 'form-control';
        input.required = Boolean(field.is_required);

        if (
            Object.prototype.hasOwnProperty.call(
                appState.details,
                field.id
            )
        ) {
            input.value = appState.details[field.id];
        }

        group.append(label, input);
        container.appendChild(group);
    });
}

function renderDocumentUploads() {
    const container =
        document.getElementById('ui-documents-list');

    container.innerHTML = '';

    if (documentFields.length === 0) {
        const message = document.createElement('p');
        message.className = 'text-muted';
        message.textContent =
            'No documents are required for this application.';

        container.appendChild(message);
        return;
    }

    documentFields.forEach((documentField) => {
        const card = document.createElement('div');
        card.className = 'doc-card';

        const hasFile =
            appState.documents[documentField.id] !== undefined;

        const info = document.createElement('div');
        info.className = 'doc-info';

        const title = document.createElement('h3');
        title.textContent = documentField.label;

        if (documentField.is_required) {
            const required = document.createElement('span');
            required.className = 'required';
            required.textContent = ' *';
            title.appendChild(required);
        }

        const accepted = document.createElement('div');
        accepted.className = 'doc-meta';
        accepted.textContent =
            `Accepted: ${documentField.accepted_types || 'PDF/JPG/PNG'}`;

        const status = document.createElement('div');
        status.className = 'doc-meta mt-sm';

        status.style.color =
            hasFile
                ? 'var(--success-color)'
                : 'var(--text-muted)';

        status.textContent =
            hasFile
                ? `✓ ${appState.documents[documentField.id].name}`
                : 'Pending upload';

        info.append(title, accepted, status);

        const actions = document.createElement('div');
        actions.className = 'doc-actions';

        const input = document.createElement('input');
        input.type = 'file';
        input.id = `doc_${documentField.id}`;
        input.accept =
            documentField.accepted_types || '.pdf,.jpg,.jpeg,.png';

        input.addEventListener('change', (event) => {
            handleFileUpload(
                event,
                Number(documentField.id)
            );
        });

        const label = document.createElement('label');
        label.htmlFor = input.id;

        label.className =
            `btn ${hasFile ? 'btn-outline' : 'btn-primary'}`;

        label.textContent =
            hasFile
                ? 'Replace File'
                : 'Choose File';

        actions.append(input, label);
        card.append(info, actions);
        container.appendChild(card);
    });
}

function handleFileUpload(event, fieldId) {
    const file = event.target.files[0];

    if (!file) {
        delete appState.documents[fieldId];
        renderDocumentUploads();
        return;
    }

    const maxBytes = 5 * 1024 * 1024;

    if (file.size > maxBytes) {
        showGlobalError(
            'File is too large. Maximum size is 5 MB.'
        );

        event.target.value = '';
        return;
    }

    const allowedMimeTypes = [
        'application/pdf',
        'image/jpeg',
        'image/png'
    ];

    if (
        file.type &&
        !allowedMimeTypes.includes(file.type)
    ) {
        showGlobalError(
            'Only PDF, JPG and PNG files are allowed.'
        );

        event.target.value = '';
        return;
    }

    appState.documents[fieldId] = file;
    renderDocumentUploads();
}

function generateReviewSummary() {
    const container =
        document.getElementById('ui-review-container');

    container.innerHTML = '';

    const child = availableChildren.find(
        (item) =>
            Number(item.id) === Number(appState.childId)
    );

    if (child) {
        container.appendChild(
            buildReviewSection(
                'Child Information',
                1,
                [
                    [
                        'Name',
                        `${child.first_name} ${child.last_name}`.trim()
                    ],
                    ['DOB', child.dob || '-']
                ]
            )
        );
    }

    const selectedSchools =
        appState.preferences
            .map((schoolId) => {
                return availableSchools.find(
                    (school) =>
                        Number(school.id) === Number(schoolId)
                );
            })
            .filter(Boolean)
            .map((school) => school.name);

    container.appendChild(
        buildReviewListSection(
            'School Preferences',
            2,
            selectedSchools,
            true
        )
    );

    const selectedCategories =
        appState.categories
            .map((categoryId) => {
                return availableCategories.find(
                    (category) =>
                        Number(category.id) === Number(categoryId)
                );
            })
            .filter(Boolean)
            .map((category) => category.name);

    container.appendChild(
        buildReviewListSection(
            'Selected Categories',
            3,
            selectedCategories,
            false
        )
    );

    if (formFields.length > 0) {
        const detailRows = formFields.map((field) => {
            return [
                field.label,
                appState.details[field.id] || '-'
            ];
        });

        container.appendChild(
            buildReviewSection(
                'Application Details',
                4,
                detailRows
            )
        );
    }

    if (documentFields.length > 0) {
        const documentRows =
            documentFields.map((documentField) => {
                return [
                    documentField.label,
                    appState.documents[documentField.id]
                        ? '✓ Uploaded'
                        : 'Missing'
                ];
            });

        container.appendChild(
            buildReviewSection(
                'Documents',
                5,
                documentRows
            )
        );
    }
}

function buildReviewSection(title, stepNumber, rows) {
    const section = document.createElement('div');
    section.className = 'review-section';

    const header =
        buildReviewHeader(title, stepNumber);

    const body = document.createElement('div');
    body.className = 'review-body';

    rows.forEach(([labelText, valueText]) => {
        const row = document.createElement('div');
        row.className = 'info-row';

        const label = document.createElement('div');
        label.className = 'info-label';
        label.textContent = labelText;

        const value = document.createElement('div');
        value.className = 'info-value';
        value.textContent = valueText;

        row.append(label, value);
        body.appendChild(row);
    });

    section.append(header, body);

    return section;
}

function buildReviewListSection(
    title,
    stepNumber,
    values,
    ordered
) {
    const section = document.createElement('div');
    section.className = 'review-section';

    const header =
        buildReviewHeader(title, stepNumber);

    const body = document.createElement('div');
    body.className = 'review-body';

    const list =
        document.createElement(
            ordered ? 'ol' : 'ul'
        );

    list.style.paddingLeft = '1rem';
    list.style.marginBottom = '0';

    values.forEach((value) => {
        const item = document.createElement('li');
        item.textContent = value;
        list.appendChild(item);
    });

    body.appendChild(list);
    section.append(header, body);

    return section;
}

function buildReviewHeader(title, stepNumber) {
    const header = document.createElement('div');
    header.className = 'review-header';

    const heading = document.createElement('h3');
    heading.textContent = title;

    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-outline';
    button.style.padding = '0.2rem 0.6rem';
    button.style.fontSize = '0.8rem';
    button.textContent = 'Edit';

    button.addEventListener('click', () => {
        goToStep(stepNumber);
    });

    header.append(heading, button);

    return header;
}

function openConfirmationModal() {
    document
        .getElementById('confirmModal')
        .setAttribute('aria-hidden', 'false');
}

function closeConfirmationModal() {
    document
        .getElementById('confirmModal')
        .setAttribute('aria-hidden', 'true');
}

function showGlobalError(message) {
    const alert = document.getElementById('ui-alert');

    alert.textContent = message;
    alert.className = 'alert alert-error';
    alert.style.display = 'block';

    window.scrollTo(0, 0);
}

function hideGlobalError() {
    document.getElementById('ui-alert').style.display =
        'none';
}

async function submitApplication() {
    const button =
        document.getElementById('btnConfirmSubmit');

    button.disabled = true;
    button.textContent = 'Submitting...';

    const formData = new FormData();

    formData.append(
        'round_id',
        appState.roundId
    );

    formData.append(
        'child_id',
        appState.childId
    );

    formData.append(
        'preferences',
        JSON.stringify(appState.preferences)
    );

    formData.append(
        'categories',
        JSON.stringify(appState.categories)
    );

    formData.append(
        'details',
        JSON.stringify(appState.details)
    );

    Object.entries(appState.documents).forEach(
        ([fieldId, file]) => {
            formData.append(
                `document_${fieldId}`,
                file
            );
        }
    );

    try {
        const data = await requestJson(
            CREATE_APPLICATION_API_URL,
            {
                method: 'POST',
                body: formData
            }
        );

        closeConfirmationModal();

        showSuccessScreen(
            data.data?.application_id
        );
        return;

    } catch (error) {
        closeConfirmationModal();

        console.error(
            'Application submit error:',
            error
        );

        showGlobalError(
            error.message ||
            'A server network error occurred.'
        );

    } finally {
        button.disabled = false;
        button.textContent = 'Confirm Submission';
    }
}

function showSuccessScreen(applicationId) {
    document.getElementById('applicationForm').style.display =
        'none';

    document.getElementById('stepperContainer').style.display =
        'none';

    document.getElementById('mainHeader').style.display =
        'none';

    hideGlobalError();

    document.getElementById('successAppId').textContent =
        `#${applicationId}`;

    document.getElementById('successScreen').style.display =
        'block';
}
