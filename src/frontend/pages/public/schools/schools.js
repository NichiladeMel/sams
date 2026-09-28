/**
 * SAMS Public School Directory
 *
 * This page is intentionally public.
 * It calls the public institutions endpoint and does not require
 * Applicant authentication.
 */

const PUBLIC_INSTITUTIONS_ENDPOINT =
    '/sams/src/api/public/institutions';

let institutions = [];

document.addEventListener('DOMContentLoaded', () => {
    setupMobileNavigation();
    setupSearch();
    setupModal();

    const query =
        new URLSearchParams(window.location.search)
            .get('q');

    if (query) {
        document.getElementById('schoolSearchInput').value =
            query.trim();
    }

    loadInstitutions();
});

async function loadInstitutions() {
    const grid = document.getElementById('schoolsGrid');

    try {
        const response = await fetch(
            PUBLIC_INSTITUTIONS_ENDPOINT,
            {
                method: 'GET',
                headers: {
                    Accept: 'application/json'
                }
            }
        );

        let result = null;

        try {
            result = await response.json();
        } catch (error) {
            throw new Error(
                'The server returned an invalid response.'
            );
        }

        if (!response.ok || !result.success) {
            throw new Error(
                result?.message ||
                'Unable to load school information.'
            );
        }

        institutions = Array.isArray(result.data)
            ? result.data
            : [];

        hideAlert();
        renderFilteredInstitutions();

    } catch (error) {
        console.error(
            'Public institution directory error:',
            error
        );

        institutions = [];
        document.getElementById('schoolCount').textContent = '0';

        grid.innerHTML = '';

        const empty = document.createElement('div');
        empty.className = 'directory-empty';
        empty.textContent =
            'School information could not be loaded.';

        grid.appendChild(empty);

        showAlert(
            error.message ||
            'Unable to connect to the server.'
        );
    }
}

function setupSearch() {
    const input =
        document.getElementById('schoolSearchInput');

    input.addEventListener(
        'input',
        renderFilteredInstitutions
    );
}

function renderFilteredInstitutions() {
    const query =
        document
            .getElementById('schoolSearchInput')
            .value
            .trim()
            .toLowerCase();

    const filtered = institutions.filter(
        (institution) => {
            if (!query) {
                return true;
            }

            const searchable = [
                institution.name,
                institution.address,
                institution.email,
                institution.phone
            ]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();

            return searchable.includes(query);
        }
    );

    renderInstitutions(filtered);
}

function renderInstitutions(items) {
    const grid = document.getElementById('schoolsGrid');

    grid.innerHTML = '';

    document.getElementById('schoolCount').textContent =
        String(items.length);

    if (items.length === 0) {
        const empty = document.createElement('div');
        empty.className = 'directory-empty';
        empty.textContent =
            'No schools match your current search.';

        grid.appendChild(empty);
        return;
    }

    items.forEach((institution) => {
        grid.appendChild(
            buildInstitutionCard(institution)
        );
    });
}

function buildInstitutionCard(institution) {
    const card = document.createElement('article');
    card.className = 'public-school-card';

    const header =
        document.createElement('div');

    header.className = 'public-school-card-header';

    const icon =
        document.createElement('div');

    icon.className = 'public-school-icon';
    icon.setAttribute('aria-hidden', 'true');
    icon.appendChild(createSchoolIconSvg());

    const headingWrapper =
        document.createElement('div');

    const heading =
        document.createElement('h2');

    heading.textContent =
        institution.name || 'Unnamed Institution';

    const id =
        document.createElement('div');

    id.className = 'public-school-id';
    id.textContent =
        `Institution #${Number(institution.institution_id)}`;

    headingWrapper.append(heading, id);
    header.append(icon, headingWrapper);

    const statusInfo =
        getRelevantRound(institution.rounds || []);

    const status =
        document.createElement('div');

    status.className =
        `public-school-status ${statusInfo.className}`;

    status.textContent = statusInfo.label;

    const details =
        document.createElement('div');

    details.className = 'public-school-card-details';

    details.append(
        buildCardDetail(
            'Address',
            institution.address || 'Not provided'
        ),
        buildCardDetail(
            'Phone',
            institution.phone || 'Not provided'
        ),
        buildCardDetail(
            'Email',
            institution.email || 'Not provided'
        ),
        buildCardDetail(
            'Total Seats',
            formatValue(institution.total_seats)
        )
    );

    const actions =
        document.createElement('div');

    actions.className = 'public-school-card-actions';

    const button =
        document.createElement('button');

    button.type = 'button';
    button.className = 'btn btn-primary';
    button.textContent = 'View Details';

    button.addEventListener('click', () => {
        openSchoolModal(institution);
    });

    actions.appendChild(button);

    card.append(
        header,
        status,
        details,
        actions
    );

    return card;
}


function createSchoolIconSvg() {
    const svgNamespace =
        'http://www.w3.org/2000/svg';

    const svg =
        document.createElementNS(
            svgNamespace,
            'svg'
        );

    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('width', '22');
    svg.setAttribute('height', '22');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '2');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');
    svg.setAttribute('aria-hidden', 'true');

    const paths = [
        ['path', { d: 'M3 10l9-6 9 6' }],
        ['path', { d: 'M5 10v10h14V10' }],
        ['path', { d: 'M9 20v-6h6v6' }],
        ['line', { x1: '8', y1: '10', x2: '8', y2: '13' }],
        ['line', { x1: '16', y1: '10', x2: '16', y2: '13' }]
    ];

    paths.forEach(([tag, attributes]) => {
        const element =
            document.createElementNS(
                svgNamespace,
                tag
            );

        Object.entries(attributes).forEach(
            ([name, value]) => {
                element.setAttribute(name, value);
            }
        );

        svg.appendChild(element);
    });

    return svg;
}

function buildCardDetail(label, value) {
    const row = document.createElement('div');
    row.className = 'public-school-card-detail';

    const text = document.createElement('span');

    const strong = document.createElement('strong');
    strong.textContent = `${label}: `;

    text.appendChild(strong);
    text.appendChild(
        document.createTextNode(value)
    );

    row.appendChild(text);

    return row;
}

function setupModal() {
    const modal =
        document.getElementById('schoolDetailsModal');

    document
        .getElementById('btnCloseSchoolModal')
        .addEventListener('click', closeSchoolModal);

    document
        .getElementById('btnCloseSchoolModalFooter')
        .addEventListener('click', closeSchoolModal);

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeSchoolModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (
            event.key === 'Escape' &&
            modal.getAttribute('aria-hidden') === 'false'
        ) {
            closeSchoolModal();
        }
    });
}

function openSchoolModal(institution) {
    document.getElementById('schoolModalTitle').textContent =
        institution.name || 'School Details';

    document.getElementById('detailAddress').textContent =
        institution.address || 'Not provided';

    document.getElementById('detailPhone').textContent =
        institution.phone || 'Not provided';

    document.getElementById('detailEmail').textContent =
        institution.email || 'Not provided';

    document.getElementById('detailTotalSeats').textContent =
        formatValue(institution.total_seats);

    document.getElementById('detailArmedSeats').textContent =
        formatValue(institution.armed_forces_seats);

    document.getElementById('detailEditablePeriod').textContent =
        institution.applications_editable_period !== null &&
        institution.applications_editable_period !== undefined
            ? `${Number(institution.applications_editable_period)} hours`
            : 'Not provided';

    renderRoundDetails(
        Array.isArray(institution.rounds)
            ? institution.rounds
            : []
    );

    document
        .getElementById('schoolDetailsModal')
        .setAttribute('aria-hidden', 'false');

    document.body.style.overflow = 'hidden';
}

function closeSchoolModal() {
    document
        .getElementById('schoolDetailsModal')
        .setAttribute('aria-hidden', 'true');

    document.body.style.overflow = '';
}

function renderRoundDetails(rounds) {
    const container =
        document.getElementById('detailRounds');

    container.innerHTML = '';

    if (rounds.length === 0) {
        const empty = document.createElement('div');
        empty.className = 'public-round-item';
        empty.textContent =
            'No admission-round information is currently available.';

        container.appendChild(empty);
        return;
    }

    rounds.forEach((round) => {
        const item =
            document.createElement('div');

        item.className = 'public-round-item';

        const title =
            document.createElement('strong');

        title.textContent =
            `Admission Round #${Number(round.admission_round_id)}`;

        const info =
            document.createElement('span');

        const dates =
            `${formatDate(round.applications_open_date)} - ` +
            `${formatDate(round.applications_close_date)}`;

        const status =
            round.institution_round_status ||
            (
                Number(round.is_admission_round_complete) === 1
                    ? 'Completed'
                    : 'Configured'
            );

        info.textContent =
            `${status} • ${dates}`;

        item.append(title, info);
        container.appendChild(item);
    });
}

function getRelevantRound(rounds) {
    if (!Array.isArray(rounds) || rounds.length === 0) {
        return {
            label: 'Admission round not configured',
            className: ''
        };
    }

    const today = startOfToday();

    const normalized = rounds.map((round) => ({
        ...round,
        openDate: parseDate(round.applications_open_date),
        closeDate: parseDate(round.applications_close_date)
    }));

    const openRound = normalized.find((round) => {
        return (
            Number(round.is_admission_round_complete) !== 1 &&
            round.openDate &&
            round.closeDate &&
            today >= round.openDate &&
            today <= round.closeDate
        );
    });

    if (openRound) {
        return {
            label: 'Applications Open',
            className: 'open'
        };
    }

    const upcomingRounds = normalized
        .filter((round) => {
            return (
                Number(round.is_admission_round_complete) !== 1 &&
                round.openDate &&
                round.openDate > today
            );
        })
        .sort(
            (a, b) =>
                a.openDate.getTime() -
                b.openDate.getTime()
        );

    if (upcomingRounds.length > 0) {
        return {
            label:
                `Upcoming • Opens ${formatDate(
                    upcomingRounds[0].applications_open_date
                )}`,
            className: 'upcoming'
        };
    }

    return {
        label: 'Applications Closed / Round Completed',
        className: 'closed'
    };
}

function setupMobileNavigation() {
    const button =
        document.getElementById('mobileMenuToggle');

    const nav =
        document.getElementById('publicNav');

    if (!button || !nav) {
        return;
    }

    button.addEventListener('click', () => {
        const open =
            nav.classList.toggle('open');

        button.setAttribute(
            'aria-expanded',
            String(open)
        );
    });
}

function showAlert(message) {
    const alert =
        document.getElementById('directoryAlert');

    alert.textContent = message;
    alert.hidden = false;
}

function hideAlert() {
    const alert =
        document.getElementById('directoryAlert');

    alert.hidden = true;
    alert.textContent = '';
}

function formatValue(value) {
    if (
        value === null ||
        value === undefined ||
        value === ''
    ) {
        return 'Not provided';
    }

    const number = Number(value);

    return Number.isFinite(number)
        ? number.toLocaleString()
        : String(value);
}

function parseDate(value) {
    if (!value) {
        return null;
    }

    const date =
        new Date(`${value}T00:00:00`);

    return Number.isNaN(date.getTime())
        ? null
        : date;
}

function startOfToday() {
    const now = new Date();

    return new Date(
        now.getFullYear(),
        now.getMonth(),
        now.getDate()
    );
}

function formatDate(value) {
    const date = parseDate(value);

    if (!date) {
        return 'Date not available';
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
