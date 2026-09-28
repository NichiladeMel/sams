/**
 * SAMS View Application JavaScript
 *
 * Loads one application through the shared SAMS API router and renders
 * the read-only application document view.
 */

const VIEW_APPLICATION_ENDPOINT = '/sams/src/api/applicant/view-application';
const VIEW_DOCUMENT_ENDPOINT = '/sams/src/api/applicant/view-document';


document.addEventListener('DOMContentLoaded', () => {
    bindPageEvents();

    const params = new URLSearchParams(window.location.search);
    const applicationId = Number(params.get('application_id'));

    if (!Number.isInteger(applicationId) || applicationId <= 0) {
        showError('Invalid or missing Application ID.');
        return;
    }

    fetchApplicationData(applicationId);
});


function bindPageEvents() {
    const printButton = document.getElementById('printApplicationBtn');

    if (printButton) {
        printButton.addEventListener('click', () => {
            window.print();
        });
    }
}


async function fetchApplicationData(applicationId) {
    try {
        const url = new URL(
            VIEW_APPLICATION_ENDPOINT,
            window.location.origin
        );

        url.searchParams.set(
            'application_id',
            String(applicationId)
        );

        const response = await fetch(url.toString(), {
            method: 'GET',
            credentials: 'include'
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message ||
                'Failed to load application details.'
            );
        }

        renderApplication(result.data || {});

        document.getElementById('uiLoading').style.display = 'none';
        document.getElementById('uiDocument').style.display = 'block';

    } catch (error) {
        console.error('View application fetch error:', error);

        showError(
            error.message ||
            'A network error occurred while contacting the server.'
        );
    }
}


function renderApplication(data) {
    renderSummary(data.summary || {});
    renderChildInfo(data.child || {});
    renderPreferences(data.preferences || []);
    renderCategories(data.categories || []);

    const responses = data.responses || {};

    renderDetails(
        responses.data_fields || []
    );

    renderDocuments(
        responses.document_fields || [],
        data.summary?.application_id
    );
}


function renderSummary(summary) {
    document.getElementById('valAppId').textContent =
        `#${summary.application_id ?? '-'}`;

    document.getElementById('valRound').textContent =
        summary.round_name || 'N/A';

    document.getElementById('valSubmitted').textContent =
        summary.submitted_at
            ? formatDateTime(summary.submitted_at)
            : 'Draft (Not Submitted)';

    const badge = document.getElementById('valStatus');
    badge.textContent = summary.status || '-';

    if (summary.status === 'Draft') {
        badge.className = 'badge badge-draft';

    } else if (
        summary.status === 'Enrolled' ||
        summary.status === 'Completed' ||
        summary.status === 'Round Completed'
    ) {
        badge.className = 'badge badge-success';

    } else {
        badge.className = 'badge badge-review';
    }
}


function renderChildInfo(child) {
    document.getElementById('valFirstName').textContent =
        child.first_name || '-';

    document.getElementById('valLastName').textContent =
        child.last_name || '-';

    document.getElementById('valDob').textContent =
        child.dob || '-';

    document.getElementById('valReligion').textContent =
        child.religion ||
        religionFromCode(child.religion_code) ||
        '-';

    document.getElementById('valGender').textContent =
        child.gender || '-';

    document.getElementById('valBcNum').textContent =
        child.birth_certificate_no || '-';
}


function religionFromCode(code) {
    const religions = {
        B: 'Buddhist',
        C: 'Christian',
        M: 'Muslim',
        H: 'Hindu',
        O: 'Other'
    };

    return religions[code] || '';
}


function renderPreferences(preferences) {
    const container = document.getElementById('listPreferences');
    container.innerHTML = '';

    if (!Array.isArray(preferences) || preferences.length === 0) {
        appendEmptyText(container, 'No schools selected.');
        return;
    }

    preferences.forEach((preference) => {
        const row = document.createElement('div');
        row.className = 'list-item';

        const number = document.createElement('span');
        number.className = 'list-number';
        number.textContent = `${preference.preference_number}.`;

        const name = document.createElement('span');
        name.textContent = preference.institution_name || '-';

        row.append(number, name);
        container.appendChild(row);
    });
}


function renderCategories(categories) {
    const container = document.getElementById('listCategories');
    container.innerHTML = '';

    if (!Array.isArray(categories) || categories.length === 0) {
        appendEmptyText(
            container,
            'No specific categories selected.'
        );
        return;
    }

    categories.forEach((category) => {
        const tag = document.createElement('span');
        tag.className = 'tag';
        tag.textContent = category.name || '-';

        container.appendChild(tag);
    });
}


function renderDetails(dataFields) {
    const container = document.getElementById('listDetails');
    container.innerHTML = '';

    if (!Array.isArray(dataFields) || dataFields.length === 0) {
        appendEmptyText(
            container,
            'No additional details provided.'
        );
        return;
    }

    dataFields.forEach((field) => {
        const group = document.createElement('div');
        group.className = 'info-group';

        const label = document.createElement('span');
        label.className = 'info-label';
        label.textContent = field.label || '-';

        const value = document.createElement('span');
        value.className = 'info-value';
        value.textContent = field.value || 'Not provided';

        if (!field.value) {
            value.classList.add('empty');
        }

        group.append(label, value);
        container.appendChild(group);
    });
}


function renderDocuments(documentFields, applicationId) {
    const container = document.getElementById('listDocuments');
    container.innerHTML = '';

    if (!Array.isArray(documentFields) || documentFields.length === 0) {
        appendEmptyText(container, 'No documents uploaded.');
        return;
    }

    documentFields.forEach((documentField) => {
        const row = document.createElement('div');
        row.className = 'document-row';

        const label = document.createElement('span');
        label.className = 'info-value';
        label.style.fontWeight = '500';
        label.textContent = documentField.label || '-';

        const actions = document.createElement('div');

        if (
            documentField.has_file &&
            Number.isInteger(Number(applicationId)) &&
            Number(applicationId) > 0
        ) {
            const link = document.createElement('a');
            link.className = 'btn btn-outline no-print';
            link.target = '_blank';
            link.rel = 'noopener';

            const documentUrl = new URL(
                VIEW_DOCUMENT_ENDPOINT,
                window.location.origin
            );

            documentUrl.searchParams.set(
                'application_id',
                String(applicationId)
            );

            documentUrl.searchParams.set(
                'field_id',
                String(documentField.field_id)
            );

            link.href = documentUrl.toString();
            link.textContent = 'View Document';

            actions.appendChild(link);

        } else {
            appendEmptyText(actions, 'Not provided');
        }

        row.append(label, actions);
        container.appendChild(row);
    });
}


function appendEmptyText(container, message) {
    const text = document.createElement('span');
    text.className = 'info-value empty';
    text.textContent = message;

    container.appendChild(text);
}


function formatDateTime(value) {
    const normalized = String(value).includes('T')
        ? String(value)
        : String(value).replace(' ', 'T');

    const date = new Date(normalized);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return new Intl.DateTimeFormat(
        undefined,
        {
            day: '2-digit',
            month: 'short',
            year: 'numeric'
        }
    ).format(date);
}


function showError(message) {
    document.getElementById('uiLoading').style.display = 'none';
    document.getElementById('uiDocument').style.display = 'none';
    document.getElementById('uiErrorMessage').textContent = message;
    document.getElementById('uiError').style.display = 'block';
}
