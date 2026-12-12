
const PA_CONTROLLER_URL = '/api/platform/admin';

document.addEventListener('DOMContentLoaded', () => {
    paLoadTopbar();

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
    }
});

// ============================================================
// SHARED HELPERS
// ============================================================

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
    formData = formData || new FormData();
    formData.set('action', action);

    const response = await fetch(PA_CONTROLLER_URL, {
        method: 'POST',
        credentials: 'include',
        body: formData,
    });
    return paReadResponse(response);
}

function paReadResponse(response) {
    if (response.status === 401) {
        window.location.replace('/login');
    }
    return response.json();
}

// Fills the sidebar footer + topbar user menu that every page shares.
async function paLoadTopbar() {
    try {
        const result = await paGet('whoami');
        if (!result.success) {
            return;
        }
        paRenderAdminIdentity(result.data);
    } catch (error) {
        console.error('Unable to load platform admin identity:', error);
    }
}

function paRenderAdminIdentity(admin) {
    document.querySelectorAll('.js-admin-name').forEach((el) => {
        el.textContent = admin.name;
    });
    document.querySelectorAll('.js-admin-role').forEach((el) => {
        el.textContent = admin.role_label;
    });
    document.querySelectorAll('.js-admin-avatar').forEach((el) => {
        el.textContent = admin.avatar_initials;
    });
}

function paShowAlert(container, type, message) {
    if (!container) return;
    container.innerHTML = '';
    const box = document.createElement('div');
    box.className = `form-alert ${type}`;
    box.textContent = message;
    container.appendChild(box);
    container.style.display = 'block';
}

function paClearAlert(container) {
    if (!container) return;
    container.innerHTML = '';
    container.style.display = 'none';
}

// ============================================================
// DASHBOARD
// ============================================================

function paInitDashboard() {
    const params = new URLSearchParams(window.location.search);
    const isAllView = params.get('view') === 'all';
    const query = params.get('q') || '';
    const page = params.get('page') || '1';

    paLoadDashboard(isAllView, query, page);

    const searchForm = document.getElementById('paSearchForm');
    if (searchForm) {
        searchForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const q = document.getElementById('paSearchInput').value.trim();
            const url = new URL(window.location.href);
            url.searchParams.set('view', 'all');
            if (q) {
                url.searchParams.set('q', q);
            } else {
                url.searchParams.delete('q');
            }
            url.searchParams.delete('page');
            window.location.href = url.toString();
        });
    }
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

        document.getElementById('paTotalApplicants').textContent =
            Number(data.total_applicants).toLocaleString();
        document.getElementById('paTotalInstitutions').textContent =
            Number(data.total_institutions).toLocaleString();

        const panelTitle = document.getElementById('paPanelTitle');
        if (panelTitle) {
            panelTitle.textContent = data.is_all_view ? 'All Institutions' : 'Institutions';
        }

        const searchWrap = document.getElementById('paSearchForm');
        if (searchWrap) {
            searchWrap.style.display = data.is_all_view ? 'flex' : 'none';
        }
        const searchInput = document.getElementById('paSearchInput');
        if (searchInput) {
            searchInput.value = data.search_query || '';
        }
        const clearLink = document.getElementById('paClearSearchLink');
        if (clearLink) {
            clearLink.style.display = data.search_query ? 'inline' : 'none';
        }

        paRenderInstitutionsTable(data.institutions, data.is_all_view, data.search_query);
        paRenderDashboardFooter(data);
    } catch (error) {
        console.error('Dashboard load error:', error);
        paShowDashboardError('Unable to load dashboard data. Please try again.');
    }
}

function paShowDashboardError(message) {
    const tbody = document.getElementById('paInstitutionsBody');
    if (!tbody) return;
    tbody.innerHTML = '';
    const cell = document.createElement('td');
    cell.colSpan = 5;
    cell.textContent = message;
    const row = document.createElement('tr');
    row.appendChild(cell);
    tbody.appendChild(row);
}

function paRenderInstitutionsTable(institutions, isAllView, searchQuery) {
    const tbody = document.getElementById('paInstitutionsBody');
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

    institutions.forEach((inst) => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td><b>${paEscapeHtml(inst.name)}</b></td>
            <td>${paEscapeHtml(inst.address ?? '—')}</td>
            <td>${paEscapeHtml(inst.phone ?? '—')}</td>
            <td>${paEscapeHtml(String(inst.total_seats ?? '0'))}</td>
            <td style="text-align:right;font-weight:700;color:var(--blue);">
                ${Number(inst.applicants_count).toLocaleString()}
            </td>
        `;
        tbody.appendChild(row);
    });
}

function paRenderDashboardFooter(data) {
    const footer = document.getElementById('paPanelFooter');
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

// ============================================================
// ONBOARD INSTITUTION
// ============================================================

function paInitOnboardInstitution() {
    const form = document.getElementById('paOnboardForm');
    const alertBox = document.getElementById('paOnboardAlert');
    const successView = document.getElementById('paOnboardSuccess');
    const formView = document.getElementById('paOnboardFormView');

    if (!form) return;

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        paClearAlert(alertBox);

        const submitButton = form.querySelector('button[type="submit"]');
        submitButton.disabled = true;

        try {
            const formData = new FormData(form);
            const result = await paPost('onboard_institution', formData);

            if (!result.success) {
                paShowAlert(alertBox, 'error', result.message || 'Something went wrong.');
                submitButton.disabled = false;
                return;
            }

            formView.style.display = 'none';
            successView.style.display = 'block';
            document.getElementById('paSuccessMessage').textContent = result.message;

            const passwordBox = document.getElementById('paGeneratedPasswordBox');
            if (result.data && result.data.generated_password) {
                document.getElementById('paGeneratedPassword').textContent = result.data.generated_password;
                passwordBox.style.display = 'block';
            } else {
                passwordBox.style.display = 'none';
            }
        } catch (error) {
            paShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
            submitButton.disabled = false;
        }
    });

    const registerAnotherBtn = document.getElementById('paRegisterAnotherBtn');
    if (registerAnotherBtn) {
        registerAnotherBtn.addEventListener('click', () => {
            window.location.reload();
        });
    }
}

// ============================================================
// MANAGE INSTITUTIONS
// ============================================================

function paInitManageInstitution() {
    const searchForm = document.getElementById('paManageSearchForm');
    const alertBox = document.getElementById('paManageAlert');

    if (searchForm) {
        searchForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            paClearAlert(alertBox);

            const submitButton = searchForm.querySelector('button[type="submit"]');
            submitButton.disabled = true;

            try {
                const formData = new FormData(searchForm);
                const result = await paPost('manage_search', formData);

                if (!result.success) {
                    paShowAlert(alertBox, 'error', result.message || 'No match found.');
                    submitButton.disabled = false;
                    return;
                }

                paRenderManageEditForm(result.data);
                submitButton.disabled = false;
            } catch (error) {
                paShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
                submitButton.disabled = false;
            }
        });
    }

    // Edit form is re-created dynamically after a successful search,
    // so its listeners are attached in paRenderManageEditForm().
}

function paRenderManageEditForm(record) {
    const searchView = document.getElementById('paManageSearchView');
    const editView = document.getElementById('paManageEditView');

    searchView.style.display = 'none';
    editView.style.display = 'block';

    editView.innerHTML = `
        <form method="POST" class="onboard-form" id="paManageEditForm">
            <input type="hidden" name="inst_id" value="${paEscapeHtml(record.institution_id)}">
            <input type="hidden" name="admin_id" value="${paEscapeHtml(record.admin_id)}">

            <div class="form-group">
                <label for="paInstName">Institution Name</label>
                <input type="text" id="paInstName" name="inst_name" value="${paEscapeHtml(record.inst_name)}" required>
            </div>

            <div class="form-group">
                <label for="paAdminNameEdit">Institution Admin Name</label>
                <input type="text" id="paAdminNameEdit" name="admin_name" value="${paEscapeHtml(record.admin_name)}" required>
            </div>

            <div class="form-group">
                <label for="paAdminNicEdit">Institution Admin NIC / Passport No.</label>
                <input type="text" id="paAdminNicEdit" name="admin_nic" value="${paEscapeHtml(record.admin_nic)}" required>
            </div>

            <div class="form-group">
                <label for="paAdminEmailEdit">Institution Admin Gmail</label>
                <input type="email" id="paAdminEmailEdit" name="admin_email" value="${paEscapeHtml(record.admin_email)}" required>
            </div>

            <hr style="border:none;border-top:1px solid var(--border);margin:10px 0;">

            <div class="form-group">
                <label>Institution Address</label>
                <input type="text" value="${paEscapeHtml(record.address ?? 'Not set')}" disabled>
                <div class="readonly-note">Only the institution admin can change this from their dashboard.</div>
            </div>

            <div class="form-group">
                <label>Institution Phone</label>
                <input type="text" value="${paEscapeHtml(record.phone ?? 'Not set')}" disabled>
            </div>

            <div class="form-group">
                <label>Total Seats Available</label>
                <input type="text" value="${paEscapeHtml(String(record.total_seats ?? '0'))}" disabled>
            </div>

            <div class="action-buttons">
                <button type="submit" name="pa_action" value="update" class="btn-primary">Save Changes</button>
                <button type="submit" name="pa_action" value="delete" class="btn-danger" formnovalidate>Delete Institution</button>
                <a href="/platform/manage-institution" class="btn-reset" style="margin-left:auto;">Cancel / Back</a>
            </div>
        </form>
    `;

    const form = document.getElementById('paManageEditForm');
    const alertBox = document.getElementById('paManageAlert');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const clickedAction = e.submitter ? e.submitter.value : 'update';

        if (clickedAction === 'update' && !window.confirm('Are you sure you want to save these changes?')) {
            return;
        }
        if (clickedAction === 'delete' && !window.confirm('Are you sure you want to delete this institution? This action cannot be undone.')) {
            return;
        }

        paClearAlert(alertBox);
        const formData = new FormData(form);
        const buttons = form.querySelectorAll('button[type="submit"]');
        buttons.forEach((button) => { button.disabled = true; });

        try {
            const action = clickedAction === 'delete' ? 'manage_delete' : 'manage_update';
            const result = await paPost(action, formData);

            if (!result.success) {
                paShowAlert(alertBox, 'error', result.message || 'Something went wrong.');
                return;
            }

            if (action === 'manage_delete') {
                window.location.href = '/platform/manage-institution';
                return;
            }

            paShowAlert(alertBox, 'success', result.message);
            if (result.data && result.data.generated_password) {
                const box = document.createElement('div');
                box.className = 'temp-password-box';
                box.innerHTML = `
                    New temporary password: <b>${paEscapeHtml(result.data.generated_password)}</b>
                    <span class="temp-password-note">The email address was changed. Copy this now — it will not be shown again. Share it with the institution admin securely.</span>
                `;
                alertBox.appendChild(box);
            }

            if (result.data && result.data.record) {
                paRenderManageEditForm(result.data.record);
            }
        } catch (error) {
            paShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
        } finally {
            buttons.forEach((button) => { button.disabled = false; });
        }
    });
}

// ============================================================
// GLOBAL RULES
// ============================================================

function paInitGlobalRules() {
    const form = document.getElementById('paGlobalRulesForm');
    if (!form) return;

    const inputs = form.querySelectorAll('.quota-input');
    const totalVal = document.getElementById('paQuotaTotal');
    const submitBtn = document.getElementById('paQuotaSubmit');
    const alertBox = document.getElementById('paGlobalRulesAlert');

    function updateTotal() {
        let sum = 0;
        inputs.forEach((input) => {
            sum += parseInt(input.value, 10) || 0;
        });
        totalVal.textContent = `${sum}%`;
        if (sum === 100) {
            totalVal.className = 'quota-total-value ok';
            submitBtn.disabled = false;
        } else {
            totalVal.className = 'quota-total-value warn';
            submitBtn.disabled = true;
        }
    }

    paLoadGlobalRules(form, updateTotal);

    inputs.forEach((input) => {
        input.addEventListener('input', updateTotal);
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        paClearAlert(alertBox);
        submitBtn.disabled = true;

        try {
            const formData = new FormData(form);
            const result = await paPost('global_rules_save', formData);

            if (!result.success) {
                paShowAlert(alertBox, 'error', result.message || 'Could not save global rules.');
            } else {
                paShowAlert(alertBox, 'success', result.message);
            }
        } catch (error) {
            paShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
        } finally {
            updateTotal();
        }
    });
}

async function paLoadGlobalRules(form, updateTotal) {
    try {
        const result = await paGet('global_rules_get');
        if (!result.success) return;

        Object.entries(result.data).forEach(([key, value]) => {
            const input = form.querySelector(`[name="${key}"]`);
            if (input) {
                input.value = value;
            }
        });

        updateTotal();
    } catch (error) {
        console.error('Unable to load global rules:', error);
    }
}

// ============================================================
// DEDUPLICATION
// ============================================================

function paInitDeduplication() {
    const button = document.getElementById('paRunDedupBtn');
    const alertBox = document.getElementById('paDedupAlert');
    if (!button) return;

    button.addEventListener('click', async () => {
        paClearAlert(alertBox);
        button.disabled = true;
        button.textContent = 'Running...';

        try {
            const result = await paPost('run_deduplication');
            paShowAlert(alertBox, result.success ? 'success' : 'error', result.message);
        } catch (error) {
            paShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
        } finally {
            button.disabled = false;
            button.textContent = 'Run Deduplication Process';
        }
    });
}

// Application configuration is a browser draft until a publishing API exists.
function paInitConfigApplication() {
    const form = document.getElementById('paConfigApplicationForm');
    const alertBox = document.getElementById('paConfigAlert');
    const clearButton = document.getElementById('paConfigClear');
    if (!form || !alertBox || !clearButton) return;

    const key = 'sams-platform-application-draft';
    const showMessage = (type, message) => {
        alertBox.className = `form-alert ${type}`;
        alertBox.textContent = message;
        alertBox.hidden = false;
    };

    try {
        const saved = JSON.parse(localStorage.getItem(key) || 'null');
        if (saved && typeof saved === 'object') {
            for (const [name, value] of Object.entries(saved)) {
                const field = form.elements.namedItem(name);
                if (field && typeof value === 'string') field.value = value;
            }
            showMessage('success', 'Local draft restored from this browser.');
        }
    } catch (error) {
        showMessage('error', 'The saved draft could not be loaded.');
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const openDate = form.elements.namedItem('applications_open_date').value;
        const closeDate = form.elements.namedItem('applications_close_date').value;
        const lowerDob = form.elements.namedItem('cutoff_dob_lower').value;
        const upperDob = form.elements.namedItem('cutoff_dob_upper').value;
        if (openDate > closeDate) {
            showMessage('error', 'The closing date must be on or after the opening date.');
            return;
        }
        if (lowerDob > upperDob) {
            showMessage('error', 'The latest birth date must be on or after the earliest birth date.');
            return;
        }
        try {
            const draft = Object.fromEntries(new FormData(form).entries());
            localStorage.setItem(key, JSON.stringify(draft));
            showMessage('success', 'Draft saved in this browser only. It has not been published to SAMS.');
        } catch (error) {
            showMessage('error', 'Could not save the local draft in this browser.');
        }
    });

    clearButton.addEventListener('click', () => {
        try {
            localStorage.removeItem(key);
            form.reset();
            showMessage('success', 'Local draft cleared.');
        } catch (error) {
            showMessage('error', 'Could not clear the local draft in this browser.');
        }
    });
}

// Shared platform admin settings popup. The layout includes #settingsOverlay
// on every platform page, and profile changes use the existing auth API.
function initSettingsModal() {
    const overlay = document.getElementById('settingsOverlay');
    if (!overlay) return;

    const openBtn = document.getElementById('settingsNavBtn');
    const profileFooterBtn = document.getElementById('profileFooterBtn');
    const closeBtn = document.getElementById('settingsModalClose');
    const doneBtn = document.getElementById('settingsModalDone');

    const editProfileBtn = document.getElementById('settingsEditProfile');
    const cancelProfileBtn = document.getElementById('settingsCancelProfile');
    const profileView = document.getElementById('settingsProfileView');
    const profileForm = document.getElementById('settingsProfileForm');

    const roleValue = document.getElementById('settingsRoleValue');
    const nameValue = document.getElementById('settingsNameValue');
    const emailValue = document.getElementById('settingsEmailValue');
    const phoneValue = document.getElementById('settingsPhoneValue');

    const nameInput = document.getElementById('settingsName');
    const emailInput = document.getElementById('settingsEmail');
    const phoneInput = document.getElementById('settingsPhone');
    const saveProfileBtn = document.getElementById('settingsSaveProfile');
    const profileMessage = document.getElementById('settingsProfileMessage');

    const currentPasswordInput = document.getElementById('settingsCurrentPassword');
    const newPasswordInput = document.getElementById('settingsNewPassword');
    const confirmPasswordInput = document.getElementById('settingsConfirmPassword');
    const changePasswordBtn = document.getElementById('settingsChangePassword');
    const passwordMessage = document.getElementById('settingsPasswordMessage');

    function showMessage(el, text, type) {
        if (!el) return;
        el.textContent = text;
        el.className = 'settings-form-message' + (type ? ' ' + type : '');
    }

    function switchTab(name) {
        overlay.querySelectorAll('.settings-tab-btn').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.settingsTab === name);
        });
        overlay.querySelectorAll('.settings-tab-panel').forEach(panel => {
            panel.classList.toggle('active', panel.dataset.settingsPanel === name);
        });
    }

    overlay.querySelectorAll('.settings-tab-btn').forEach(btn => {
        btn.addEventListener('click', () => switchTab(btn.dataset.settingsTab));
    });

    function enterEditMode() {
        if (nameInput) nameInput.value = nameValue.textContent === '—' ? '' : nameValue.textContent;
        if (emailInput) emailInput.value = emailValue.textContent === '—' ? '' : emailValue.textContent;
        if (phoneInput) phoneInput.value = phoneValue.textContent === '—' ? '' : phoneValue.textContent;
        showMessage(profileMessage, '');
        if (profileView) profileView.style.display = 'none';
        if (profileForm) profileForm.style.display = '';
    }

    function exitEditMode() {
        if (profileView) profileView.style.display = '';
        if (profileForm) profileForm.style.display = 'none';
    }

    if (editProfileBtn) editProfileBtn.addEventListener('click', enterEditMode);
    if (cancelProfileBtn) cancelProfileBtn.addEventListener('click', exitEditMode);

    async function loadProfile() {
        const roleEl = document.querySelector('.js-admin-role');
        if (roleValue) roleValue.textContent = (roleEl && roleEl.textContent.trim()) || '—';

        try {
            const response = await fetch('/api/auth/me', { credentials: 'include' });
            const result = await response.json();
            if (result.success && result.data) {
                if (nameValue) nameValue.textContent = result.data.name || '—';
                if (emailValue) emailValue.textContent = result.data.email || '—';
                if (phoneValue) phoneValue.textContent = result.data.phone || '—';
            } else {
                showMessage(profileMessage, result.message || 'Could not load your profile.', 'error');
            }
        } catch (e) {
            showMessage(profileMessage, 'Could not load your profile.', 'error');
        }
    }

    function open(e) {
        if (e) e.preventDefault();
        showMessage(profileMessage, '');
        showMessage(passwordMessage, '');
        if (currentPasswordInput) currentPasswordInput.value = '';
        if (newPasswordInput) newPasswordInput.value = '';
        if (confirmPasswordInput) confirmPasswordInput.value = '';
        exitEditMode();
        switchTab('profile');
        loadProfile();
        overlay.classList.add('show');
    }

    function close() {
        overlay.classList.remove('show');
    }

    if (openBtn) openBtn.addEventListener('click', open);
    if (profileFooterBtn) profileFooterBtn.addEventListener('click', open);
    if (closeBtn) closeBtn.addEventListener('click', close);
    if (doneBtn) doneBtn.addEventListener('click', close);
    overlay.addEventListener('click', (e) => { if (e.target === overlay) close(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });

    if (saveProfileBtn) {
        saveProfileBtn.addEventListener('click', async () => {
            showMessage(profileMessage, '');
            const name = nameInput ? nameInput.value.trim() : '';
            if (!name) {
                showMessage(profileMessage, 'Name is required.', 'error');
                return;
            }
            saveProfileBtn.disabled = true;
            try {
                const response = await fetch('/api/auth/update-profile', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: JSON.stringify({
                        name,
                        email: emailInput ? emailInput.value.trim() : '',
                        phone: phoneInput ? phoneInput.value.trim() : '',
                    }),
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    showMessage(profileMessage, result.message || 'Could not save your profile.', 'error');
                } else {
                    if (nameValue) nameValue.textContent = name || '—';
                    if (emailValue) emailValue.textContent = (emailInput && emailInput.value.trim()) || '—';
                    if (phoneValue) phoneValue.textContent = (phoneInput && phoneInput.value.trim()) || '—';
                    document.querySelectorAll('.footer-user .name').forEach(el => { el.textContent = name; });
                    exitEditMode();
                }
            } catch (e) {
                showMessage(profileMessage, 'Could not reach the server.', 'error');
            }
            saveProfileBtn.disabled = false;
        });
    }

    if (changePasswordBtn) {
        changePasswordBtn.addEventListener('click', async () => {
            showMessage(passwordMessage, '');
            const currentPassword = currentPasswordInput ? currentPasswordInput.value : '';
            const newPassword = newPasswordInput ? newPasswordInput.value : '';
            const confirmPassword = confirmPasswordInput ? confirmPasswordInput.value : '';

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

            changePasswordBtn.disabled = true;
            try {
                const response = await fetch('/api/auth/change-password', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'include',
                    body: JSON.stringify({ currentPassword, newPassword }),
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    showMessage(passwordMessage, result.message || 'Could not change your password.', 'error');
                } else {
                    currentPasswordInput.value = '';
                    newPasswordInput.value = '';
                    confirmPasswordInput.value = '';
                    showMessage(passwordMessage, 'Password changed.', 'success');
                }
            } catch (e) {
                showMessage(passwordMessage, 'Could not reach the server.', 'error');
            }
            changePasswordBtn.disabled = false;
        });
    }

    overlay.querySelectorAll('[data-settings-toggle]').forEach(btn => {
        btn.addEventListener('click', () => {
            const isOn = btn.classList.toggle('on');
            btn.setAttribute('aria-pressed', isOn ? 'true' : 'false');
        });
    });
}

document.addEventListener('DOMContentLoaded', initSettingsModal);

// Collapses the sidebar into a hamburger-triggered off-canvas menu below the
// 768px breakpoint (see the "RESPONSIVE" block at the end of this page's
// CSS). Same interaction pattern as the applicant frontend's mobile sidebar.
document.addEventListener('DOMContentLoaded', initMobileNav);

function initMobileNav() {
    const toggleBtn = document.getElementById('sidebarToggle');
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

    sidebar.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            sidebar.classList.remove('open');
        });
    });
}

// Use the existing SAMS logout route for the shared sidebar action.
document.addEventListener('click', async (event) => {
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
});
