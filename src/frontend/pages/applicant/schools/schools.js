/**
 * SAMS Applicant School Directory
 *
 * Loads institution information from the shared Applicant API.
 */

const INSTITUTIONS_API = '/sams/src/api/applicant/institutions';
const LOGOUT_API = '/sams/src/api/auth/logout';
const LOGIN_PAGE = '/sams/src/frontend/login.html';

let institutionsData = [];


document.addEventListener('DOMContentLoaded', () => {
    bindSchoolPageEvents();
    loadInstitutions();
});


function bindSchoolPageEvents() {
    const searchInput = document.getElementById('schoolSearch');
    const modal = document.getElementById('schoolModal');
    const closeButton = document.getElementById('schoolModalClose');
    const logoutButton = document.getElementById('logoutBtn');

    searchInput?.addEventListener('input', applySchoolSearch);
    closeButton?.addEventListener('click', closeSchoolModal);

    modal?.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeSchoolModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSchoolModal();
        }
    });

    logoutButton?.addEventListener('click', handleLogout);
}


async function requestJson(url, options = {}) {
    const response = await fetch(url, {
        credentials: 'include',
        ...options,
    });

    let data = null;

    try {
        data = await response.json();
    } catch (error) {
        throw new Error('The server returned an invalid response.');
    }

    if (response.status === 401) {
        window.location.href = LOGIN_PAGE;
        throw new Error('Authentication required.');
    }

    if (!response.ok || !data.success) {
        throw new Error(
            data?.message ||
            'Unable to complete the request.'
        );
    }

    return data;
}


async function loadInstitutions() {
    setError('');

    try {
        const result = await requestJson(INSTITUTIONS_API);

        institutionsData = Array.isArray(result.data)
            ? result.data
            : [];

        renderInstitutions(institutionsData);

    } catch (error) {
        console.error('Institution directory error:', error);
        institutionsData = [];
        renderInstitutions([]);
        setError(error.message || 'Unable to load schools.');
    }
}


function applySchoolSearch() {
    const query = document
        .getElementById('schoolSearch')
        .value
        .trim()
        .toLowerCase();

    if (!query) {
        renderInstitutions(institutionsData);
        return;
    }

    const filtered = institutionsData.filter((institution) => {
        const haystack = [
            institution.name,
            institution.address,
            institution.email,
            institution.phone,
        ]
            .filter(Boolean)
            .join(' ')
            .toLowerCase();

        return haystack.includes(query);
    });

    renderInstitutions(filtered);
}


function renderInstitutions(institutions) {
    const container = document.getElementById('schoolList');
    const count = document.getElementById('schoolCount');

    container.innerHTML = '';
    count.textContent = String(institutions.length);

    if (institutions.length === 0) {
        const state = document.createElement('div');
        state.className = 'empty-state';

        const heading = document.createElement('h3');
        heading.textContent = 'No schools found';

        const paragraph = document.createElement('p');
        paragraph.textContent =
            institutionsData.length === 0
                ? 'No institution records are currently available.'
                : 'Try a different search term.';

        state.append(heading, paragraph);
        container.appendChild(state);
        return;
    }

    institutions.forEach((institution) => {
        container.appendChild(buildSchoolCard(institution));
    });
}


function buildSchoolCard(institution) {
    const card = document.createElement('article');
    card.className = 'card school-card';

    const header = document.createElement('div');
    header.className = 'school-card-header';

    const title = document.createElement('h2');
    title.className = 'school-card-title';
    title.textContent = institution.name || 'Unnamed Institution';

    const address = document.createElement('p');
    address.className = 'school-card-address';
    address.textContent = institution.address || 'Address not provided';

    header.append(title, address);

    const body = document.createElement('div');
    body.className = 'school-card-body';

    const infoList = document.createElement('div');
    infoList.className = 'school-info-list';

    infoList.append(
        buildInfoRow('Phone', institution.phone || '-'),
        buildInfoRow('Email', institution.email || '-'),
        buildInfoRow(
            'Total Seats',
            displayNumber(institution.total_seats)
        )
    );

    body.appendChild(infoList);

    const rounds = Array.isArray(institution.admission_rounds)
        ? institution.admission_rounds
        : [];

    if (rounds.length > 0) {
        const badge = document.createElement('span');
        badge.className = 'school-round-badge';
        badge.textContent = `${rounds.length} admission round${rounds.length === 1 ? '' : 's'} configured`;
        body.appendChild(badge);
    }

    const footer = document.createElement('div');
    footer.className = 'school-card-footer';

    const detailsButton = document.createElement('button');
    detailsButton.type = 'button';
    detailsButton.className = 'btn btn-outline';
    detailsButton.textContent = 'View Details';
    detailsButton.addEventListener('click', () => {
        openSchoolModal(Number(institution.institution_id));
    });

    footer.appendChild(detailsButton);
    card.append(header, body, footer);

    return card;
}


function buildInfoRow(labelText, valueText) {
    const row = document.createElement('div');
    row.className = 'school-info-row';

    const label = document.createElement('span');
    label.className = 'info-label';
    label.textContent = labelText;

    const value = document.createElement('span');
    value.className = 'info-value';
    value.textContent = valueText;

    row.append(label, value);
    return row;
}


function openSchoolModal(institutionId) {
    const institution = institutionsData.find(
        (item) => Number(item.institution_id) === Number(institutionId)
    );

    if (!institution) {
        return;
    }

    document.getElementById('schoolModalTitle').textContent =
        institution.name || 'School Details';

    document.getElementById('schoolModalAddress').textContent =
        institution.address || 'Address not provided';

    document.getElementById('detailEmail').textContent =
        institution.email || '-';

    document.getElementById('detailPhone').textContent =
        institution.phone || '-';

    document.getElementById('detailTotalSeats').textContent =
        displayNumber(institution.total_seats);

    document.getElementById('detailArmedSeats').textContent =
        displayNumber(institution.armed_forces_seats);

    document.getElementById('detailEditablePeriod').textContent =
        institution.applications_editable_period === null ||
        institution.applications_editable_period === undefined
            ? '-'
            : `${institution.applications_editable_period} hour(s)`;

    renderAdmissionRounds(institution.admission_rounds || []);

    document
        .getElementById('schoolModal')
        .setAttribute('aria-hidden', 'false');
}


function closeSchoolModal() {
    document
        .getElementById('schoolModal')
        ?.setAttribute('aria-hidden', 'true');
}


function renderAdmissionRounds(rounds) {
    const container = document.getElementById('roundList');
    container.innerHTML = '';

    if (!Array.isArray(rounds) || rounds.length === 0) {
        const text = document.createElement('p');
        text.className = 'text-muted';
        text.textContent =
            'No admission round participation is currently recorded for this institution.';
        container.appendChild(text);
        return;
    }

    rounds.forEach((round) => {
        const row = document.createElement('div');
        row.className = 'round-item';

        const info = document.createElement('div');

        const name = document.createElement('div');
        name.className = 'round-name';
        name.textContent =
            round.round_name ||
            `Admission Round #${round.admission_round_id ?? '-'}`;

        const meta = document.createElement('div');
        meta.className = 'round-meta';
        meta.textContent = buildRoundDateText(round);

        info.append(name, meta);

        const status = document.createElement('span');
        status.className = `badge round-status ${getRoundBadgeClass(round)}`;
        status.textContent = getRoundStatusText(round);

        row.append(info, status);
        container.appendChild(row);
    });
}


function buildRoundDateText(round) {
    const open = formatDate(round.applications_open_date);
    const close = formatDate(round.applications_close_date);

    if (open === '-' && close === '-') {
        return 'Application dates not available';
    }

    return `Applications: ${open} – ${close}`;
}


function getRoundStatusText(round) {
    if (round.is_complete) {
        return 'Completed';
    }

    if (round.status) {
        return String(round.status)
            .replaceAll('_', ' ')
            .replace(/\b\w/g, (character) => character.toUpperCase());
    }

    const today = new Date();
    const openDate = parseDate(round.applications_open_date);
    const closeDate = parseDate(round.applications_close_date);

    if (openDate && today < openDate) {
        return 'Upcoming';
    }

    if (closeDate && today > closeDate) {
        return 'Closed';
    }

    if (openDate && closeDate && today >= openDate && today <= closeDate) {
        return 'Open';
    }

    return 'Configured';
}


function getRoundBadgeClass(round) {
    const status = getRoundStatusText(round).toLowerCase();

    if (status === 'open' || status === 'active') {
        return 'badge-success';
    }

    if (status === 'upcoming') {
        return 'badge-review';
    }

    return 'badge-draft';
}


function parseDate(value) {
    if (!value) {
        return null;
    }

    const date = new Date(`${value}T00:00:00`);
    return Number.isNaN(date.getTime()) ? null : date;
}


function formatDate(value) {
    const date = parseDate(value);

    if (!date) {
        return '-';
    }

    return new Intl.DateTimeFormat(undefined, {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(date);
}


function displayNumber(value) {
    return value === null || value === undefined
        ? '-'
        : String(value);
}


function setError(message) {
    const errorBox = document.getElementById('schoolError');

    if (!message) {
        errorBox.style.display = 'none';
        errorBox.textContent = '';
        return;
    }

    errorBox.textContent = message;
    errorBox.style.display = 'block';
}


async function handleLogout() {
    try {
        await fetch(LOGOUT_API, {
            method: 'POST',
            credentials: 'include',
        });
    } catch (error) {
        console.error('Logout error:', error);
    } finally {
        window.location.href = LOGIN_PAGE;
    }
}
