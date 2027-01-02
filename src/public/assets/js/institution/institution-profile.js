/**
 * Institution-admin institution-profile page: edit cover/admissions/contact,
 * add/edit notices, toggle which published lists are visible.
 *
 * The first paint is rendered server-side by
 * partials/institution/profile-overview.php - this file reads the same data
 * back out of the #profileData JSON island so it never disagrees with what
 * PHP already rendered, then takes over for editing. All mock data for now;
 * nothing here calls the backend. The real /api/institution/profile and
 * /api/auth/me-backed loader (iaLoadProfile(), in institution-admin.js) still
 * runs on this page too - it targets the old view's element ids, so for now
 * it just fetches data nobody renders. Left untouched; see
 * InstitutionController::institutionProfile() for the reconciliation note.
 */

const profileData = JSON.parse(document.getElementById('profileData').textContent);

function profEl(tag, text, className) {
    const node = document.createElement(tag);
    if (text) node.textContent = text;
    if (className) node.className = className;
    return node;
}

function profButton(label, className, handler) {
    const node = profEl('button', label, className);
    node.type = 'button';
    node.addEventListener('click', handler);
    return node;
}

const backdropOverlay = document.getElementById('editModalOverlay');
const editForm = document.getElementById('editForm');

function profOpenModal() {
    backdropOverlay.classList.add('show');
}

function profCloseModal() {
    backdropOverlay.classList.remove('show');
}

/* ===== Cover ===== */

function renderCover() {
    const institution = profileData.institution;
    document.querySelector('.profile-cover-info h1').textContent = institution.name;
    document.querySelector('.profile-cover-info p').textContent = institution.address;

    const statusOption = profileData.statusOptions.find((option) => option.value === institution.applicationStatus);
    const statusEl = document.querySelector('.profile-status');
    statusEl.textContent = statusOption ? statusOption.label : '';
    statusEl.className = 'profile-status' + (institution.applicationStatus !== 'open' ? ' profile-status--' + institution.applicationStatus : '');
}

/* ===== Admissions / Contact (re-rendered in place after an edit) ===== */

function renderAdmissions() {
    const admissions = profileData.admissions;
    const dl = document.getElementById('admissionsTitle').closest('.profile-card').querySelector('.profile-facts-grid');
    dl.innerHTML = '';
    [
        ['Application Deadline', admissions.deadline],
        ['Admission Round', admissions.round],
        ['Applications Open', admissions.opensOn],
        ['Total Seats', admissions.totalSeats],
        ['Armed Forces Seats', admissions.armedForcesSeats],
        ['Application Categories', admissions.categories],
    ].forEach(([label, value]) => {
        const row = profEl('div');
        row.append(profEl('dt', label), profEl('dd', String(value)));
        dl.append(row);
    });
}

function renderContact() {
    const contact = profileData.contact;
    const dl = document.getElementById('contactTitle').closest('.profile-card').querySelector('.profile-facts-grid');
    dl.innerHTML = '';
    [
        ['Address', contact.address],
        ['Email', contact.email],
        ['Phone', contact.phone],
    ].forEach(([label, value]) => {
        const row = profEl('div');
        row.append(profEl('dt', label), profEl('dd', String(value)));
        dl.append(row);
    });
}

/* ===== Notices ===== */

function renderNotices() {
    const wrap = document.getElementById('noticesList');
    wrap.innerHTML = '';
    if (!profileData.notices.length) {
        wrap.append(profEl('p', 'No notices published yet.', 'profile-empty-note'));
        return;
    }
    profileData.notices.forEach((notice, index) => {
        const entry = profEl('article', '', 'profile-entry');
        const body = profEl('div', '', 'profile-entry-body');
        body.append(profEl('h3', notice.title), profEl('p', notice.description), profEl('time', notice.date));

        const actions = profEl('div', '', 'profile-entry-actions');
        const editBtn = profButton('', 'profile-icon-btn', () => editNotice(index));
        editBtn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path></svg>';
        editBtn.setAttribute('aria-label', 'Edit notice');
        const deleteBtn = profButton('', 'profile-icon-btn', () => deleteNotice(index));
        deleteBtn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0-1 14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2L4 6"></path></svg>';
        deleteBtn.setAttribute('aria-label', 'Delete notice');
        actions.append(editBtn, deleteBtn);

        entry.append(body, actions);
        wrap.append(entry);
    });
}

function editNotice(index) {
    const notice = profileData.notices[index];
    openEditModal('Edit Notice', [
        { key: 'title', label: 'Title', value: notice.title },
        { key: 'description', label: 'Description', value: notice.description },
        { key: 'date', label: 'Date', value: notice.date },
    ], (values) => {
        notice.title = values.title;
        notice.description = values.description;
        notice.date = values.date;
        renderNotices();
    });
}

function deleteNotice(index) {
    profileData.notices.splice(index, 1);
    renderNotices();
}

/* ===== Published lists ===== */

function renderPublishedLists() {
    const wrap = document.getElementById('listsList');
    wrap.innerHTML = '';
    const visible = profileData.publishedLists.filter((list) => list.visible);
    if (!visible.length) {
        wrap.append(profEl('p', 'No lists are currently visible to applicants.', 'profile-empty-note'));
        return;
    }
    visible.forEach((list) => {
        const entry = profEl('article', '', 'profile-entry');
        const body = profEl('div', '', 'profile-entry-body');
        body.append(profEl('h3', list.title), profEl('p', list.round), profEl('time', 'Published ' + list.publishedDate));
        entry.append(body);
        wrap.append(entry);
    });
}

function openListsVisibilityModal() {
    document.getElementById('editModalTitle').textContent = 'Edit Visible Lists';
    const fieldsWrap = document.getElementById('editModalFields');
    fieldsWrap.innerHTML = '';
    fieldsWrap.append(profEl('p', 'Choose which published lists applicants can currently see.', 'readonly-note'));

    profileData.publishedLists.forEach((list, index) => {
        const row = profEl('label', '', 'profile-checkbox-row');
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.id = 'listVisible' + index;
        checkbox.checked = list.visible;
        row.append(checkbox, profEl('span', list.title + ' — ' + list.round));
        fieldsWrap.append(row);
    });

    editForm.onsubmit = (event) => {
        event.preventDefault();
        profileData.publishedLists.forEach((list, index) => {
            list.visible = document.getElementById('listVisible' + index).checked;
        });
        renderPublishedLists();
        profCloseModal();
    };

    profOpenModal();
}

/* ===== Generic field-editor modal ===== */

function openEditModal(title, fieldDefs, onSave) {
    document.getElementById('editModalTitle').textContent = title;
    const fieldsWrap = document.getElementById('editModalFields');
    fieldsWrap.innerHTML = '';

    fieldDefs.forEach((def) => {
        const field = profEl('div', '', 'form-group');
        const label = profEl('label', def.label);
        label.htmlFor = 'edit-' + def.key;

        let input;
        if (def.type === 'select') {
            input = document.createElement('select');
            def.options.forEach((option) => input.append(new Option(option.label, option.value)));
            input.value = def.value;
        } else {
            input = document.createElement('input');
            input.type = def.type || 'text';
            input.value = def.value;
        }
        input.id = 'edit-' + def.key;
        input.name = def.key;

        field.append(label, input);
        fieldsWrap.append(field);
    });

    editForm.onsubmit = (event) => {
        event.preventDefault();
        const values = {};
        fieldDefs.forEach((def) => {
            values[def.key] = document.getElementById('edit-' + def.key).value.trim();
        });
        onSave(values);
        profCloseModal();
    };

    profOpenModal();
}

document.getElementById('editCoverBtn').addEventListener('click', () => {
    const info = profileData.institution;
    openEditModal('Edit Institution Name & Address', [
        { key: 'name', label: 'Institution Name', value: info.name },
        { key: 'address', label: 'Address', value: info.address },
    ], (values) => {
        info.name = values.name;
        info.address = values.address;
        renderCover();
    });
});

document.getElementById('editStatusBtn').addEventListener('click', () => {
    const info = profileData.institution;
    openEditModal('Edit Application Status', [
        { key: 'applicationStatus', label: 'Application Status', value: info.applicationStatus, type: 'select', options: profileData.statusOptions },
    ], (values) => {
        info.applicationStatus = values.applicationStatus;
        renderCover();
    });
});

document.getElementById('editAdmissionsBtn').addEventListener('click', () => {
    const admissions = profileData.admissions;
    openEditModal('Edit Admissions Details', [
        { key: 'deadline', label: 'Application Deadline', value: admissions.deadline },
        { key: 'round', label: 'Admission Round', value: admissions.round },
        { key: 'opensOn', label: 'Applications Open', value: admissions.opensOn },
        { key: 'totalSeats', label: 'Total Seats', value: admissions.totalSeats, type: 'number' },
        { key: 'armedForcesSeats', label: 'Armed Forces Seats', value: admissions.armedForcesSeats, type: 'number' },
        { key: 'categories', label: 'Application Categories', value: admissions.categories },
    ], (values) => {
        Object.assign(admissions, values);
        renderAdmissions();
    });
});

document.getElementById('editContactBtn').addEventListener('click', () => {
    const contact = profileData.contact;
    openEditModal('Edit School Contact', [
        { key: 'address', label: 'Address', value: contact.address },
        { key: 'email', label: 'Email', value: contact.email, type: 'email' },
        { key: 'phone', label: 'Phone', value: contact.phone },
    ], (values) => {
        Object.assign(contact, values);
        renderContact();
    });
});

document.getElementById('addNoticeBtn').addEventListener('click', () => {
    openEditModal('Add Notice', [
        { key: 'title', label: 'Title', value: '' },
        { key: 'description', label: 'Description', value: '' },
        { key: 'date', label: 'Date', value: '' },
    ], (values) => {
        profileData.notices.unshift(values);
        renderNotices();
    });
});

document.getElementById('editListsBtn').addEventListener('click', openListsVisibilityModal);

document.getElementById('closeEditModal').addEventListener('click', profCloseModal);
document.getElementById('cancelEdit').addEventListener('click', profCloseModal);
backdropOverlay.addEventListener('click', (event) => {
    if (event.target === backdropOverlay) profCloseModal();
});
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && backdropOverlay.classList.contains('show')) profCloseModal();
});
