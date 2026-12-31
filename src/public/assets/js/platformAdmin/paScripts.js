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
    if (!form) return;

    const alertBox = document.getElementById('paOnboardAlert');
    const confirmation = document.getElementById('paOnboardConfirm');
    const institutionName = document.getElementById('paOnboardConfirmName');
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

        try {
            const result = await paPost('onboard_institution', new FormData(form));
            if (!result.success) {
                paShowAlert(alertBox, 'error', result.message || 'Something went wrong.');
                return;
            }

            form.reset();
            paShowAlert(alertBox, 'success', result.message);
        } catch (error) {
            paShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
        } finally {
            submitButton.disabled = false;
        }
    });
}

// ============================================================
// MANAGE INSTITUTIONS
// ============================================================

function paInitManageInstitution() {
    const searchForm = document.getElementById('paManageSearchForm');
    if (!searchForm) return;

    const searchView = document.getElementById('paManageSearchView');
    const editView = document.getElementById('paManageEditView');
    const editForm = document.getElementById('paManageEditForm');
    const alertBox = document.getElementById('paManageAlert');
    const confirmation = document.getElementById('paManageConfirm');
    const confirmTitle = document.getElementById('paManageConfirmTitle');
    const confirmDetails = document.getElementById('paManageConfirmDetails');
    const confirmButton = document.getElementById('paManageConfirmButton');
    const searchButton = searchForm.querySelector('button[type="submit"]');
    const editButtons = editForm.querySelectorAll('button');

    let record;
    let pendingAction;
    let pendingData;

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
        try {
            const result = await paPost('manage_search', new FormData(searchForm));
            if (!result.success) {
                paShowAlert(alertBox, 'error', result.message || 'No match found.');
                return;
            }

            showRecord(result.data);
            editForm.elements.inst_name.focus();
        } catch (error) {
            paShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
        } finally {
            searchButton.disabled = false;
        }
    });

    document.getElementById('paManageBack').addEventListener('click', () => {
        paClearAlert(alertBox);
        showSearch();
    });

    editForm.addEventListener('submit', (event) => {
        event.preventDefault();
        if (!record || pendingAction || confirmation.open) return;

        const deleting = event.submitter?.value === 'delete';
        pendingAction = deleting ? 'manage_delete' : 'manage_update';
        pendingData = new FormData(editForm);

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
        try {
            if (confirmation.returnValue !== 'confirm') return;

            paClearAlert(alertBox);
            editButtons.forEach((button) => { button.disabled = true; });
            const result = await paPost(pendingAction, pendingData);
            if (!result.success) {
                paShowAlert(alertBox, 'error', result.message || 'Something went wrong.');
                return;
            }

            if (pendingAction === 'manage_delete') {
                showSearch();
            } else {
                showRecord(result.data.record);
            }
            paShowAlert(alertBox, 'success', result.message);

            alertBox.scrollIntoView({ block: 'nearest' });
        } catch (error) {
            paShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
        } finally {
            pendingAction = null;
            pendingData = null;
            editButtons.forEach((button) => { button.disabled = false; });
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