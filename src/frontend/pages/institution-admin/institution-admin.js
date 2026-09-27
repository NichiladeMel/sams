/**
 * This file is UI-only: it reads/writes the DOM and talks to
 * institution-admin-controller.php over fetch().
 * Every response from the controller is JSON
 * shaped as:
 *   { "success": true|false, "data": ..., "message": "..." }
 */

const IA_CONTROLLER_URL = 'institution-admin-controller.php';

document.addEventListener('DOMContentLoaded', () => {
    iaLoadTopbar();

    const page = document.body.dataset.iaPage;

    switch (page) {
        case 'dashboard':
            iaInitDashboard();
            break;
        case 'institution-profile':
            iaInitInstitutionProfile();
            break;
        case 'intake-config':
            iaInitIntakeConfig();
            break;
        case 'board-member-onboarding':
            iaInitBoardMemberOnboarding();
            break;
        case 'board-member-management':
            iaInitBoardMemberManagement();
            break;
        case 'stage-pipeline':
            // Stage Pipeline is UI only
            break;
        case 'mis':
            iaInitMis();
            break;
    }
});

// ============================================================
// SHARED HELPERS
// ============================================================

function iaEscapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

async function iaGet(action, params = {}) {
    const query = new URLSearchParams({ action, ...params });
    const response = await fetch(`${IA_CONTROLLER_URL}?${query.toString()}`, {
        credentials: 'include',
    });
    return response.json();
}

async function iaPost(action, formData) {
    formData = formData || new FormData();
    formData.set('action', action);

    const response = await fetch(IA_CONTROLLER_URL, {
        method: 'POST',
        credentials: 'include',
        body: formData,
    });
    return response.json();
}

// Talks directly to the real /api REST endpoints (JWT-cookie auth via
// AuthMiddleware::requireRole()), same pattern as the Settings modal's calls
// to /api/auth/me — bypasses institution-admin-controller.php entirely.
async function iaApiFetch(path, options = {}) {
    const response = await fetch(`/api${path}`, {
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        ...options,
    });
    let result;
    try {
        result = await response.json();
    } catch (error) {
        result = { success: false, message: 'Unexpected server response.' };
    }
    result.__status = response.status;
    return result;
}

// Fills the sidebar footer + topbar user menu that every page shares.
async function iaLoadTopbar() {
    try {
        const result = await iaGet('whoami');
        if (!result.success) {
            return;
        }
        iaRenderAdminIdentity(result.data);
    } catch (error) {
        console.error('Unable to load institution admin identity:', error);
    }
}

function iaRenderAdminIdentity(admin) {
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

function iaShowAlert(container, type, message) {
    if (!container) return;
    container.innerHTML = '';
    const box = document.createElement('div');
    box.className = `form-alert ${type}`;
    box.textContent = message;
    container.appendChild(box);
    container.style.display = 'block';
}

function iaClearAlert(container) {
    if (!container) return;
    container.innerHTML = '';
    container.style.display = 'none';
}

// ============================================================
// DASHBOARD
// ============================================================

function iaInitDashboard() {
    iaLoadDashboard();
}

async function iaLoadDashboard() {
    try {
        const result = await iaGet('dashboard');

        if (!result.success) {
            console.error(result.message);
            return;
        }

        const data = result.data;

        const stageEl = document.getElementById('iaCurrentStage');
        const stageSubEl = document.getElementById('iaStageSubtext');
        if (stageEl) {
            stageEl.textContent = data.current_stage_label || 'Not started';
        }
        if (stageSubEl) {
            stageSubEl.textContent = data.round_label ? `Round: ${data.round_label}` : '\u00A0';
        }

        const countEl = document.getElementById('iaApplicantCount');
        if (countEl) {
            countEl.textContent = Number(data.applicant_count ?? 0).toLocaleString();
        }
    } catch (error) {
        console.error('Dashboard load error:', error);
    }
}

// ============================================================
// INSTITUTION PROFILE
// ============================================================

function iaInitInstitutionProfile() {
    // Tab switching
    const tabButtons = document.querySelectorAll('.ia-tab-btn');
    tabButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const tab = btn.dataset.tab;

            document.querySelectorAll('.ia-tab-btn').forEach((b) => b.classList.remove('active'));
            document.querySelectorAll('.ia-tab-panel').forEach((p) => p.classList.remove('active'));

            btn.classList.add('active');
            document.getElementById(tab === 'institution' ? 'iaTabPanelInstitution' : 'iaTabPanelAdmin')
                .classList.add('active');
        });
    });

    iaLoadProfile();

    // Institution edit / cancel
    const editInstBtn = document.getElementById('iaEditInstBtn');
    const cancelInstBtn = document.getElementById('iaCancelInstBtn');
    const instViewMode = document.getElementById('iaInstViewMode');
    const instEditForm = document.getElementById('iaInstEditForm');

    if (editInstBtn) {
        editInstBtn.addEventListener('click', () => {
            instViewMode.style.display = 'none';
            instEditForm.style.display = 'flex';
        });
    }
    if (cancelInstBtn) {
        cancelInstBtn.addEventListener('click', () => {
            instEditForm.style.display = 'none';
            instViewMode.style.display = 'block';
        });
    }
    if (instEditForm) {
        instEditForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const alertWrap = document.getElementById('iaProfileAlertWrap');
            iaClearAlert(alertWrap);

            try {
                const formData = new FormData(instEditForm);
                const result = await iaPost('institution_update', formData);

                if (!result.success) {
                    iaShowAlert(alertWrap, 'error', result.message || 'Could not save institution details.');
                    return;
                }

                iaRenderInstitutionView(result.data);
                instEditForm.style.display = 'none';
                instViewMode.style.display = 'block';
                iaShowAlert(alertWrap, 'success', result.message || 'Institution details updated.');
            } catch (error) {
                iaShowAlert(alertWrap, 'error', 'Could not reach the server. Please try again.');
            }
        });
    }

    // Admin edit / cancel
    const editAdminBtn = document.getElementById('iaEditAdminBtn');
    const cancelAdminBtn = document.getElementById('iaCancelAdminBtn');
    const adminViewMode = document.getElementById('iaAdminViewMode');
    const adminEditForm = document.getElementById('iaAdminEditForm');

    if (editAdminBtn) {
        editAdminBtn.addEventListener('click', () => {
            adminViewMode.style.display = 'none';
            adminEditForm.style.display = 'flex';
        });
    }
    if (cancelAdminBtn) {
        cancelAdminBtn.addEventListener('click', () => {
            adminEditForm.style.display = 'none';
            adminViewMode.style.display = 'block';
        });
    }
    if (adminEditForm) {
        adminEditForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const alertWrap = document.getElementById('iaProfileAlertWrap');
            iaClearAlert(alertWrap);

            try {
                const formData = new FormData(adminEditForm);
                const result = await iaPost('admin_update', formData);

                if (!result.success) {
                    iaShowAlert(alertWrap, 'error', result.message || 'Could not save admin details.');
                    return;
                }

                iaRenderAdminView(result.data);
                adminEditForm.style.display = 'none';
                adminViewMode.style.display = 'block';
                iaShowAlert(alertWrap, 'success', result.message || 'Admin details updated.');

                if (result.data && result.data.generated_password) {
                    const box = document.createElement('div');
                    box.className = 'temp-password-box';
                    box.innerHTML = `
                        New temporary password: <b>${iaEscapeHtml(result.data.generated_password)}</b>
                        <span class="temp-password-note">Your email address was changed. Copy this now — it will not be shown again.</span>
                    `;
                    alertWrap.appendChild(box);
                }
            } catch (error) {
                iaShowAlert(alertWrap, 'error', 'Could not reach the server. Please try again.');
            }
        });
    }
}

async function iaLoadProfile() {
    try {
        const result = await iaGet('profile_get');
        if (!result.success) {
            console.error(result.message);
            return;
        }

        iaRenderInstitutionView(result.data.institution);
        iaRenderAdminView(result.data.admin);
    } catch (error) {
        console.error('Profile load error:', error);
    }
}

// Fields considered "required" for a complete institution profile.
const IA_INSTITUTION_REQUIRED_FIELDS = ['email', 'address', 'phone', 'armed_forces_seats'];
const IA_ADMIN_REQUIRED_FIELDS = ['nic', 'email', 'phone'];

function iaSetViewValue(elId, value, isEmptyAllowed) {
    const el = document.getElementById(elId);
    if (!el) return;
    const hasValue = value !== null && value !== undefined && String(value).trim() !== '';
    if (hasValue) {
        el.textContent = value;
        el.classList.remove('empty');
    } else {
        el.textContent = 'Not provided';
        el.classList.add('empty');
    }
}

function iaRenderInstitutionView(inst) {
    if (!inst) return;

    iaSetViewValue('iaViewInstName', inst.name);
    iaSetViewValue('iaViewInstEmail', inst.email);
    iaSetViewValue('iaViewInstAddress', inst.address);
    iaSetViewValue('iaViewInstPhone', inst.phone);
    iaSetViewValue('iaViewInstSeats', inst.total_seats);
    iaSetViewValue('iaViewInstArmedForces', inst.armed_forces_seats);

    // Populate the edit form too so it opens pre-filled
    const setInput = (id, value) => {
        const el = document.getElementById(id);
        if (el) el.value = value ?? '';
    };
    setInput('iaEditInstName', inst.name);
    setInput('iaEditInstEmail', inst.email);
    setInput('iaEditInstAddress', inst.address);
    setInput('iaEditInstPhone', inst.phone);
    setInput('iaEditInstSeats', inst.total_seats);
    setInput('iaEditInstArmedForces', inst.armed_forces_seats);

    // Missing-field red error icons
    const missing = IA_INSTITUTION_REQUIRED_FIELDS.filter((f) => {
        const v = inst[f];
        return v === null || v === undefined || String(v).trim() === '';
    });

    const iconMap = {
        email: 'iaErrIconEmail',
        address: 'iaErrIconAddress',
        phone: 'iaErrIconPhone',
        armed_forces_seats: 'iaErrIconArmedForces',
    };
    Object.entries(iconMap).forEach(([field, iconId]) => {
        const icon = document.getElementById(iconId);
        if (icon) icon.classList.toggle('show', missing.includes(field));
    });

    const warnDot = document.getElementById('iaInstWarnDot');
    const tabBtn = document.getElementById('iaTabBtnInstitution');
    if (warnDot && tabBtn) {
        tabBtn.classList.toggle('has-warning', missing.length > 0);
    }

    iaUpdateProfileBanner();
}

function iaRenderAdminView(admin) {
    if (!admin) return;

    iaSetViewValue('iaViewAdminName', admin.name);
    iaSetViewValue('iaViewAdminNic', admin.nic);
    iaSetViewValue('iaViewAdminEmail', admin.email);
    iaSetViewValue('iaViewAdminPhone', admin.phone);

    const setInput = (id, value) => {
        const el = document.getElementById(id);
        if (el) el.value = value ?? '';
    };
    setInput('iaEditAdminNameDisabled', admin.name);
    setInput('iaEditAdminNicDisabled', admin.nic);
    setInput('iaEditAdminEmail', admin.email);
    setInput('iaEditAdminPhone', admin.phone);

    const missing = IA_ADMIN_REQUIRED_FIELDS.filter((f) => {
        const v = admin[f];
        return v === null || v === undefined || String(v).trim() === '';
    });

    const iconMap = {
        nic: 'iaErrIconAdminNic',
        email: 'iaErrIconAdminEmail',
        phone: 'iaErrIconAdminPhone',
    };
    Object.entries(iconMap).forEach(([field, iconId]) => {
        const icon = document.getElementById(iconId);
        if (icon) icon.classList.toggle('show', missing.includes(field));
    });

    const tabBtn = document.getElementById('iaTabBtnAdmin');
    if (tabBtn) {
        tabBtn.classList.toggle('has-warning', missing.length > 0);
    }

    iaUpdateProfileBanner();
}

function iaUpdateProfileBanner() {
    const alertWrap = document.getElementById('iaProfileAlertWrap');
    if (!alertWrap) return;

    const instWarn = document.getElementById('iaTabBtnInstitution')?.classList.contains('has-warning');
    const adminWarn = document.getElementById('iaTabBtnAdmin')?.classList.contains('has-warning');

    // Don't clobber a just-shown save success/error message.
    if (alertWrap.dataset.savedMessageShown === 'true') return;

    if (instWarn || adminWarn) {
        alertWrap.innerHTML = `
            <div class="ia-profile-alert-banner">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                Some profile details are incomplete. Fields marked with a red icon still need to be filled in.
            </div>
        `;
    } else {
        alertWrap.innerHTML = '';
    }
}

// ============================================================
// INTAKE CONFIG
// ============================================================

function iaInitIntakeConfig() {
    iaLoadIntakeConfig();

    const seatsForm = document.getElementById('iaSeatsForm');
    if (seatsForm) {
        seatsForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const alertBox = document.getElementById('iaSeatsAlert');
            iaClearAlert(alertBox);

            try {
                const formData = new FormData(seatsForm);
                const result = await iaPost('seats_update', formData);

                if (!result.success) {
                    iaShowAlert(alertBox, 'error', result.message || 'Could not update seats.');
                    return;
                }

                document.getElementById('iaTotalSeats').value = result.data.total_seats;
                iaShowAlert(alertBox, 'success', result.message);
            } catch (error) {
                iaShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
            }
        });
    }

    const quotaIds = ['quota_b', 'quota_c', 'quota_i', 'quota_h', 'quota_o'];
    const quotaTotalDisplay = document.getElementById('quotaTotalDisplay');
    const quotaSubmitBtn = document.getElementById('quotaSubmitBtn');

    function recalcQuota() {
        let total = 0;
        quotaIds.forEach((id) => {
            const el = document.getElementById(id);
            const raw = el.value.trim();
            let val = raw === '' ? 0 : parseFloat(raw);
            if (isNaN(val) || val < 0) val = 0;
            total += val;
        });

        total = Math.round(total * 100) / 100;
        quotaTotalDisplay.textContent = total.toFixed(2) + '%';

        const isExactly100 = Math.abs(total - 100) < 0.01;
        quotaTotalDisplay.classList.toggle('ok', isExactly100);
        quotaTotalDisplay.classList.toggle('warn', !isExactly100);
        quotaSubmitBtn.disabled = !isExactly100;
    }

    quotaIds.forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('input', recalcQuota);
    });

    const quotasForm = document.getElementById('iaQuotasForm');
    if (quotasForm) {
        quotasForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const alertBox = document.getElementById('iaQuotasAlert');
            iaClearAlert(alertBox);

            try {
                const formData = new FormData(quotasForm);
                const result = await iaPost('quotas_update', formData);

                if (!result.success) {
                    iaShowAlert(alertBox, 'error', result.message || 'Could not update quotas.');
                    return;
                }

                iaShowAlert(alertBox, 'success', result.message);
            } catch (error) {
                iaShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
            } finally {
                recalcQuota();
            }
        });
    }

    // Expose recalc for the initial load fill-in below
    window.__iaRecalcQuota = recalcQuota;
}

async function iaLoadIntakeConfig() {
    try {
        const result = await iaGet('intake_config_get');
        if (!result.success) {
            console.error(result.message);
            return;
        }

        const data = result.data;
        document.getElementById('iaTotalClasses').value = data.total_classes;
        document.getElementById('iaTotalSeats').value = data.total_seats;

        document.getElementById('quota_b').value = data.quotas.b;
        document.getElementById('quota_c').value = data.quotas.c;
        document.getElementById('quota_i').value = data.quotas.i;
        document.getElementById('quota_h').value = data.quotas.h;
        document.getElementById('quota_o').value = data.quotas.o;

        if (window.__iaRecalcQuota) window.__iaRecalcQuota();
    } catch (error) {
        console.error('Intake config load error:', error);
    }
}

// ============================================================
// BOARD MEMBER ONBOARDING
// ============================================================

function iaInitBoardMemberOnboarding() {
    const form = document.getElementById('iaOnboardForm');
    const formView = document.getElementById('iaOnboardFormView');
    const successView = document.getElementById('iaOnboardSuccessView');
    const alertBox = document.getElementById('iaOnboardAlert');
    const anotherBtn = document.getElementById('iaOnboardAnotherBtn');

    if (form) {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            iaClearAlert(alertBox);

            const submitButton = form.querySelector('button[type="submit"]');
            submitButton.disabled = true;

            try {
                const formData = new FormData(form);
                const result = await iaPost('onboard_board_member', formData);

                if (!result.success) {
                    iaShowAlert(alertBox, 'error', result.message || 'Something went wrong.');
                    submitButton.disabled = false;
                    return;
                }

                iaShowAlert(alertBox, 'success', result.message);

                if (result.data && result.data.generated_password) {
                    const box = document.createElement('div');
                    box.className = 'temp-password-box';
                    box.innerHTML = `
                        Temporary password: <b>${iaEscapeHtml(result.data.generated_password)}</b>
                        <span class="temp-password-note">Copy this now — it will not be shown again. Share it with the board member securely.</span>
                    `;
                    alertBox.appendChild(box);
                }

                formView.style.display = 'none';
                successView.style.display = 'block';
            } catch (error) {
                iaShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
                submitButton.disabled = false;
            }
        });
    }

    if (anotherBtn) {
        anotherBtn.addEventListener('click', () => {
            form.reset();
            successView.style.display = 'none';
            formView.style.display = 'block';
            iaClearAlert(alertBox);
        });
    }
}

// ============================================================
// BOARD MEMBER MANAGEMENT
// ============================================================

function iaInitBoardMemberManagement() {
    const searchForm = document.getElementById('iaManageSearchForm');
    const alertBox = document.getElementById('iaManageAlert');

    if (searchForm) {
        searchForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            iaClearAlert(alertBox);

            const submitButton = searchForm.querySelector('button[type="submit"]');
            submitButton.disabled = true;

            try {
                const formData = new FormData(searchForm);
                const result = await iaPost('manage_search', formData);

                if (!result.success) {
                    iaShowAlert(alertBox, 'error', result.message || 'No match found.');
                    submitButton.disabled = false;
                    return;
                }

                iaRenderManageEditForm(result.data);
                submitButton.disabled = false;
            } catch (error) {
                iaShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
                submitButton.disabled = false;
            }
        });
    }
}

function iaRenderManageEditForm(record) {
    const searchView = document.getElementById('iaManageSearchView');
    const editView = document.getElementById('iaManageEditView');

    searchView.style.display = 'none';
    editView.style.display = 'block';

    editView.innerHTML = `
        <form class="onboard-form" id="iaManageEditForm">
            <input type="hidden" name="member_id" value="${iaEscapeHtml(record.member_id)}">

            <div class="form-group">
                <label>Board Member Name</label>
                <input type="text" value="${iaEscapeHtml(record.member_name)}" disabled>
                <div class="readonly-note">Name cannot be changed here.</div>
            </div>

            <div class="form-group">
                <label>Board Member NIC / Passport No.</label>
                <input type="text" value="${iaEscapeHtml(record.member_nic)}" disabled>
                <div class="readonly-note">NIC cannot be changed here.</div>
            </div>

            <div class="form-group">
                <label for="member_email">Board Member Gmail</label>
                <input type="email" id="member_email" name="member_email" value="${iaEscapeHtml(record.member_email)}" required>
            </div>

            <div class="form-group">
                <label>Role</label>
                <input type="text" value="Board Member" disabled>
                <div class="readonly-note">Role is fixed for all board accounts.</div>
            </div>

            <div class="action-buttons">
                <button type="submit" name="ia_action" value="update" class="btn-primary">Save Changes</button>
                <button type="submit" name="ia_action" value="delete" class="btn-danger">Delete Board Member</button>
                <button type="button" class="btn-reset" id="iaManageCancelBtn" style="margin-left:auto;">Cancel / Back</button>
            </div>
        </form>
    `;

    const form = document.getElementById('iaManageEditForm');
    const alertBox = document.getElementById('iaManageAlert');
    const cancelBtn = document.getElementById('iaManageCancelBtn');

    if (cancelBtn) {
        cancelBtn.addEventListener('click', () => {
            editView.style.display = 'none';
            editView.innerHTML = '';
            document.getElementById('iaManageSearchView').style.display = 'block';
            iaClearAlert(alertBox);
        });
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const clickedAction = e.submitter ? e.submitter.value : 'update';

        if (clickedAction === 'update' && !window.confirm('Are you sure you want to save these changes?')) {
            return;
        }
        if (clickedAction === 'delete' && !window.confirm('Are you sure you want to delete this board member? This action cannot be undone.')) {
            return;
        }

        iaClearAlert(alertBox);

        try {
            const formData = new FormData(form);
            const action = clickedAction === 'delete' ? 'manage_delete' : 'manage_update';
            const result = await iaPost(action, formData);

            if (!result.success) {
                iaShowAlert(alertBox, 'error', result.message || 'Something went wrong.');
                return;
            }

            if (action === 'manage_delete') {
                editView.style.display = 'none';
                editView.innerHTML = '';
                document.getElementById('iaManageSearchView').style.display = 'block';
                iaShowAlert(alertBox, 'success', result.message);
                return;
            }

            iaShowAlert(alertBox, 'success', result.message);
            if (result.data && result.data.generated_password) {
                const box = document.createElement('div');
                box.className = 'temp-password-box';
                box.innerHTML = `
                    New temporary password: <b>${iaEscapeHtml(result.data.generated_password)}</b>
                    <span class="temp-password-note">The email address was changed. Copy this now — it will not be shown again. Share it with the board member securely.</span>
                `;
                alertBox.appendChild(box);
            }

            if (result.data && result.data.record) {
                iaRenderManageEditForm(result.data.record);
            }
        } catch (error) {
            iaShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
        }
    });
}

// ============================================================
// MIS INTEGRATION
// ============================================================

function iaInitMis() {
    iaLoadApiKeys();
    iaLoadWebhook();
    iaInitDeleteKeyModal();

    const generateBtn = document.getElementById('iaGenerateKeyBtn');
    if (generateBtn) {
        generateBtn.addEventListener('click', iaGenerateApiKey);
    }

    const viewMode = document.getElementById('iaWebhookViewMode');
    const form = document.getElementById('iaWebhookForm');
    const urlInput = document.getElementById('iaWebhookUrlInput');
    const configureBtn = document.getElementById('iaConfigureWebhookBtn');
    const editBtn = document.getElementById('iaEditWebhookBtn');
    const cancelBtn = document.getElementById('iaCancelWebhookBtn');
    const deactivateBtn = document.getElementById('iaDeactivateWebhookBtn');

    function openForm(prefillUrl, mode) {
        viewMode.style.display = 'none';
        form.style.display = 'flex';
        form.dataset.mode = mode; // 'create' (configure/re-provision) or 'update'
        urlInput.value = prefillUrl || '';
    }

    function closeForm() {
        form.style.display = 'none';
        viewMode.style.display = 'block';
    }

    if (configureBtn) {
        configureBtn.addEventListener('click', () => {
            // Also used to reactivate a deactivated webhook (create()
            // re-provisions the existing row) — prefill with its current URL
            // instead of blanking it, same as editBtn does.
            const current = document.getElementById('iaWebhookUrlView').textContent;
            openForm(current === 'Not configured' ? '' : current, 'create');
        });
    }
    if (editBtn) {
        editBtn.addEventListener('click', () => {
            const current = document.getElementById('iaWebhookUrlView').textContent;
            openForm(current === 'Not configured' ? '' : current, 'update');
        });
    }
    if (cancelBtn) {
        cancelBtn.addEventListener('click', closeForm);
    }

    if (form) {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const alertBox = document.getElementById('iaWebhookAlert');
            iaClearAlert(alertBox);

            const mode = form.dataset.mode || 'create';
            const endpoint = mode === 'update' ? '/webhook-config/update' : '/webhook-config/create';

            try {
                const result = await iaApiFetch(endpoint, {
                    method: 'POST',
                    body: JSON.stringify({ webhook_url: urlInput.value.trim() }),
                });

                if (!result.success) {
                    iaShowAlert(alertBox, 'error', result.message || 'Could not save webhook.');
                    return;
                }

                closeForm();
                iaShowAlert(alertBox, 'success', result.message);
                iaLoadWebhook();
            } catch (error) {
                iaShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
            }
        });
    }

    if (deactivateBtn) {
        deactivateBtn.addEventListener('click', async () => {
            if (!window.confirm('Deactivate this webhook? Notifications will stop until it is reconfigured.')) {
                return;
            }
            const alertBox = document.getElementById('iaWebhookAlert');
            iaClearAlert(alertBox);
            try {
                const result = await iaApiFetch('/webhook-config/deactivate', { method: 'POST' });
                if (!result.success) {
                    iaShowAlert(alertBox, 'error', result.message || 'Could not deactivate webhook.');
                    return;
                }
                // No success banner here — the row's red tint + "Deactivated"
                // status badge (iaRenderWebhook) already communicate this.
                iaLoadWebhook();
            } catch (error) {
                iaShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
            }
        });
    }
}

// ---------- API Keys ----------

async function iaLoadApiKeys() {
    try {
        const result = await iaApiFetch('/mis-consumer/list');
        if (!result.success) {
            console.error(result.message);
            return;
        }
        iaRenderApiKeys(result.data);
    } catch (error) {
        console.error('API key list load error:', error);
    }
}

function iaRenderApiKeys(keys) {
    const tbody = document.getElementById('iaApiKeysTableBody');
    const empty = document.getElementById('iaApiKeysEmpty');
    if (!tbody) return;

    tbody.innerHTML = '';

    if (!keys || keys.length === 0) {
        empty.style.display = 'block';
        return;
    }
    empty.style.display = 'none';

    keys.forEach((key) => {
        const tr = document.createElement('tr');
        tr.dataset.misId = key.mis_id;
        const statusClass = key.is_active ? 'active' : 'inactive';
        const statusLabel = key.is_active ? 'Active' : 'Revoked';
        const lastUsed = key.last_used_at ? key.last_used_at : 'Never';

        const actionsCell = key.is_active
            ? `<button type="button" class="btn-danger btn-small" data-revoke-id="${key.mis_id}">Revoke</button>`
            : `<div class="action-buttons" style="margin-top:0;">
                   <button type="button" class="btn-primary btn-small" data-reactivate-id="${key.mis_id}">Reactivate</button>
                   <button type="button" class="btn-danger btn-small" data-delete-id="${key.mis_id}">Delete Forever</button>
               </div>`;

        tr.innerHTML = `
            <td><span class="key-prefix">${iaEscapeHtml(key.key_prefix)}&hellip;</span></td>
            <td><span class="status-badge ${statusClass}">${statusLabel}</span></td>
            <td>${iaEscapeHtml(key.created_at)}</td>
            <td>${iaEscapeHtml(lastUsed)}</td>
            <td>${actionsCell}</td>
        `;
        tbody.appendChild(tr);
    });

    tbody.querySelectorAll('[data-revoke-id]').forEach((btn) => {
        btn.addEventListener('click', () => iaRevokeApiKey(Number(btn.dataset.revokeId)));
    });
    tbody.querySelectorAll('[data-reactivate-id]').forEach((btn) => {
        btn.addEventListener('click', () => iaReactivateApiKey(Number(btn.dataset.reactivateId)));
    });
    tbody.querySelectorAll('[data-delete-id]').forEach((btn) => {
        btn.addEventListener('click', () => iaOpenDeleteKeyModal(Number(btn.dataset.deleteId)));
    });
}

async function iaGenerateApiKey() {
    const alertBox = document.getElementById('iaMisKeyAlert');
    const revealBox = document.getElementById('iaNewKeyReveal');
    iaClearAlert(alertBox);
    revealBox.style.display = 'none';
    revealBox.innerHTML = '';

    try {
        const result = await iaApiFetch('/mis-consumer/create', { method: 'POST', body: JSON.stringify({}) });

        if (!result.success) {
            iaShowAlert(alertBox, 'error', result.message || 'Could not generate a key.');
            return;
        }

        revealBox.className = 'new-key-box';
        revealBox.innerHTML = `
            New API key generated. Copy it now — it will not be shown again.
            <span class="new-key-value">${iaEscapeHtml(result.data.api_key)}</span>
        `;
        revealBox.style.display = 'block';

        iaLoadApiKeys();
    } catch (error) {
        iaShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
    }
}

async function iaRevokeApiKey(misId) {
    if (!window.confirm('Revoke this API key? The MIS system using it will stop being able to authenticate until it is reactivated.')) {
        return;
    }

    const alertBox = document.getElementById('iaMisKeyAlert');
    iaClearAlert(alertBox);

    try {
        const result = await iaApiFetch('/mis-consumer/revoke', {
            method: 'POST',
            body: JSON.stringify({ mis_id: misId }),
        });

        if (!result.success) {
            iaShowAlert(alertBox, 'error', result.message || 'Could not revoke key.');
            return;
        }

        iaLoadApiKeys();
    } catch (error) {
        iaShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
    }
}

async function iaReactivateApiKey(misId) {
    const alertBox = document.getElementById('iaMisKeyAlert');
    iaClearAlert(alertBox);

    try {
        const result = await iaApiFetch('/mis-consumer/reactivate', {
            method: 'POST',
            body: JSON.stringify({ mis_id: misId }),
        });

        if (!result.success) {
            iaShowAlert(alertBox, 'error', result.message || 'Could not reactivate key.');
            return;
        }

        iaLoadApiKeys();
    } catch (error) {
        iaShowAlert(alertBox, 'error', 'Could not reach the server. Please try again.');
    }
}

// Which key the delete-confirmation modal is currently acting on. Set when a
// row's "Delete Forever" button opens the modal, read when its own confirm
// button is clicked — the modal has no other way to know which key it's for.
let iaDeleteKeyTargetId = null;

// One-time wiring for the modal's open/close plumbing (Cancel, the × button,
// clicking the overlay, Escape) — same structure as initSettingsModal().
function iaInitDeleteKeyModal() {
    const overlay = document.getElementById('deleteKeyOverlay');
    if (!overlay) return;

    const closeBtn = document.getElementById('deleteKeyModalClose');
    const cancelBtn = document.getElementById('deleteKeyCancelBtn');
    const confirmBtn = document.getElementById('deleteKeyConfirmBtn');
    const passwordInput = document.getElementById('deleteKeyPasswordInput');
    const messageEl = document.getElementById('deleteKeyModalMessage');

    function close() {
        overlay.classList.remove('show');
        iaDeleteKeyTargetId = null;
    }

    if (closeBtn) closeBtn.addEventListener('click', close);
    if (cancelBtn) cancelBtn.addEventListener('click', close);
    overlay.addEventListener('click', (e) => { if (e.target === overlay) close(); });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && overlay.classList.contains('show')) close();
    });

    if (confirmBtn) {
        confirmBtn.addEventListener('click', async () => {
            const password = passwordInput.value;
            messageEl.textContent = '';
            messageEl.className = 'settings-form-message';

            if (!password) {
                messageEl.textContent = 'Enter your password to confirm.';
                messageEl.classList.add('error');
                return;
            }

            confirmBtn.disabled = true;
            const success = await iaDeleteApiKeyForever(iaDeleteKeyTargetId, password, messageEl);
            confirmBtn.disabled = false;

            if (success) {
                close();
                iaLoadApiKeys();
            }
        });
    }
}

function iaOpenDeleteKeyModal(misId) {
    const overlay = document.getElementById('deleteKeyOverlay');
    const passwordInput = document.getElementById('deleteKeyPasswordInput');
    const messageEl = document.getElementById('deleteKeyModalMessage');
    if (!overlay) return;

    iaDeleteKeyTargetId = misId;
    if (passwordInput) passwordInput.value = '';
    if (messageEl) { messageEl.textContent = ''; messageEl.className = 'settings-form-message'; }

    overlay.classList.add('show');
    if (passwordInput) passwordInput.focus();
}

// Returns true on success so the caller (the modal's confirm handler) knows
// whether to close the modal or leave it open for the admin to retry.
async function iaDeleteApiKeyForever(misId, password, messageEl) {
    try {
        const result = await iaApiFetch('/mis-consumer/delete', {
            method: 'POST',
            body: JSON.stringify({ mis_id: misId, password }),
        });

        if (!result.success) {
            messageEl.textContent = result.message || 'Could not delete key.';
            messageEl.classList.add('error');
            return false;
        }

        const alertBox = document.getElementById('iaMisKeyAlert');
        iaShowAlert(alertBox, 'success', result.message);
        return true;
    } catch (error) {
        messageEl.textContent = 'Could not reach the server. Please try again.';
        messageEl.classList.add('error');
        return false;
    }
}

// ---------- Webhook Configuration ----------

async function iaLoadWebhook() {
    try {
        const result = await iaApiFetch('/webhook-config/view');

        if (result.__status === 404) {
            iaRenderWebhook(null);
            iaRenderDeliveryLog([]);
            return;
        }
        if (!result.success) {
            console.error(result.message);
            return;
        }

        iaRenderWebhook(result.data);
        iaRenderDeliveryLog(result.data.delivery_log || []);
    } catch (error) {
        console.error('Webhook load error:', error);
    }
}

function iaRenderWebhook(config) {
    const panel = document.getElementById('iaWebhookPanel');
    const urlView = document.getElementById('iaWebhookUrlView');
    const statusView = document.getElementById('iaWebhookStatusView');
    const configureBtn = document.getElementById('iaConfigureWebhookBtn');
    const editBtn = document.getElementById('iaEditWebhookBtn');
    const deactivateBtn = document.getElementById('iaDeactivateWebhookBtn');
    if (!urlView) return;

    if (!config) {
        panel.classList.remove('is-inactive');
        urlView.textContent = 'Not configured';
        urlView.classList.add('empty');
        statusView.innerHTML = '<span class="status-badge inactive">Not configured</span>';
        configureBtn.style.display = 'inline-block';
        editBtn.style.display = 'none';
        deactivateBtn.style.display = 'none';
        return;
    }

    // The URL is shown either way — it's not a secret like the API key (the
    // admin typed it in themselves), and the card's red tint + "Deactivated"
    // badge already make the state obvious without needing to hide it too.
    urlView.textContent = config.webhook_url;
    urlView.classList.remove('empty');

    if (config.is_active) {
        panel.classList.remove('is-inactive');
        statusView.innerHTML = '<span class="status-badge active">Active</span>';
        configureBtn.style.display = 'none';
        editBtn.style.display = 'inline-block';
        deactivateBtn.style.display = 'inline-block';
    } else {
        // There's no separate "reactivate" endpoint — hitting create() again
        // re-provisions this same row (see
        // webhookConfigController::reviveIfInactive()), so the only action
        // offered here is "Configure Webhook" again.
        panel.classList.add('is-inactive');
        statusView.innerHTML = '<span class="status-badge inactive">Deactivated</span>';
        configureBtn.style.display = 'inline-block';
        editBtn.style.display = 'none';
        deactivateBtn.style.display = 'none';
    }
}

function iaRenderDeliveryLog(entries) {
    const tbody = document.getElementById('iaDeliveryLogTableBody');
    const empty = document.getElementById('iaDeliveryLogEmpty');
    if (!tbody) return;

    tbody.innerHTML = '';

    if (!entries || entries.length === 0) {
        empty.style.display = 'block';
        return;
    }
    empty.style.display = 'none';

    entries.forEach((entry) => {
        const tr = document.createElement('tr');
        const resultClass = entry.success ? 'success' : 'fail';
        const resultLabel = entry.success ? 'Success' : 'Failed';

        tr.innerHTML = `
            <td>${iaEscapeHtml(entry.attempted_at)}</td>
            <td><span class="status-badge ${resultClass}">${resultLabel}</span></td>
            <td>${iaEscapeHtml(entry.response_code ?? '')} ${iaEscapeHtml(entry.response_message ?? '')}</td>
        `;
        tbody.appendChild(tr);
    });
}

// Shared "Settings" popup — same design and behavior across the board,
// institution-admin and platform-admin frontends (see settings-modal.css and
// the matching #settingsOverlay markup on every page). Reads whatever
// name/role text the page's own topbar is already showing, so it needs no
// user-lookup of its own.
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
