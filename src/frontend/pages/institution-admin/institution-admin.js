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
