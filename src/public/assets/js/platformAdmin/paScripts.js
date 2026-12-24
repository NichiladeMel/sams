const PA_CONTROLLER_URL = '/api/platform/admin';

// Page startup
document.addEventListener('DOMContentLoaded', () => {
    paLoadAdminIdentity();
    paInitMobileNav();
    document.addEventListener('click', paSignOut);

    const page = document.body.dataset.paPage;

    switch (page) {
        case 'dashboard':
            paInitDashboard();
            break;
        case 'onboard-institution':
            paInitOnboardInstitution();
            break;
        case 'manage-institution':
            paInitManageInstitution();
            break;
        case 'global-rules':
            paInitGlobalRules();
            break;
        case 'deduplication':
            paInitDeduplication();
            break;
        case 'config-application':
            paInitConfigApplication();
            break;
        case 'settings':
            paInitSettings();
            break;
    }
});

// Shared requests and UI helpers

function paElement(id) {
    return document.getElementById(id);
}

function paSetDisabled(elements, disabled) {
    for (const element of elements) {
        element.disabled = disabled;
    }
}

// Escape database values before inserting them into HTML.
function paEscapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

async function paGet(action, params = {}) {
    const query = new URLSearchParams({ action, ...params });
    const response = await fetch(`${PA_CONTROLLER_URL}?${query.toString()}`, {
        credentials: 'include',
    });
    return paReadResponse(response);
}

async function paPost(action, formData) {
    formData.set('action', action);

    try {
        const response = await fetch(PA_CONTROLLER_URL, {
            method: 'POST',
            credentials: 'include',
            body: formData,
        });
        const result = await paReadResponse(response);
        if (!result || typeof result !== 'object') {
            throw new Error('Invalid server response');
        }
        return result;
    } catch (error) {
        return { success: false, message: 'Could not reach the server. Please try again.' };
    }
}

async function paReadResponse(response) {
    if (response.status === 401) {
        window.location.replace('/login');
    }
    try {
        return await response.json();
    } catch (error) {
        console.error('Invalid Platform Admin API response', response.status, error);
        return { success: false, message: 'The server returned an invalid response. Please reload the page.' };
    }
}

function paShowAlert(container, type, message) {
    if (!container) return;
    const box = document.createElement('div');
    box.className = `form-alert ${type}`;
    box.textContent = message;
    container.replaceChildren(box);
    container.style.display = 'block';
}

function paClearAlert(container) {
    if (!container) return;
    container.replaceChildren();
    container.style.display = 'none';
}

// Sidebar and sign-out

async function paLoadAdminIdentity() {
    try {
        const result = await paGet('whoami');
        if (!result.success) return;

        const admin = result.data;
        paSetText('.js-admin-name', admin.name);
        paSetText('.js-admin-role', admin.role_label);
        paSetText('.js-admin-avatar', admin.avatar_initials);
    } catch (error) {
        console.error('Unable to load platform admin identity:', error);
    }
}

function paSetText(selector, value) {
    for (const element of document.querySelectorAll(selector)) {
        element.textContent = value;
    }
}

function paInitMobileNav() {
    const toggleBtn = paElement('sidebarToggle');
    const sidebar = document.querySelector('.sidebar');

    if (!toggleBtn || !sidebar) return;

    toggleBtn.addEventListener('click', (event) => {
        event.stopPropagation();
        sidebar.classList.toggle('open');
    });

    document.addEventListener('click', (event) => {
        if (
            sidebar.classList.contains('open') &&
            !sidebar.contains(event.target) &&
            !toggleBtn.contains(event.target)
        ) {
            sidebar.classList.remove('open');
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            sidebar.classList.remove('open');
        }
    });

    for (const link of sidebar.querySelectorAll('a')) {
        link.addEventListener('click', () => sidebar.classList.remove('open'));
    }
}

async function paSignOut(event) {
    const link = event.target.closest('[data-sign-out]');
    if (!link) return;
    event.preventDefault();
    try {
        const response = await fetch('/api/auth/logout', { method: 'POST', credentials: 'include' });
        const result = await response.json();
        if (response.ok && result.success) {
            window.location.replace('/login');
            return;
        }
        window.alert(result.message || 'Could not sign out. Please try again.');
    } catch (error) {
        window.alert('Could not sign out. Please try again.');
    }
}

// Dashboard

function paInitDashboard() {
    const params = new URLSearchParams(window.location.search);
    const isAllView = params.get('view') === 'all';
    const query = params.get('q') || '';
    const page = params.get('page') || '1';

    paLoadDashboard(isAllView, query, page);

    const rollover = paElement('paRoundRollover');
    if (!rollover) return;

    rollover.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = rollover.querySelector('button');
        if (button.disabled || !window.confirm(button.textContent.trim() + ' with the same quotas and dates moved forward one year?')) return;

        const alertBox = paElement('paRoundRolloverAlert');
        paClearAlert(alertBox);
        button.disabled = true;
        const result = await paPost('admission_round_rollover', new FormData(rollover));
        if (result.success) {
            window.location.assign('/platform/dashboard');
            return;
        }
        paShowAlert(alertBox, 'error', result.message);
        button.disabled = false;
    });
}

async function paLoadDashboard(isAllView, query, page) {
    try {
        const result = await paGet('dashboard', {
            view: isAllView ? 'all' : '',
            q: query,
            page,
        });

        if (!result.success) {
            paShowDashboardError(result.message || 'Unable to load dashboard data.');
            return;
        }

        const data = result.data;

        paElement('paTotalApplicants').textContent =
            Number(data.total_applicants).toLocaleString();
        paElement('paTotalInstitutions').textContent =
            Number(data.total_institutions).toLocaleString();

        paElement('paPanelTitle').textContent = data.is_all_view ? 'All Institutions' : 'Institutions';
        paElement('paSearchForm').style.display = data.is_all_view ? 'flex' : 'none';
        paElement('paSearchInput').value = data.search_query || '';
        paElement('paClearSearchLink').style.display = data.search_query ? 'inline' : 'none';

        paRenderInstitutionsTable(data.institutions, data.is_all_view, data.search_query);
        paRenderDashboardFooter(data);
    } catch (error) {
        console.error('Dashboard load error:', error);
        paShowDashboardError('Unable to load dashboard data. Please try again.');
    }
}

function paShowDashboardError(message) {
    const tbody = paElement('paInstitutionsBody');
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="5"></td></tr>';
    tbody.querySelector('td').textContent = message;
}

function paRenderInstitutionsTable(institutions, isAllView, searchQuery) {
    const tbody = paElement('paInstitutionsBody');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (!institutions || institutions.length === 0) {
        const message = (isAllView && searchQuery)
            ? `No institutions match "${paEscapeHtml(searchQuery)}".`
            : 'No institutions found.';
        tbody.innerHTML = `
            <tr>
                <td colspan="5" style="text-align:center;color:var(--text-muted);padding:28px;">${message}</td>
            </tr>
        `;
        return;
    }

    for (const inst of institutions) {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td><b>${paEscapeHtml(inst.name)}</b></td>
            <td>${paEscapeHtml(inst.address ?? '—')}</td>
            <td>${paEscapeHtml(inst.phone ?? '—')}</td>
            <td>${paEscapeHtml(inst.total_seats ?? '0')}</td>
            <td style="text-align:right;font-weight:700;color:var(--blue);">
                ${Number(inst.applicants_count).toLocaleString()}
            </td>
        `;
        tbody.appendChild(row);
    }
}

function paRenderDashboardFooter(data) {
    const footer = paElement('paPanelFooter');
    if (!footer) return;
    footer.innerHTML = '';

    if (!data.is_all_view) {
        footer.innerHTML = `<a href="/platform/dashboard?view=all" class="btn-see-all">See All</a>`;
        return;
    }

    if (data.total_pages <= 1) {
        return;
    }

    footer.className = 'panel-footer pagination';
    const qs = data.search_query ? `&q=${encodeURIComponent(data.search_query)}` : '';
    const page = Number(data.page);

    let html = '';
    if (page > 1) {
        html += `<a href="/platform/dashboard?view=all${qs}&page=${page - 1}" class="btn-reset">Previous</a>`;
    }
    html += `<span class="page-indicator">Page ${page} of ${data.total_pages}</span>`;
    if (page < data.total_pages) {
        html += `<a href="/platform/dashboard?view=all${qs}&page=${page + 1}" class="btn-reset">Next</a>`;
    }
    footer.innerHTML = html;
}

// Onboard Institution

function paInitOnboardInstitution() {
    const form = paElement('paOnboardForm');
    if (!form) return;

    const alertBox = paElement('paOnboardAlert');
    const confirmation = paElement('paOnboardConfirm');
    const institutionName = paElement('paOnboardConfirmName');
    const submitButton = form.querySelector('button[type="submit"]');

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (submitButton.disabled || confirmation.open) return;

        paClearAlert(alertBox);
        institutionName.textContent = form.elements.institution_name.value.trim();
        confirmation.returnValue = '';
        confirmation.showModal();
    });

    confirmation.addEventListener('close', async () => {
        if (confirmation.returnValue !== 'create' || submitButton.disabled) return;

        submitButton.disabled = true;

        const result = await paPost('onboard_institution', new FormData(form));
        submitButton.disabled = false;

        if (result.success) {
            form.reset();
            paShowAlert(alertBox, 'success', result.message);
        } else {
            paShowAlert(alertBox, 'error', result.message || 'Something went wrong.');
        }
    });
}

// Manage Institutions

function paInitManageInstitution() {
    const searchForm = paElement('paManageSearchForm');
    if (!searchForm) return;

    const searchView = paElement('paManageSearchView');
    const editView = paElement('paManageEditView');
    const editForm = paElement('paManageEditForm');
    const alertBox = paElement('paManageAlert');
    const confirmation = paElement('paManageConfirm');
    const confirmTitle = paElement('paManageConfirmTitle');
    const confirmDetails = paElement('paManageConfirmDetails');
    const confirmButton = paElement('paManageConfirmButton');
    const searchButton = searchForm.querySelector('button[type="submit"]');
    const editButtons = editForm.querySelectorAll('button');

    let record;
    let pendingChange;

    function showRecord(data) {
        record = data;
        editForm.elements.inst_id.value = data.institution_id;
        editForm.elements.admin_id.value = data.admin_id;
        editForm.elements.inst_name.value = data.inst_name;
        editForm.elements.admin_name.value = data.admin_name;
        editForm.elements.admin_nic.value = data.admin_nic;
        editForm.elements.admin_email.value = data.admin_email;
        editForm.elements.paManageAddress.value = data.address ?? 'Not set';
        editForm.elements.paManagePhone.value = data.phone ?? 'Not set';
        editForm.elements.paManageSeats.value = data.total_seats ?? '0';
        searchView.hidden = true;
        editView.hidden = false;
    }

    function showSearch() {
        record = null;
        editForm.reset();
        searchForm.reset();
        editView.hidden = true;
        searchView.hidden = false;
        searchForm.elements.search_inst_name.focus();
    }

    searchForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (searchButton.disabled) return;

        paClearAlert(alertBox);
        searchButton.disabled = true;
        const result = await paPost('manage_search', new FormData(searchForm));
        searchButton.disabled = false;

        if (result.success && result.data) {
            showRecord(result.data);
            editForm.elements.inst_name.focus();
        } else {
            paShowAlert(alertBox, 'error', result.message || 'No match found.');
        }
    });

    paElement('paManageBack').addEventListener('click', () => {
        paClearAlert(alertBox);
        showSearch();
    });

    editForm.addEventListener('submit', (event) => {
        event.preventDefault();
        if (!record || pendingChange || confirmation.open) return;

        const deleting = event.submitter?.value === 'delete';
        pendingChange = {
            action: deleting ? 'manage_delete' : 'manage_update',
            data: new FormData(editForm),
        };

        confirmTitle.textContent = deleting ? 'Confirm deletion' : 'Confirm changes';
        confirmDetails.textContent = deleting
            ? `Delete ${record.inst_name} and its administrator account? This action cannot be undone.`
            : `Save the changes to ${record.inst_name} and its administrator account?`;
        confirmButton.textContent = deleting ? 'Delete institution' : 'Save changes';
        confirmation.classList.toggle('pa-confirm-danger', deleting);
        confirmation.returnValue = '';
        confirmation.showModal();
    });

    confirmation.addEventListener('close', async () => {
        if (confirmation.returnValue !== 'confirm' || !pendingChange) {
            pendingChange = null;
            return;
        }

        paClearAlert(alertBox);
        paSetDisabled(editButtons, true);
        const { action, data } = pendingChange;
        const result = await paPost(action, data);
        pendingChange = null;
        paSetDisabled(editButtons, false);

        const deleting = action === 'manage_delete';
        if (!result.success || (!deleting && !result.data?.record)) {
            paShowAlert(alertBox, 'error', result.message || 'Something went wrong.');
            return;
        }

        if (deleting) {
            showSearch();
        } else {
            showRecord(result.data.record);
        }
        paShowAlert(alertBox, 'success', result.message);
        alertBox.scrollIntoView({ block: 'nearest' });
    });
}

// Admission schedule and quotas

function paInitGlobalRules() {
    const schedule = paElement('paAdmissionDatesForm');
    if (schedule) {
        paConfirmRuleChange(schedule, 'admission_dates_save', 'paAdmissionDatesAlert', 'Confirm admission dates');
    }

    const cutoff = paElement('paDobCutoffForm');
    if (!cutoff) return;
    paConfirmRuleChange(cutoff, 'dob_cutoff_save', 'paDobCutoffAlert', 'Confirm DOB cutoff and school limit');
    paInitQuotaForm(paElement('paGlobalRulesForm'));
}

function paConfirmRuleChange(form, action, alertId, title, afterSave) {
    const button = form.querySelector('button[type="submit"]');
    if (!button) return;

    const dialog = paElement('paMinistryConfirm');
    const approved = paElement('paMinistryApproved');
    const alertBox = paElement(alertId);

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (button.disabled || dialog.open) return;

        paClearAlert(alertBox);
        if (!form.checkValidity()) {
            paShowAlert(alertBox, 'error', 'Enter a valid date for each item. New dates cannot be in the past.');
            return;
        }

        const formData = new FormData(form);
        paElement('paMinistryConfirmTitle').textContent = title;
        approved.checked = false;
        dialog.returnValue = '';

        dialog.addEventListener('close', async () => {
            if (dialog.returnValue !== 'save' || !approved.checked) return;

            formData.set('ministry_approved', 'yes');
            const editableInputs = [...form.elements]
                .filter((input) => !input.disabled && !input.readOnly && input.type !== 'hidden');
            paSetDisabled(editableInputs, true);
            button.disabled = true;

            const result = await paPost(action, formData);
            paShowAlert(alertBox, result.success ? 'success' : 'error', result.message);

            paSetDisabled(editableInputs, false);
            button.disabled = false;
            afterSave?.(result);
        }, { once: true });

        dialog.showModal();
    });
}

async function paInitQuotaForm(form) {
    const grid = paElement('paQuotaGrid');
    const add = paElement('paAddCategory');
    const total = paElement('paQuotaTotal');
    const submit = paElement('paQuotaSubmit');
    const alertBox = paElement('paGlobalRulesAlert');

    const locked = form.dataset.locked === 'yes';

    function updateTotal() {
        add.disabled = locked || grid.querySelector('.quota-name') !== null;
        let sum = 0;
        for (const input of grid.querySelectorAll('.quota-input')) {
            sum += Math.round((input.valueAsNumber || 0) * 100);
        }
        const valid = sum === 10000 && form.checkValidity();
        total.textContent = `${sum / 100}%`;
        total.className = valid ? 'quota-total-value ok' : 'quota-total-value warn';
        submit.disabled = locked || !valid;
    }

    function appendCard(category) {
        const card = paElement('paQuotaCard').content.firstElementChild.cloneNode(true);
        const label = card.querySelector('label');
        const input = card.querySelector('.quota-input');
        label.textContent = category ? category.name : 'New category percentage';
        label.htmlFor = input.id = 'paQuota-' + (category?.id ?? 'new');
        input.name = category ? `quota[${category.id}]` : 'new_percentage';
        input.value = Number(category?.percentage ?? 0);
        input.disabled = locked;
        if (!category) {
            card.append(paElement('paNewCategory').content.cloneNode(true));
            card.querySelector('button').addEventListener('click', () => {
                card.remove();
                updateTotal();
                add.focus();
            });
        }
        grid.append(card);
    }

    function render(categories) {
        grid.replaceChildren();
        categories.forEach(appendCard);
        updateTotal();
    }

    try {
        const result = await paGet('global_rules_get');
        if (!result.success) throw new Error(result.message);
        if (String(result.data.admission_round_id) !== form.elements.admission_round_id.value) {
            throw new Error('The round has changed. Reload the page.');
        }
        render(result.data.categories);
    } catch (error) {
        total.textContent = 'Unavailable';
        paShowAlert(alertBox, 'error', error.message || 'Could not load category quotas.');
        return;
    }

    add.addEventListener('click', () => {
        appendCard();
        updateTotal();
        grid.querySelector('.quota-name').focus();
    });
    grid.addEventListener('input', updateTotal);
    paConfirmRuleChange(form, 'global_rules_save', 'paGlobalRulesAlert', 'Confirm quota changes', (result) => {
        if (result.success) render(result.data.categories);
        else updateTotal();
    });
}

// Cross-school deduplication
function paInitDeduplication() {
    const round = paElement('paDedupRound');
    const button = paElement('paRunDedup');
    const status = paElement('paDedupStatus');
    const reviews = paElement('paDedupReviews');
    let token;

    function showReviews(records) {
        for (const item of records) {
            const row = reviews.insertRow();
            row.insertCell().textContent = item.applications;
            row.insertCell().textContent = item.schools;
            row.insertCell().textContent = item.reason;
        }
        if (!records.length) {
            const cell = reviews.insertRow().insertCell();
            cell.colSpan = 3;
            cell.textContent = 'No offers need review.';
        }
    }

    async function load(run = false) {
        button.disabled = true;
        round.disabled = true;
        status.textContent = run ? 'Updating offers…' : 'Loading offers…';
        paSetText('.pa-run-metrics dd', '—');
        reviews.replaceChildren();

        try {
            const form = new FormData();
            form.set('round', round.value);
            form.set('token', token);
            const result = run
                ? await paPost('run_deduplication', form)
                : await paGet('deduplication', { round: round.value });
            if (!result.success) {
                status.textContent = result.message;
                return;
            }

            const data = result.data;
            token = data.token;
            round.replaceChildren();
            for (const id of data.rounds) round.add(new Option('Admission round ' + id, id));
            round.value = data.round;
            button.disabled = !data.round;
            status.textContent = run ? 'Deduplication complete.' : 'Current offers for this round.';
            if (!data.round) status.textContent = 'No open admission rounds.';

            paElement('paDedupResolved').textContent = data.resolved;
            paElement('paDedupChecked').textContent = data.checked;
            paElement('paDedupMultiple').textContent = data.multiple;
            paElement('paDedupReview').textContent = data.reviews.length;

            showReviews(data.reviews);
        } catch (error) {
            status.textContent = 'Could not load the results. Reload the page to check the latest status.';
        } finally {
            round.disabled = round.options.length === 0;
        }
    }

    round.addEventListener('change', () => load());
    button.addEventListener('click', () => {
        if (window.confirm('Confirm offers for round ' + round.value + ' and pass released seats to the waiting list?')) {
            load(true);
        }
    });
    load();
}

// Settings

async function paAuthPost(url, data) {
    const response = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify(data),
    });
    const result = await response.json();
    return { success: response.ok && result.success, message: result.message };
}

function paInitSettings() {
    if (!paElement('paSettings')) return;

    const profileView = paElement('settingsProfileView');
    const profileForm = paElement('settingsProfileForm');
    const nameValue = paElement('settingsNameValue');
    const emailValue = paElement('settingsEmailValue');
    const phoneValue = paElement('settingsPhoneValue');
    const nameInput = paElement('settingsName');
    const emailInput = paElement('settingsEmail');
    const phoneInput = paElement('settingsPhone');
    const saveProfileButton = paElement('settingsSaveProfile');
    const profileMessage = paElement('settingsProfileMessage');

    const currentPasswordInput = paElement('settingsCurrentPassword');
    const newPasswordInput = paElement('settingsNewPassword');
    const confirmPasswordInput = paElement('settingsConfirmPassword');
    const changePasswordButton = paElement('settingsChangePassword');
    const passwordMessage = paElement('settingsPasswordMessage');

    function showMessage(element, message, type = '') {
        element.textContent = message;
        element.className = type ? 'settings-form-message ' + type : 'settings-form-message';
    }

    function clearPasswords() {
        currentPasswordInput.value = '';
        newPasswordInput.value = '';
        confirmPasswordInput.value = '';
    }

    // Profile
    function enterEditMode() {
        nameInput.value = nameValue.textContent === '-' ? '' : nameValue.textContent;
        emailInput.value = emailValue.textContent === '-' ? '' : emailValue.textContent;
        phoneInput.value = phoneValue.textContent === '-' ? '' : phoneValue.textContent;
        showMessage(profileMessage, '');
        profileView.hidden = true;
        profileForm.hidden = false;
        nameInput.focus();
    }

    function exitEditMode() {
        profileView.hidden = false;
        profileForm.hidden = true;
    }

    async function saveProfile(event) {
        event.preventDefault();
        showMessage(profileMessage, '');
        const name = nameInput.value.trim();
        if (!name) {
            showMessage(profileMessage, 'Name is required.', 'error');
            return;
        }

        saveProfileButton.disabled = true;
        try {
            const result = await paAuthPost('/api/auth/update-profile', {
                name,
                email: emailInput.value.trim(),
                phone: phoneInput.value.trim(),
            });

            if (!result.success) {
                showMessage(profileMessage, result.message || 'Could not save your profile.', 'error');
                return;
            }

            nameValue.textContent = name;
            emailValue.textContent = emailInput.value.trim() || '-';
            phoneValue.textContent = phoneInput.value.trim() || '-';
            exitEditMode();
            showMessage(profileMessage, 'Profile updated.', 'success');
            paLoadAdminIdentity();
        } catch (error) {
            showMessage(profileMessage, 'Could not reach the server.', 'error');
        } finally {
            saveProfileButton.disabled = false;
        }
    }

    // Change password
    async function changePassword(event) {
        event.preventDefault();
        showMessage(passwordMessage, '');
        const currentPassword = currentPasswordInput.value;
        const newPassword = newPasswordInput.value;
        const confirmPassword = confirmPasswordInput.value;

        if (!currentPassword || !newPassword) {
            showMessage(passwordMessage, 'Fill in both password fields.', 'error');
            return;
        }
        if (newPassword.length < 8 || !/[A-Za-z]/.test(newPassword) || !/[0-9]/.test(newPassword)) {
            showMessage(passwordMessage, 'New password needs 8+ characters with letters and numbers.', 'error');
            return;
        }
        if (newPassword !== confirmPassword) {
            showMessage(passwordMessage, 'New password and confirmation do not match.', 'error');
            return;
        }

        changePasswordButton.disabled = true;
        try {
            const result = await paAuthPost('/api/auth/change-password', {
                currentPassword,
                newPassword,
            });

            if (!result.success) {
                showMessage(passwordMessage, result.message || 'Could not change your password.', 'error');
                return;
            }

            clearPasswords();
            showMessage(passwordMessage, 'Password changed.', 'success');
        } catch (error) {
            showMessage(passwordMessage, 'Could not reach the server.', 'error');
        } finally {
            changePasswordButton.disabled = false;
        }
    }

    paElement('settingsEditProfile').addEventListener('click', enterEditMode);
    paElement('settingsCancelProfile').addEventListener('click', exitEditMode);
    profileForm.addEventListener('submit', saveProfile);
    paElement('settingsPasswordForm').addEventListener('submit', changePassword);
}
