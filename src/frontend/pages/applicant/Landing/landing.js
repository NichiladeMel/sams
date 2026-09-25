/**
 * SAMS Landing Page JavaScript
 *
 * Public-page navigation, FAQ accordion and admission-round data.
 */

document.addEventListener('DOMContentLoaded', () => {
    initMobileNav();
    initAccordion();
    fetchAdmissionData();
});

function initMobileNav() {
    const menuButton =
        document.getElementById('mobileMenuBtn');

    const mainNav =
        document.getElementById('mainNav');

    if (!menuButton || !mainNav) {
        return;
    }

    const openIcon =
        menuButton.querySelector('.icon-open');

    const closeIcon =
        menuButton.querySelector('.icon-close');

    menuButton.addEventListener('click', () => {
        const expanded =
            menuButton.getAttribute('aria-expanded') === 'true';

        menuButton.setAttribute(
            'aria-expanded',
            expanded ? 'false' : 'true'
        );

        mainNav.classList.toggle(
            'active',
            !expanded
        );

        if (openIcon) {
            openIcon.style.display =
                expanded ? 'block' : 'none';
        }

        if (closeIcon) {
            closeIcon.style.display =
                expanded ? 'none' : 'block';
        }
    });

    mainNav.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            menuButton.setAttribute(
                'aria-expanded',
                'false'
            );

            mainNav.classList.remove('active');

            if (openIcon) {
                openIcon.style.display = 'block';
            }

            if (closeIcon) {
                closeIcon.style.display = 'none';
            }
        });
    });
}

function initAccordion() {
    const questions =
        document.querySelectorAll('.faq-question');

    questions.forEach((question) => {
        question.addEventListener('click', () => {
            const expanded =
                question.getAttribute('aria-expanded') === 'true';

            const answerId =
                question.getAttribute('aria-controls');

            const answer =
                document.getElementById(answerId);

            questions.forEach((otherQuestion) => {
                if (otherQuestion === question) {
                    return;
                }

                otherQuestion.setAttribute(
                    'aria-expanded',
                    'false'
                );

                const otherAnswer =
                    document.getElementById(
                        otherQuestion.getAttribute(
                            'aria-controls'
                        )
                    );

                if (otherAnswer) {
                    otherAnswer.hidden = true;
                }
            });

            question.setAttribute(
                'aria-expanded',
                expanded ? 'false' : 'true'
            );

            if (answer) {
                answer.hidden = expanded;
            }
        });
    });
}

async function fetchAdmissionData() {
    const container =
        document.getElementById(
            'dynamicAdmissionInfo'
        );

    if (!container) {
        return;
    }

    try {
        const data = await SAMS.fetchJson(
            SAMS.endpoints.landingRound()
        );

        if (
            data.status === 'success' &&
            data.data
        ) {
            renderAdmissionCards(
                data.data,
                container
            );
        } else {
            renderErrorState(container);
        }

    } catch (error) {
        console.error(
            'Landing admission data error:',
            error
        );

        renderErrorState(container);
    }
}

function renderAdmissionCards(data, container) {
    container.innerHTML = '';

    const fields = [
        {
            label: 'Admission Round',
            value: data.round_name
        },
        {
            label: 'Applications Open',
            value: data.open_date
        },
        {
            label: 'Applications Close',
            value: data.close_date
        },
        {
            label: 'Eligible Date of Birth',
            value:
                `${data.dob_lower} — ${data.dob_upper}`
        },
        {
            label: 'Max Preferences',
            value:
                `${data.max_preferences} Schools`
        }
    ];

    fields.forEach((field) => {
        const card =
            document.createElement('div');

        card.className = 'info-card';

        const label =
            document.createElement('div');

        label.className = 'info-label';
        label.textContent = field.label;

        const value =
            document.createElement('div');

        value.className = 'info-value';
        value.textContent =
            field.value || '-';

        card.append(label, value);
        container.appendChild(card);
    });
}

function renderErrorState(container) {
    container.innerHTML = '';

    const card =
        document.createElement('div');

    card.className = 'info-card';
    card.style.gridColumn = '1 / -1';
    card.style.textAlign = 'center';

    const label =
        document.createElement('div');

    label.className = 'info-label';
    label.textContent = 'Status';

    const value =
        document.createElement('div');

    value.className = 'info-value';
    value.textContent =
        'Unable to load current admission cycle data. Please try again later.';

    card.append(label, value);
    container.appendChild(card);
}
