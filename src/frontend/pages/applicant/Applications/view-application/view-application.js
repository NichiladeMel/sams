/**
 * SAMS View Application JavaScript
 *
 * Loads one application and renders the read-only document view.
 */

document.addEventListener('DOMContentLoaded', () => {
    const params =
        new URLSearchParams(window.location.search);

    const applicationId =
        Number(params.get('application_id'));

    if (
        !Number.isInteger(applicationId) ||
        applicationId <= 0
    ) {
        showError(
            'Invalid or missing Application ID.'
        );
        return;
    }

    fetchApplicationData(applicationId);
});

async function fetchApplicationData(applicationId) {
    try {
        const result = await SAMS.fetchJson(
            SAMS.endpoints.viewApplication(
                applicationId
            )
        );

        if (!result.success) {
            showError(
                result.message ||
                'Failed to load application details.'
            );
            return;
        }

        renderApplication(result.data);

        document.getElementById('uiLoading').style.display =
            'none';

        document.getElementById('uiDocument').style.display =
            'block';

    } catch (error) {
        console.error(
            'View application fetch error:',
            error
        );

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

    const badge =
        document.getElementById('valStatus');

    badge.textContent =
        summary.status || '-';

    if (summary.status === 'Draft') {
        badge.className =
            'badge badge-draft';

    } else if (
        summary.status === 'Enrolled' ||
        summary.status === 'Completed' ||
        summary.status === 'Round Completed'
    ) {
        badge.className =
            'badge badge-success';

    } else {
        badge.className =
            'badge badge-review';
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
    const container =
        document.getElementById('listPreferences');

    container.innerHTML = '';

    if (!preferences || preferences.length === 0) {
        appendEmptyText(
            container,
            'No schools selected.'
        );
        return;
    }

    preferences.forEach((preference) => {
        const row =
            document.createElement('div');

        row.className = 'list-item';

        const number =
            document.createElement('span');

        number.className = 'list-number';
        number.textContent =
            `${preference.preference_number}.`;

        const name =
            document.createElement('span');

        name.textContent =
            preference.institution_name;

        row.append(number, name);
        container.appendChild(row);
    });
}

function renderCategories(categories) {
    const container =
        document.getElementById('listCategories');

    container.innerHTML = '';

    if (!categories || categories.length === 0) {
        appendEmptyText(
            container,
            'No specific categories selected.'
        );
        return;
    }

    categories.forEach((category) => {
        const tag =
            document.createElement('span');

        tag.className = 'tag';
        tag.textContent = category.name;

        container.appendChild(tag);
    });
}

function renderDetails(dataFields) {
    const container =
        document.getElementById('listDetails');

    container.innerHTML = '';

    if (!dataFields || dataFields.length === 0) {
        appendEmptyText(
            container,
            'No additional details provided.'
        );
        return;
    }

    dataFields.forEach((field) => {
        const group =
            document.createElement('div');

        group.className = 'info-group';

        const label =
            document.createElement('span');

        label.className = 'info-label';
        label.textContent = field.label;

        const value =
            document.createElement('span');

        value.className = 'info-value';
        value.textContent =
            field.value || 'Not provided';

        if (!field.value) {
            value.classList.add('empty');
        }

        group.append(label, value);
        container.appendChild(group);
    });
}

function renderDocuments(
    documentFields,
    applicationId
) {
    const container =
        document.getElementById('listDocuments');

    container.innerHTML = '';

    if (
        !documentFields ||
        documentFields.length === 0
    ) {
        appendEmptyText(
            container,
            'No documents uploaded.'
        );
        return;
    }

    documentFields.forEach((documentField) => {
        const row =
            document.createElement('div');

        row.className = 'document-row';

        const label =
            document.createElement('span');

        label.className = 'info-value';
        label.style.fontWeight = '500';
        label.textContent =
            documentField.label;

        const actions =
            document.createElement('div');

        if (documentField.has_file) {
            const link =
                document.createElement('a');

            link.className =
                'btn btn-outline no-print';

            link.target = '_blank';
            link.rel = 'noopener';

            link.href =
                SAMS.routes.documentView(
                    applicationId,
                    documentField.field_id
                );

            link.textContent =
                'View Document';

            actions.appendChild(link);

        } else {
            appendEmptyText(
                actions,
                'Not provided'
            );
        }

        row.append(label, actions);
        container.appendChild(row);
    });
}

function appendEmptyText(container, message) {
    const text =
        document.createElement('span');

    text.className = 'info-value empty';
    text.textContent = message;

    container.appendChild(text);
}

function formatDateTime(value) {
    const date = new Date(value);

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
    document.getElementById('uiLoading').style.display =
        'none';

    document.getElementById('uiDocument').style.display =
        'none';

    document.getElementById('uiErrorMessage').textContent =
        message;

    document.getElementById('uiError').style.display =
        'block';
}
