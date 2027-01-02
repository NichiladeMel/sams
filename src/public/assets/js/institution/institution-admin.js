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
            iaInitReligiousQuotas();
            iaInitDistanceFields();
            break;
        case 'board-member-onboarding':
            iaInitBoardMemberOnboarding();
            break;
        case 'board-member-management':
            iaInitBoardMemberManagement();
            break;
       case 'stage-pipeline':
            iaInitStagePipeline();
            break;
        case 'interview-scheduling':
            iaLoadInterviewPanels();
            break;  
        case 'list-generation':
            iaLoadListSeatCapacity();
            iaLoadListDrafts();
            iaInitCreateListDraft();
            iaInitRankingPreview();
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
        const response = await fetch('/api/auth/me', {
            credentials: 'same-origin',
            cache: 'no-store',
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            return;
        }

        iaRenderAdminIdentity({
            ...result.data,
            role_label: 'Institution Admin',
        });
    } catch (error) {
        console.error('Unable to load admin identity:', error);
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
    const stage = document.getElementById('iaCurrentStage');
    const subtitle = document.getElementById('iaStageSubtext');
    if (!stage || !subtitle) return;

    const labels = {
        intake_config: 'Intake Config',
        applications_open: 'Applications Open',
        verification: 'Verification',
        interviews: 'Interviews',
        list_generation: 'List Generation',
        enrollment: 'Enrollment',
    };

    try {
        const result = await iaApiFetch('/institution/stage-pipeline', {
            cache: 'no-store',
        });

        if (!result.success) {
            throw new Error(result.message || 'Could not load the current stage.');
        }

        const round = result.data.round;
        stage.textContent = round
            ? (labels[round.pipeline_stage] ?? 'No stage selected')
            : 'No active admission round';
        subtitle.textContent = round ? `Admission round ${round.admission_round_id}` : '';
       const track = document.getElementById('iaDashboardPipelineTrack');

            if (track && round) {
                const currentIndex = Object.keys(labels).indexOf(round.pipeline_stage);

                track.querySelectorAll('.ia-pipeline-step').forEach((step, index) => {
                    const done = index < currentIndex;
                    const current = index === currentIndex;

                    step.classList.toggle('done', done);
                    step.classList.toggle('current', current);
                    step.querySelector('.ia-pipeline-dot').textContent = done ? '✓' : String(index + 1);

                    if (current) {
                        step.setAttribute('aria-current', 'step');
                    } else {
                        step.removeAttribute('aria-current');
                    }
                });

                track.querySelectorAll('.ia-pipeline-connector').forEach((connector, index) => {
                    connector.classList.toggle('done', index < currentIndex);
                });

                track.hidden = false;
            }

    } catch (error) {
        stage.textContent = 'Stage unavailable';
        subtitle.textContent = error.message;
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
    const pinSchoolBtn = document.getElementById('iaPinSchoolBtn');
    if (pinSchoolBtn && window.SamsDistanceMap) {
        pinSchoolBtn.addEventListener('click', () => {
            const latInput = document.getElementById('iaEditInstLat');
            const lngInput = document.getElementById('iaEditInstLng');
            const addressText = document.getElementById('iaEditInstAddress')?.value || '';
            window.SamsDistanceMap.openPicker({
                initialLat: latInput.value ? Number(latInput.value) : null,
                initialLng: lngInput.value ? Number(lngInput.value) : null,
                addressText,
                onConfirm: (lat, lng) => {
                    latInput.value = lat;
                    lngInput.value = lng;
                    const summary = document.getElementById('iaInstLocationSummary');
                    if (summary) summary.textContent = `Pinned at ${lat.toFixed(5)}, ${lng.toFixed(5)}`;
                },
            });
        });
    }

    if (instEditForm) {
        instEditForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const alertWrap = document.getElementById('iaProfileAlertWrap');
            iaClearAlert(alertWrap);

            try {
                const formData = new FormData(instEditForm);
                const response = await fetch('/api/institution/profile', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        name: formData.get('name'),
                        email: formData.get('email'),
                        address: formData.get('address'),
                        phone: formData.get('phone'),
                        total_seats: formData.get('total_seats'),
                        armed_forces_seats: formData.get('armed_forces_seats'),
                        lat: formData.get('lat'),
                        lng: formData.get('lng'),
                    }),
                });

                const result = await response.json();

                if (!result.success && result.errors) {
                    const details = Object.values(result.errors).join(' ');
                    result.message = [result.message, details].filter(Boolean).join(' ');
                }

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

                    const response = await fetch('/api/auth/update-profile', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            name: document.getElementById('iaEditAdminNameDisabled').value,
                            email: formData.get('email'),
                            phone: formData.get('phone'),
                        }),
                    });

                    const result = await response.json();

                    if (!result.success && result.errors) {
                        result.message = [
                            result.message,
                            ...Object.values(result.errors),
                        ].filter(Boolean).join(' ');
                    }

                    if (result.success) {
                        // The update response does not include the NIC.
                        result.data = {
                            ...result.data,
                            nic: document.getElementById('iaEditAdminNicDisabled').value,
                        };

                        await iaLoadTopbar();
                    }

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
    const alertWrap = document.getElementById('iaProfileAlertWrap');

    async function getData(url) {
        const response = await fetch(url, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
            cache: 'no-store',
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || 'Unable to load profile details.'
            );
        }

        return result.data;
    }

    try {
        const institution = await getData('/api/institution/profile');
        iaRenderInstitutionView(institution);
    } catch (error) {
        if (alertWrap) {
            alertWrap.textContent = error.message;
        }
        return;
    }

    try {
        const admin = await getData('/api/auth/me');
        iaRenderAdminView(admin);
    } catch (error) {
        if (alertWrap) {
            alertWrap.textContent = error.message;
        }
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
    iaSetViewValue(
        'iaViewInstLocation',
        inst.lat != null && inst.lng != null
            ? `${Number(inst.lat).toFixed(5)}, ${Number(inst.lng).toFixed(5)}`
            : null
    );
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
    setInput('iaEditInstLat', inst.lat);
    setInput('iaEditInstLng', inst.lng);
    setInput('iaEditInstSeats', inst.total_seats);
    setInput('iaEditInstArmedForces', inst.armed_forces_seats);

    const locationSummary = document.getElementById('iaInstLocationSummary');
    if (locationSummary) {
        locationSummary.textContent = inst.lat != null && inst.lng != null
            ? `Pinned at ${Number(inst.lat).toFixed(5)}, ${Number(inst.lng).toFixed(5)}`
            : 'Not pinned yet.';
    }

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
    const form = document.getElementById('iaSeatsForm');
    const fields = document.getElementById('iaSeatsFields');
    const totalSeats = document.getElementById('iaTotalSeats');
    const armedSeats = document.getElementById(
        'iaIntakeArmedForcesSeats'
    );
    const message = document.getElementById('iaSeatsAlert');
    const saveButton = document.getElementById('iaSeatsSaveBtn');

    if (
        !form || !fields || !totalSeats ||
        !armedSeats || !message || !saveButton
    ) {
        return;
    }

    let saving = false;

    function showMessage(text, error = false) {
        message.textContent = text;
        message.style.color = error ? '#b42318' : '#087f5b';
    }

    async function readResult(response) {
        let result;

        try {
            result = await response.json();
        } catch {
            throw new Error(
                'The server returned an unexpected response. ' +
                'Check Network → Response.'
            );
        }

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || 'Unable to complete the request.'
            );
        }

        return result;
    }

    function renderCapacity(data) {
        totalSeats.value = data.total_seats ?? '';
        armedSeats.textContent = data.armed_forces_seats ?? 'Not set';
    }

    async function loadCapacity() {
        fields.disabled = true;

        try {
            const response = await fetch(
                '/api/institution/intake/capacity',
                {
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: { Accept: 'application/json' },
                }
            );

            const result = await readResult(response);

            renderCapacity(result.data);
            fields.disabled = false;
            showMessage('Seat capacity loaded.');
        } catch (error) {
            showMessage(error.message, true);
        }
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();

        if (saving || fields.disabled || !form.reportValidity()) {
            return;
        }

        saving = true;
        fields.disabled = true;
        saveButton.textContent = 'Saving…';
        showMessage('Saving seat capacity…');

        try {
            const response = await fetch(
                '/api/institution/intake/capacity',
                {
                    method: 'POST',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        total_seats: totalSeats.value,
                    }),
                }
            );

            const result = await readResult(response);

            renderCapacity(result.data);
            showMessage(result.message);
        } catch (error) {
            showMessage(error.message, true);
        } finally {
            saving = false;
            fields.disabled = false;
            saveButton.textContent = 'Update Seats';
        }
    });

    loadCapacity();
}

async function iaInitReligiousQuotas() {
    const form = document.getElementById('iaQuotasForm');
    if (!form) return;

    const clearButton = document.getElementById('iaClearQuotasBtn');

    const fields = document.getElementById('iaQuotaFields');
    const message = document.getElementById('iaQuotasAlert');
    const total = document.getElementById('iaQuotaTotal');
    const codes = ['B', 'C', 'M', 'H', 'O'];
    const url = '/api/institution/intake/quotas';

    function showTotal() {
        const hundredths = codes.reduce(
            (sum, code) =>
                sum + Math.round(Number(form.elements[code].value) * 100),
            0
        );

        total.textContent = `${(hundredths / 100).toFixed(2)}%`;
    }

    async function readResult(response) {
        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Unable to process quotas.');
        }

        return result;
    }

    let roundId;

        let editingSlotId = null;
        const dateInput = form.elements.namedItem('interview_date');
        const timeInput = form.elements.namedItem('interview_time');
        const capacityInput = form.elements.namedItem('interview_capacity');
        const title = document.getElementById('createSlotTitle');

        const cancelEdit = document.createElement('button');
        cancelEdit.type = 'button';
        cancelEdit.className = 'btn btn-secondary';
        cancelEdit.textContent = 'Cancel Edit';
        cancelEdit.hidden = true;
        button.after(cancelEdit);

        function resetSlotForm() {
            editingSlotId = null;
            form.reset();
            button.textContent = 'Create Slot';
            if (title) title.textContent = 'Create Interview Slot';
            cancelEdit.hidden = true;
        }

        cancelEdit.addEventListener('click', () => {
            if (button.disabled) return;
            resetSlotForm();
            message.textContent = '';
        });

    try {
        const response = await fetch(url, {
            credentials: 'same-origin',
            cache: 'no-store',
        });
        const result = await readResult(response);

        roundId = Number(result.data.institution_admission_round_id);

        for (const code of codes) {
            form.elements[code].value = result.data.quotas[code] ?? '';
        }

        showTotal();
        message.textContent = `Admission round ${result.data.admission_round_id}.`;
           fields.disabled = false;

         clearButton.disabled = Object.keys(result.data.quotas).length === 0;

    } catch (error) {
        message.textContent = error.message;
        return;
    }

    form.addEventListener('input', showTotal);

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (fields.disabled) return;

        const quotas = Object.fromEntries(
            codes.map(code => [code, form.elements[code].value])
        );

        fields.disabled = true;
        message.textContent = 'Saving religious quotas…';

        try {
            const response = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    institution_admission_round_id: roundId,
                    quotas,
                }),
            });

            const result = await readResult(response);
            clearButton.disabled = false;
            message.textContent = result.message;

        } catch (error) {
            message.textContent = error.message;
        } finally {
            fields.disabled = false;
        }
    });

        clearButton.addEventListener('click', async () => {
        if (fields.disabled || clearButton.disabled) return;

        if (!window.confirm('Clear the saved quotas for this admission round?')) {
            return;
        }

        fields.disabled = true;
        message.textContent = 'Clearing religious quotas…';

        try {
            const response = await fetch(url, {
                method: 'DELETE',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    institution_admission_round_id: roundId,
                }),
            });

            const result = await readResult(response);

            for (const code of codes) {
                form.elements.namedItem(code).value = '';
            }

            showTotal();
            clearButton.disabled = true;
            message.textContent = result.message;
        } catch (error) {
            message.textContent = error.message;
        } finally {
            fields.disabled = false;
        }
    });
}

async function iaInitDistanceFields() {
    const alert = document.getElementById('iaDistanceFieldsAlert');
    const list = document.getElementById('iaDistanceFieldsList');
    if (!alert || !list) return;

    const url = '/api/institution/intake/distance-fields';

    async function readResult(response) {
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Unable to process distance field settings.');
        }
        return result;
    }

    function renderRow(field, roundId) {
        const row = document.createElement('div');
        row.className = 'quota-card';
        row.innerHTML = `
            <span class="quota-card-label">${iaEscapeHtml(field.label)}</span>
            <p>${iaEscapeHtml(field.value_prompt)}</p>
            <div class="quota-card-input-row">
                <select class="quota-input" data-field-id="${field.field_id}">
                    <option value="assist">Assist (writer types the value; map is optional)</option>
                    <option value="authoritative">Authoritative (map only; value is read-only)</option>
                </select>
            </div>
            <span class="distance-field-save-message"></span>
        `;
        const select = row.querySelector('select');
        select.value = field.distance_mode;

        select.addEventListener('change', async () => {
            const message = row.querySelector('.distance-field-save-message');
            const mode = select.value;
            select.disabled = true;
            message.textContent = 'Saving…';

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        institution_admission_round_id: roundId,
                        field_id: field.field_id,
                        distance_mode: mode,
                    }),
                });

                const result = await readResult(response);
                message.textContent = result.message;
            } catch (error) {
                select.value = field.distance_mode;
                message.textContent = error.message;
            } finally {
                select.disabled = false;
            }
        });

        return row;
    }

    try {
        const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
        const result = await readResult(response);
        const roundId = Number(result.data.institution_admission_round_id);
        const fields = result.data.fields || [];

        list.replaceChildren();

        if (fields.length === 0) {
            alert.textContent = 'This round’s form has no distance fields.';
            return;
        }

        fields.forEach(field => list.appendChild(renderRow(field, roundId)));
        alert.textContent = `Admission round ${result.data.admission_round_id}.`;
    } catch (error) {
        alert.textContent = error.message;
    }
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
    const submitButton = document.getElementById('iaOnboardSubmitBtn');
    const anotherButton = document.getElementById('iaOnboardAnotherBtn');

    const createdName = document.getElementById('iaCreatedMemberName');
    const createdNic = document.getElementById('iaCreatedMemberNic');
    const createdPassword = document.getElementById(
        'iaCreatedMemberPassword'
    );

    if (
        !form || !formView || !successView || !alertBox ||
        !submitButton || !anotherButton ||
        !createdName || !createdNic || !createdPassword
    ) {
        return;
    }

    let saving = false;

    function showMessage(message, success = false) {
        alertBox.style.display = 'block';
        alertBox.style.padding = '16px';
        alertBox.style.marginBottom = '20px';
        alertBox.style.borderRadius = '10px';
        alertBox.style.backgroundColor = success
            ? '#e6f5ee'
            : '#fdecec';
        alertBox.style.color = success ? '#087f5b' : '#b42318';
        alertBox.textContent = message;
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (saving || !form.reportValidity()) {
            return;
        }

        saving = true;
        submitButton.disabled = true;
        submitButton.textContent = 'Creating…';
        alertBox.style.display = 'none';

        const fields = new FormData(form);

        const payload = {
            name: String(fields.get('name') || '').trim(),
            nic: String(fields.get('nic') || '').trim(),
            email: String(fields.get('email') || '').trim(),
            phone: String(fields.get('phone') || '').trim(),
        };

        try {
            const response = await fetch(
                '/api/institution/board-members',
                {
                    method: 'POST',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(payload),
                }
            );

            const responseText = await response.text();

            let result;

            try {
                result = JSON.parse(responseText);
            } catch {
                throw new Error(
                    'The server returned an unexpected response. ' +
                    'Check this request in Network → Response.'
                );
            }

            if (!response.ok || !result.success) {
                const fieldMessages = result.errors &&
                    typeof result.errors === 'object'
                    ? Object.values(result.errors)
                        .filter(value => typeof value === 'string')
                    : [];

                throw new Error(
                    fieldMessages.length
                        ? fieldMessages.join(' ')
                        : result.message || 'Unable to create board member.'
                );
            }

            const { member, temporary_password } = result.data;

            createdName.textContent = member.name;
            createdNic.textContent = member.nic;
            createdPassword.textContent = temporary_password;

            form.reset();
            formView.style.display = 'none';
            successView.style.display = 'block';

            showMessage(
                result.message || 'Board member created successfully.',
                true
            );
        } catch (error) {
            showMessage(
                error instanceof Error
                    ? error.message
                    : 'Unable to create board member.'
            );
        } finally {
            saving = false;
            submitButton.disabled = false;
            submitButton.textContent = 'Create Board Member';
        }
    });

    anotherButton.addEventListener('click', () => {
        createdName.textContent = '';
        createdNic.textContent = '';
        createdPassword.textContent = '';

        successView.style.display = 'none';
        formView.style.display = 'block';
        alertBox.style.display = 'none';

        form.reset();
        document.getElementById('member_name').focus();
    });
}
// ============================================================
// BOARD MEMBER MANAGEMENT
// ============================================================

function iaInitBoardMemberManagement() {
    const tableBody = document.getElementById('iaMembersTableBody');
    const message = document.getElementById('iaMembersMessage');
    const pageInfo = document.getElementById('iaMembersPageInfo');
    const previous = document.getElementById('iaMembersPrevious');
    const next = document.getElementById('iaMembersNext');

    const editPanel = document.getElementById('iaMemberEditPanel');
    const editForm = document.getElementById('iaMemberEditForm');
    const editMessage = document.getElementById('iaMemberEditMessage');
    const editNic = document.getElementById('iaMemberEditNic');
    const editName = document.getElementById('iaMemberEditName');
    const editEmail = document.getElementById('iaMemberEditEmail');
    const editPhone = document.getElementById('iaMemberEditPhone');
    const saveButton = document.getElementById('iaMemberEditSave');
    const cancelButton = document.getElementById('iaMemberEditCancel');

    if (
        !tableBody || !message || !pageInfo || !previous || !next ||
        !editPanel || !editForm || !editMessage || !editNic ||
        !editName || !editEmail || !editPhone ||
        !saveButton || !cancelButton
    ) {
        return;
    }

    let currentPage = 1;
    let totalPages = 0;
    let loading = false;
    let saving = false;
    let selectedMemberId = null;

    async function readResult(response) {
        const text = await response.text();
        let result;

        try {
            result = JSON.parse(text);
        } catch {
            throw new Error(
                'The server returned an unexpected response. ' +
                'Check Network → Response.'
            );
        }

        if (!response.ok || !result.success) {
            const errors = result.errors &&
                typeof result.errors === 'object'
                ? Object.values(result.errors)
                    .filter(value => typeof value === 'string')
                : [];

            throw new Error(
                errors.length
                    ? errors.join(' ')
                    : result.message || 'Request failed.'
            );
        }

        return result;
    }

    function openEditor(member) {
        if (saving) return;

        selectedMemberId = Number(member.id);
        editNic.value = member.nic || '';
        editName.value = member.name || '';
        editEmail.value = member.email || '';
        editPhone.value = member.phone || '';
        editMessage.textContent = '';

        editPanel.style.display = 'block';
        editPanel.scrollIntoView({
            behavior: 'smooth',
            block: 'center',
        });

        editName.focus({ preventScroll: true });
    }

    function closeEditor() {
        selectedMemberId = null;
        editForm.reset();
        editMessage.textContent = '';
        editPanel.style.display = 'none';
    }

    async function loadMembers(page, notice = '') {
        if (loading) return;

        loading = true;
        previous.disabled = true;
        next.disabled = true;
        message.textContent = 'Loading board members…';

        try {
            const response = await fetch(
                `/api/institution/board-members?page=${page}`,
                {
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: { Accept: 'application/json' },
                }
            );

            const result = await readResult(response);
            const { members, pagination } = result.data;

            currentPage = Number(pagination.page);
            totalPages = Number(pagination.total_pages);

            tableBody.replaceChildren();

            members.forEach(member => {
                const row = document.createElement('tr');

                const values = [
                    member.name,
                    member.nic,
                    member.email,
                    member.phone,
                    Number(member.is_active) === 1
                        ? 'Active'
                        : 'Inactive',
                ];

                values.forEach(value => {
                    const cell = document.createElement('td');
                    cell.textContent = value == null || value === ''
                        ? '—'
                        : String(value);
                    row.appendChild(cell);
                });

                const actions = document.createElement('td');
                const editButton = document.createElement('button');

                editButton.type = 'button';
                editButton.className = 'btn btn-primary';
                editButton.textContent = 'Edit';
                editButton.setAttribute(
                    'aria-label',
                    `Edit ${member.name}`
                );

                editButton.addEventListener('click', () => {
                    openEditor(member);
                });

                actions.appendChild(editButton);

                        const removeButton = document.createElement('button');

                        removeButton.type = 'button';
                        removeButton.className = 'btn btn-primary';
                        removeButton.textContent = 'Remove';
                        removeButton.style.marginLeft = '8px';
                        removeButton.style.backgroundColor = '#b42318';

                        removeButton.setAttribute(
                            'aria-label',
                            `Remove ${member.name}`
                        );

                        removeButton.addEventListener('click', () => {
                            removeMember(member, removeButton);
                        });

                        actions.appendChild(removeButton);
                        row.appendChild(actions);
                        tableBody.appendChild(row);
                });

            const countMessage = members.length
                ? `${pagination.total} board member(s) found.`
                : 'No board members found on this page.';

            message.textContent = notice
                ? `${notice} ${countMessage}`
                : countMessage;

            pageInfo.textContent = totalPages === 0
                ? 'No pages'
                : `Page ${currentPage} of ${totalPages}`;

            previous.disabled = currentPage <= 1;
            next.disabled = currentPage >= totalPages;
        } catch (error) {
            tableBody.replaceChildren();
            pageInfo.textContent = '';

            message.textContent = notice
                ? `${notice} Could not reload the list: ${error.message}`
                : error.message;
        } finally {
            loading = false;
        }
    }

        async function removeMember(member, button) {
        if (saving || loading) return;

        const confirmed = window.confirm(
            `Remove ${member.name}?\n\n` +
            'Their account will be marked inactive. ' +
            'Historical records will be preserved.'
        );

        if (!confirmed) return;

        saving = true;
        button.disabled = true;
        button.textContent = 'Removing…';
        saveButton.disabled = true;
        cancelButton.disabled = true;

        const pageToLoad =
            tableBody.rows.length === 1 && currentPage > 1
                ? currentPage - 1
                : currentPage;

        try {
            const response = await fetch(
                '/api/institution/board-members/remove',
                {
                    method: 'POST',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        id: Number(member.id),
                    }),
                }
            );

            const result = await readResult(response);

            closeEditor();
            await loadMembers(pageToLoad, result.message);
        } catch (error) {
            message.textContent = error.message;
        } finally {
            saving = false;
            button.disabled = false;
            button.textContent = 'Remove';
            saveButton.disabled = false;
            cancelButton.disabled = false;
        }
    }


    editForm.addEventListener('submit', async event => {

        event.preventDefault();

        if (
            saving || loading || selectedMemberId === null ||
            !editForm.reportValidity()
        ) {
            return;
        }

        saving = true;
        saveButton.disabled = true;
        cancelButton.disabled = true;
        saveButton.textContent = 'Saving…';
        editMessage.textContent = '';

        try {
            const response = await fetch(
                '/api/institution/board-members/update',
                {
                    method: 'POST',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        id: selectedMemberId,
                        name: editName.value.trim(),
                        email: editEmail.value.trim(),
                        phone: editPhone.value.trim(),
                    }),
                }
            );

            const result = await readResult(response);

            closeEditor();
            await loadMembers(currentPage, result.message);
        } catch (error) {
            editMessage.textContent = error.message;
        } finally {
            saving = false;
            saveButton.disabled = false;
            cancelButton.disabled = false;
            saveButton.textContent = 'Save Changes';
        }
    });

    cancelButton.addEventListener('click', () => {
        if (!saving) closeEditor();
    });

    previous.addEventListener('click', () => {
        if (!saving && currentPage > 1) {
            closeEditor();
            loadMembers(currentPage - 1);
        }
    });

    next.addEventListener('click', () => {
        if (!saving && currentPage < totalPages) {
            closeEditor();
            loadMembers(currentPage + 1);
        }
    });

    loadMembers(1);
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
    async function iaInitStagePipeline() {
    const status = document.getElementById('iaStagePipelineStatus');
    const form = document.getElementById('iaStagePipelineForm');
    if (!status || !form) return;

    const fields = form.querySelector('fieldset');
    const select = document.getElementById('iaPipelineStage');
    const clear = document.getElementById('iaClearPipelineStage');
    const url = '/api/institution/stage-pipeline';
    let round;

    const recalculate = document.getElementById('iaRecalculateScores');
    const scoreNote = document.getElementById('recalculateScoresNote');

    recalculate?.addEventListener('click', async () => {
        if (!round || recalculate.disabled) return;

        recalculate.disabled = true;
        scoreNote.textContent = 'Recalculating scores…';

        try {
            const response = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    action: 'recalculate_scores',
                    admission_round_id: Number(round.admission_round_id),
                }),
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Unable to recalculate scores.');
            }

            const { calculated, pending, unsupported } = result.data;
            scoreNote.textContent = calculated + pending + unsupported === 0
                ? 'No scored fields were found for this admission round.'
                : `Category scores: ${calculated} calculated, ${pending} pending, ${unsupported} skipped.`;
        } catch (error) {
            scoreNote.textContent = error.message;
        } finally {
            recalculate.disabled = !round;
        }
    });

    async function readRound(options) {
        const response = await fetch(url, {
            credentials: 'same-origin',
            cache: 'no-store',
            ...options,
        });
        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Unable to process the pipeline stage.');
        }

        return result.data.round;
    }

        async function loadStageNotifications() {
        const rows = document.getElementById('iaStageNotificationRows');
        const message = document.getElementById('iaStageNotificationsStatus');
        if (!rows || !message) return;

        message.textContent = 'Loading stage notifications…';

        try {
            const result = await iaApiFetch(
                '/institution/stage-pipeline?include=notifications',
                { cache: 'no-store' }
            );

            if (!result.success) {
                throw new Error(result.message || 'Could not load stage notifications.');
            }

            rows.replaceChildren();

            for (const notification of result.data.notifications) {
                const stage = notification.event_trigger.slice('stage_'.length);
                const option = Array.from(select.options).find(item => item.value === stage);
                const row = rows.insertRow();

                row.insertCell().textContent = option?.textContent.trim() ?? stage;
                row.insertCell().textContent = notification.message;
                row.insertCell().textContent = notification.created_at;
                row.insertCell().textContent = notification.notification_count;
            }

            message.textContent = rows.rows.length
                ? ''
                : 'No stage notifications have been recorded for this round.';
        } catch (error) {
            message.textContent = error.message;
        }
    }

        function renderRound() {
        void loadStageNotifications();
        if (recalculate) recalculate.disabled = !round;
        fields.disabled = !round;
        select.value = round?.pipeline_stage ?? '';
        clear.disabled = !round?.pipeline_stage;

        const verificationStatus = document.getElementById('iaVerificationStatus');

        if (verificationStatus) {
            const stages = Array.from(select.options).map(option => option.value);
            const currentIndex = stages.indexOf(round?.pipeline_stage);
            const verificationIndex = stages.indexOf('verification');

            if (!round) {
                verificationStatus.textContent = 'No active admission round.';
            } else if (!round.pipeline_stage || currentIndex === -1) {
                verificationStatus.textContent = 'No admission stage selected.';
            } else if (currentIndex < verificationIndex) {
                verificationStatus.textContent = 'Verification has not started yet.';
            } else if (currentIndex === verificationIndex) {
                verificationStatus.textContent = 'Verification is currently in progress.';
            } else {
                verificationStatus.textContent = 'The admission pipeline has moved past Verification.';
            }
        }

        const track = document.getElementById('iaStagePipelineTrack');
            if (track) {
                const stages = Array.from(select.options).slice(1);
                const currentIndex = stages.findIndex(
                    option => option.value === round?.pipeline_stage
                );

                track.querySelectorAll('.ia-pipeline-step').forEach((step, index) => {
                    const completed = index < currentIndex;
                    const current = index === currentIndex;

                    step.classList.toggle('done', completed);
                    step.classList.toggle('current', current);
                    step.querySelector('.ia-pipeline-dot').textContent =
                        completed ? '✓' : String(index + 1);

                    if (current) {
                        step.setAttribute('aria-current', 'step');
                    } else {
                        step.removeAttribute('aria-current');
                    }
                });

                track.querySelectorAll('.ia-pipeline-connector').forEach((connector, index) => {
                    connector.classList.toggle('done', index < currentIndex);
                });

                track.hidden = !round;
            }

        if (!round) {
            status.textContent = 'No active admission round.';
            return;
        }

        const stage = select.value
            ? select.selectedOptions[0].textContent
            : 'No stage selected';
        status.textContent =
            `Admission round ${round.admission_round_id} · Status: ${round.status || 'Not set'} · ${stage}`;
    }

    async function saveStage(stage) {
        if (!round || fields.disabled) return;
        fields.disabled = true;

        try {
            round = await readRound({
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    admission_round_id: Number(round.admission_round_id),
                    pipeline_stage: stage,
                }),
            });
            renderRound();
        } catch (error) {
            status.textContent = error.message;
            fields.disabled = false;
        }
    }

    form.addEventListener('submit', event => {
        event.preventDefault();
        if (select.value) saveStage(select.value);
    });

    clear.addEventListener('click', () => {
        if (window.confirm('Clear the saved pipeline stage for this round?')) {
            saveStage(null);
        }
    });

    try {
        round = await readRound();
        renderRound();
    } catch (error) {
        status.textContent = error.message;
    }
}

async function iaLoadInterviewPanels() {
    const form = document.getElementById('iaInterviewSlotForm');
    const panel = document.getElementById('interview_panel');
    const button = document.getElementById('iaCreateInterviewSlot');
    const message = document.getElementById('iaInterviewSlotMessage');
    if (!form || !panel || !button || !message) return;

    const url = '/api/institution/interview-scheduling';

    async function readResult(response) {
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'The request failed.');
        }
        return result;
    }

    panel.disabled = true;
    button.disabled = true;
    panel.replaceChildren(new Option('Loading panels…', ''));

    let roundId;

        let editingSlotId = null;
    const dateInput = form.elements.namedItem('interview_date');
    const timeInput = form.elements.namedItem('interview_time');
    const capacityInput = form.elements.namedItem('interview_capacity');
    const title = document.getElementById('createSlotTitle');

    const cancelEdit = document.createElement('button');
    cancelEdit.type = 'button';
    cancelEdit.className = 'btn btn-secondary';
    cancelEdit.textContent = 'Cancel Edit';
    cancelEdit.style.display = 'none';
    button.after(cancelEdit);

    function resetSlotForm() {
        editingSlotId = null;
        form.reset();
        button.textContent = 'Create Slot';
        if (title) title.textContent = 'Create Interview Slot';
        cancelEdit.style.display = 'none';
    }

    cancelEdit.addEventListener('click', () => {
        if (button.disabled) return;
        resetSlotForm();
        message.textContent = '';
    });
    try {
        const response = await fetch(url, {
            credentials: 'same-origin',
            cache: 'no-store',
        });
        const { data } = await readResult(response);
        iaInitInterviewAssignment(data);
        const slotCount = document.getElementById('iaInterviewSlotCount');
            if (slotCount && data.round) {
                slotCount.textContent = data.slots.length;
            }

            const awaitingCount = document.getElementById('iaApplicantsAwaitingSlot');

            if (awaitingCount) {
                awaitingCount.textContent = data.awaiting_slot_count == null
                    ? '—'
                    : Number(data.awaiting_slot_count).toLocaleString();
            }

        const slotRows = document.getElementById('iaInterviewSlotRows');
        const tableMessage = document.getElementById('iaInterviewSlotTableMessage');

        if (slotRows && tableMessage) {
            function showEmptyTable() {
                const cell = slotRows.insertRow().insertCell();
                cell.colSpan = 8;
                cell.textContent = 'No interview slots have been created yet.';
            }

            slotRows.replaceChildren();

            for (const slot of data.slots) {
                const [date, time] = slot.scheduled_at.split(' ');
                const displayTime = time.slice(0, 5);
                const row = slotRows.insertRow();

                const assigned = slot.assigned_application_ids.length;
                const available = Math.max(0, Number(slot.applicant_limit) - assigned);

                const status = assigned > Number(slot.applicant_limit)
                    ? 'Over capacity'
                    : available === 0 ? 'Full' : 'Available';

                for (const value of [
                    date,
                    displayTime,
                    slot.panel_name,
                    slot.applicant_limit,
                    assigned,
                    available,
                    status
                ]) {
                    row.insertCell().textContent = String(value);
                }

                const deleteButton = document.createElement('button');
                deleteButton.type = 'button';
                deleteButton.className = 'btn btn-primary';
                deleteButton.textContent = 'Delete';
                                const editButton = document.createElement('button');
                editButton.type = 'button';
                editButton.className = 'btn btn-primary';
                editButton.textContent = 'Edit';
                const viewButton = document.createElement('button');
                    viewButton.type = 'button';
                    viewButton.className = 'btn btn-primary';
                    viewButton.textContent = 'View Applicants';

                    viewButton.addEventListener('click', () => {
                    const details = document.getElementById('iaAssignedApplicantsDetails');

                    details.replaceChildren();

                    const heading = document.createElement('h3');
                    heading.textContent = `Assigned Applicants — Slot ${slot.interview_slot_id}`;
                    details.append(heading);

                    if (slot.assigned_application_ids.length === 0) {
                        const text = document.createElement('p');
                        text.textContent = 'No assigned applicants.';
                        details.append(text);
                        return;
                    }

                    for (const id of slot.assigned_application_ids) {
                        const item = document.createElement('div');
                        item.style.margin = '12px 0';

                        const label = document.createElement('span');
                        label.textContent = `Application #${id} `;

                        const unassignButton = document.createElement('button');
                        unassignButton.type = 'button';
                        unassignButton.className = 'btn btn-danger';
                        unassignButton.textContent = 'Unassign';

                        unassignButton.addEventListener('click', async () => {
                            if (!window.confirm(`Unassign Application #${id}?`)) {
                                return;
                            }

                            unassignButton.disabled = true;

                            try {
                                const response = await fetch(
                                    '/api/institution/interview-scheduling/unassign',
                                    {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'X-Requested-With': 'XMLHttpRequest'
                                        },
                                        body: JSON.stringify({
                                            application_id: Number(id),
                                            interview_slot_id: Number(slot.interview_slot_id)
                                        })
                                    }
                                );

                                const result = await response.json();

                                if (!response.ok || !result.success) {
                                    throw new Error(result.message);
                                }

                                window.location.reload();

                            } catch (error) {
                                tableMessage.textContent = error.message;
                                unassignButton.disabled = false;
                            }
                        });

                        item.append(label, unassignButton);
                        details.append(item);
                    }
                });

                    row.insertCell().append(
                        viewButton, ' ',
                        editButton, ' ',
                        deleteButton
                    );

                editButton.addEventListener('click', () => {
                    if (button.disabled || deleteButton.disabled) return;

                    editingSlotId = slot.interview_slot_id;
                    dateInput.value = date;
                    timeInput.value = displayTime;
                    panel.value = String(slot.board_id);
                    capacityInput.value = slot.applicant_limit;
                    button.textContent = 'Save Changes';
                    if (title) title.textContent = 'Edit Interview Slot';
                    cancelEdit.style.display = '';
                    message.textContent = '';
                    dateInput.focus();
                });

                deleteButton.addEventListener('click', async () => {
                    if (!window.confirm(`Delete the ${slot.panel_name} slot on ${date} at ${displayTime}?`)) {
                        return;
                    }

                    deleteButton.disabled = true;
                    tableMessage.textContent = 'Deleting interview slot…';

                    try {
                        const response = await fetch(url, {
                            method: 'DELETE',
                            credentials: 'same-origin',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: JSON.stringify({
                                interview_slot_id: slot.interview_slot_id,
                            }),
                        });

                        const result = await readResult(response);
                        row.remove();

                            if (editingSlotId === slot.interview_slot_id) {
                            resetSlotForm();
                        }

                        if (slotRows.rows.length === 0) {
                            showEmptyTable();
                        }

                        tableMessage.textContent = result.message;
                    } catch (error) {
                        tableMessage.textContent = error.message;
                        deleteButton.disabled = false;
                    }
                });
            }

            if (data.slots.length === 0) {
                showEmptyTable();
            }
        }

        roundId = data.round?.institution_admission_round_id;

        panel.replaceChildren(new Option('Select a panel', ''));
        for (const board of data.panels) {
            panel.add(new Option(board.panel_name, String(board.board_id)));
        }

        if (!roundId || data.panels.length === 0) {
            message.textContent = roundId
                ? 'No eligible interview panels for this round.'
                : 'No active admission round.';
            return;
        }

        panel.disabled = false;
        button.disabled = false;
    } catch (error) {
        panel.replaceChildren(new Option('Could not load panels', ''));
        message.textContent = error.message;
        return;
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (button.disabled) return;

        const date = form.elements.namedItem('interview_date').value;
        const time = form.elements.namedItem('interview_time').value;
        const capacity = Number(form.elements.namedItem('interview_capacity').value);

        if (!date || !time || !panel.value || !Number.isInteger(capacity) || capacity < 1) {
            message.textContent = 'Enter a date, time, panel and a positive whole-number applicant limit.';
            return;
        }

        button.disabled = true;
        message.textContent = 'Saving interview slot…';

         try {
            const response = await fetch(url, {
                method: editingSlotId === null ? 'POST' : 'PUT',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    interview_slot_id: editingSlotId,
                    institution_admission_round_id: Number(roundId),
                    board_id: Number(panel.value),
                    scheduled_at: `${date} ${time}`,
                    applicant_limit: capacity,
                }),
            });

            const result = await readResult(response);

            if (editingSlotId !== null) {
                window.location.reload();
                return;
            }

                window.location.reload();

            } catch (error) {
                message.textContent = error.message;
                message.style.color = '#b42318';

            } finally {
                button.disabled = false;
            }
    });
}

async function iaLoadListDrafts() {
    const status = document.getElementById('iaListDraftStatus');
    const list = document.getElementById('iaListDrafts');

    try {
        const response = await fetch('/api/institution/list-generation');
        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Could not load draft lists.');
        }

        const { round, drafts, published_lists: publishedLists = [] } = result.data;
        iaRenderPublishedLists(round, publishedLists);
        const items = drafts.map(draft => {
            const item = document.createElement('li');
                       item.textContent = draft.list_name || 'Untitled draft';

            const editButton = document.createElement('button');
            editButton.type = 'button';
            editButton.textContent = 'Edit';
            editButton.addEventListener('click', () => iaRenameDraft(draft, editButton));

            const deleteButton = document.createElement('button');
            deleteButton.type = 'button';
            deleteButton.textContent = 'Delete';
            deleteButton.addEventListener('click', () => iaDeleteDraft(draft, deleteButton));

                       const viewButton = document.createElement('button');
            viewButton.type = 'button';
            viewButton.textContent = 'View Saved Ranking';
            viewButton.addEventListener('click', () => iaViewSavedRanking(draft));

                        item.classList.add('draft-list-row');

            const name = document.createElement('span');
            name.className = 'draft-list-name';
            name.textContent = draft.list_name || 'Untitled draft';

            viewButton.classList.add('btn', 'btn-primary');
            editButton.classList.add('btn', 'btn-outline-primary');
            deleteButton.classList.add('btn', 'draft-delete-button');

            const actions = document.createElement('div');
            actions.className = 'draft-list-actions';
           const publishButton = document.createElement('button');
            publishButton.type = 'button';
            publishButton.className = 'btn btn-outline-primary';
            publishButton.textContent = 'Publish Ranking';

            publishButton.addEventListener('click', async () => {
                const draftName = draft.list_name || 'Untitled draft';
                if (!window.confirm(`Publish "${draftName}" as an official ranking?`)) {
                    return;
                }

                publishButton.disabled = true;

                try {
                    const response = await fetch('/api/institution/list-generation/publish-ranking', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({ list_id: Number(draft.list_id) })
                    });

                    const result = await response.json();

                    if (!response.ok || !result.success) {
                        window.alert(result.message || 'Could not publish the ranking.');
                        return;
                    }

                    window.alert(result.message || 'Ranking published.');
                    window.location.reload();
                } catch (error) {
                    console.error(error);
                    window.alert('Could not confirm the publish result. Refresh the page to check the draft.');
                } finally {
                    publishButton.disabled = false;
                }
            });

            actions.append(viewButton, editButton, publishButton, deleteButton);

            item.replaceChildren(name, actions);
            return item;
        });

        list.replaceChildren(...items);

                const draftSelect = document.getElementById('iaRankingDraft');
        if (draftSelect) {
            const selectedId = draftSelect.value;
            draftSelect.replaceChildren(new Option('Select a saved draft', ''));

            for (const draft of drafts) {
                draftSelect.add(new Option(draft.list_name || 'Untitled draft', draft.list_id));
            }

            if (drafts.some(draft => String(draft.list_id) === selectedId)) {
                draftSelect.value = selectedId;
            }

            draftSelect.disabled = drafts.length === 0;
            draftSelect.dispatchEvent(new Event('change'));
        }

        if (!round) {
            status.textContent = 'No active admission round.';
        } else {
            status.textContent = drafts.length === 0 ? 'No saved drafts yet.' : '';
        }
    } catch (error) {
        status.textContent = error.message;
        const publishedStatus = document.getElementById('iaPublishedListStatus');
        if (publishedStatus) publishedStatus.textContent = error.message;
    }
}

function iaRenderPublishedLists(round, lists) {
    const status = document.getElementById('iaPublishedListStatus');
    const table = document.getElementById('iaPublishedListsTable');
    const tableBody = document.getElementById('iaPublishedLists');
    if (!status || !table || !tableBody) return;

    tableBody.replaceChildren();
    table.hidden = lists.length === 0;
    status.textContent = '';

    if (!round) {
        status.textContent = 'No active admission round.';
    } else if (lists.length === 0) {
        status.textContent = 'No published lists yet.';
    }

    for (const list of lists) {
        const row = tableBody.insertRow();
        const name = list.list_name || 'Untitled list';

        row.insertCell().textContent = list.list_id;
        row.insertCell().textContent = name;

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-primary';
        button.textContent = 'View Published Ranking';
        button.setAttribute('aria-controls', 'iaPublishedRankingPanel');
        button.setAttribute('aria-label', `View published ranking for ${name} (ID ${list.list_id})`);
        button.addEventListener('click', () => iaViewPublishedRanking(list));

        row.insertCell().append(button);
    }
}

async function iaViewPublishedRanking(list) {
    const panel = document.getElementById('iaPublishedRankingPanel');
    const title = document.getElementById('iaPublishedRankingTitle');
    const message = document.getElementById('iaPublishedRankingMessage');
    const tableBody = document.getElementById('iaPublishedRankingRows');

    if (panel.getAttribute('aria-busy') === 'true') return;

    panel.hidden = false;
    panel.setAttribute('aria-busy', 'true');
    title.textContent = `Published Ranking — ${list.list_name || 'Untitled list'} (ID ${list.list_id})`;
    message.textContent = 'Loading published ranking…';
    tableBody.replaceChildren();

    try {
        const params = new URLSearchParams({ list_id: list.list_id });
        const result = await iaApiFetch(
            `/institution/list-generation/published-ranking?${params}`,
            { cache: 'no-store' }
        );

        if (!result.success) {
            throw new Error(result.message || 'Could not load the published ranking.');
        }

        const rows = result.data.rows;
        for (const entry of rows) {
            const row = tableBody.insertRow();
            row.insertCell().textContent = entry.list_rank ?? '—';
            row.insertCell().textContent = entry.application_id;
            row.insertCell().textContent = entry.quota_category ?? `Category ${entry.category_id}`;
        }

        message.textContent = rows.length === 0 ? 'This list has no published entries.' : '';
    } catch (error) {
        message.textContent = error.message;
    } finally {
        panel.removeAttribute('aria-busy');
    }
}


function iaInitCreateListDraft() {
    const form = document.getElementById('iaCreateListDraftForm');
    if (!form) return;

    const nameInput = document.getElementById('iaDraftName');
    const message = document.getElementById('iaCreateDraftMessage');
    const button = form.querySelector('button[type="submit"]');

    button.disabled = false;

    form.addEventListener('submit', async event => {
        event.preventDefault();

        const name = nameInput.value.trim();
        if (!name) {
            message.textContent = 'Enter a draft name.';
            nameInput.focus();
            return;
        }

        button.disabled = true;
        message.textContent = 'Saving draft…';

        try {
            const response = await fetch('/api/institution/list-generation', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ list_name: name })
            });

            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Could not create the draft.');
            }

            form.reset();
            message.textContent = 'Draft list created.';
            await iaLoadListDrafts();
        } catch (error) {
            message.textContent = error.message;
        } finally {
            button.disabled = false;
        }
    });
}
async function iaRenameDraft(draft, button) {
    const currentName = draft.list_name ?? '';
    const enteredName = window.prompt('Enter the new draft name', currentName);
    if (enteredName === null) return;

    const name = enteredName.trim();
    if (name === currentName) return;

    const message = document.getElementById('iaCreateDraftMessage');
    if (!name || [...name].length > 150) {
        message.textContent = 'Enter a draft name of 1 to 150 characters.';
        return;
    }

    button.disabled = true;
    message.textContent = 'Saving new name…';

    try {
        const response = await fetch('/api/institution/list-generation', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                list_id: Number(draft.list_id),
                list_name: name
            })
        });

        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Could not rename the draft.');
        }

        message.textContent = 'Draft renamed.';
        await iaLoadListDrafts();
    } catch (error) {
        message.textContent = error.message;
    } finally {
        button.disabled = false;
    }
}

async function iaDeleteDraft(draft, button) {
    const name = draft.list_name || 'Untitled draft';
    if (!window.confirm(`Delete "${name}"?`)) return;

    const message = document.getElementById('iaCreateDraftMessage');
    button.disabled = true;
    message.textContent = 'Deleting draft…';

    try {
        const response = await fetch('/api/institution/list-generation', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ list_id: Number(draft.list_id) })
        });

        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Could not delete the draft.');
        }

        message.textContent = 'Draft deleted.';
        await iaLoadListDrafts();
    } catch (error) {
        message.textContent = error.message;
    } finally {
        button.disabled = false;
    }
}

async function iaLoadListSeatCapacity() {
    const number = document.getElementById('iaListSeatCapacity');
    const note = document.getElementById('iaListSeatCapacityNote');
    if (!number || !note) return;

    try {
        const result = await iaApiFetch('/institution/intake/capacity', { cache: 'no-store' });
        if (!result.success) {
            throw new Error(result.message || 'Seat capacity unavailable.');
        }

        const totalSeats = result.data.total_seats;
        if (totalSeats == null) {
            note.textContent = 'Set the capacity in Intake Configuration.';
            return;
        }

        number.textContent = Number(totalSeats).toLocaleString();
        note.textContent = 'Configured in Intake Configuration';
    } catch (error) {
        note.textContent = 'Could not load seat capacity.';
    }
}

async function iaInitRankingPreview() {
    const form = document.getElementById('iaListGenerationForm');
    if (!form) return;

    const category = document.getElementById('list_quota');
    const tableBody = document.getElementById('iaRankingRows');
    const message = document.getElementById('iaRankingMessage');
    const ranked = document.getElementById('iaListApplicantsRanked');
    const rankedNote = document.getElementById('iaListApplicantsRankedNote');
    const button = form.querySelector('button[type="submit"]');

    try {
        const response = await fetch('/api/institution/list-generation/preview');
        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Could not load the ranking preview.');
        }

        const rows = result.data.rows;
        if (ranked && rankedNote) {
            const applications = new Set(rows.map(row => String(row.application_id)));
            ranked.textContent = applications.size.toLocaleString();
            rankedNote.textContent = 'Across all quota categories';
        }

        const categories = new Map(
            rows.map(row => [String(row.category_id), row.quota_category])
        );

        if (categories.size === 0) {
            category.replaceChildren(new Option('No scored categories', ''));
            tableBody.replaceChildren();
            message.textContent = 'No scored applications were found for this round.';
            return;
        }

        category.replaceChildren(
            ...Array.from(categories, ([id, name]) => new Option(name, id))
        );

        category.addEventListener('change', () => {
            tableBody.replaceChildren();
            message.textContent = 'Click Preview Ranking to show the selected category.';
        });

        form.addEventListener('submit', event => {
            event.preventDefault();

            const selectedRows = rows.filter(row => String(row.category_id) === category.value);
            const tableRows = selectedRows.map(row => {
                const tr = document.createElement('tr');
                tr.insertCell().textContent = row.preview_rank;
                tr.insertCell().textContent = row.application_id;
                tr.insertCell().textContent = row.quota_category;
                tr.insertCell().textContent = row.category_score;
                return tr;
            });

            tableBody.replaceChildren(...tableRows);
            message.textContent = `${selectedRows.length} applications in this preview.`;
        });

        iaInitSaveRanking(form, category);
        category.disabled = false;
        button.disabled = false;
    } catch (error) {
        category.replaceChildren(new Option('Categories unavailable', ''));
        message.textContent = error.message;
        if (rankedNote) rankedNote.textContent = 'Could not load rankings.';
    }
}
function iaInitSaveRanking(form, category) {
    const draftSelect = document.getElementById('iaRankingDraft');
    const saveButton = document.getElementById('iaSaveRanking');
    const message = document.getElementById('iaSaveRankingMessage');

    let previewedCategory = '';
    let saving = false;

    function updateButton() {
        saveButton.disabled =
            saving || !draftSelect.value || previewedCategory !== category.value;
    }

    form.addEventListener('submit', () => {
        previewedCategory = category.value;
        message.textContent = '';
        updateButton();
    });

    category.addEventListener('change', () => {
        previewedCategory = '';
        message.textContent = '';
        updateButton();
    });

    draftSelect.addEventListener('change', updateButton);

    saveButton.addEventListener('click', async () => {
        if (saveButton.disabled) return;

        saving = true;
        updateButton();
        message.textContent = 'Saving ranking…';

        try {
            const response = await fetch('/api/institution/list-generation/save-ranking', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    list_id: Number(draftSelect.value),
                    category_id: Number(previewedCategory)
                })
            });

            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Could not save the ranking.');
            }

            message.textContent = `Saved ${result.data.saved_count} applications to the draft.`;
        } catch (error) {
            message.textContent = error.message;
        } finally {
            saving = false;
            updateButton();
        }
    });

    updateButton();
}

async function iaViewSavedRanking(draft) {
    const panel = document.getElementById('iaSavedRankingPanel');
    const title = document.getElementById('iaSavedRankingTitle');
    const message = document.getElementById('iaSavedRankingMessage');
    const tableBody = document.getElementById('iaSavedRankingRows');

    if (panel.getAttribute('aria-busy') === 'true') return;

    panel.hidden = false;
    panel.setAttribute('aria-busy', 'true');
    title.textContent = `Saved Ranking — ${draft.list_name || 'Untitled draft'}`;
    message.textContent = 'Loading saved rankings…';
    tableBody.replaceChildren();

    try {
        const params = new URLSearchParams({ list_id: draft.list_id });
        const response = await fetch(`/api/institution/list-generation/saved-ranking?${params}`);
        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Could not load the saved ranking.');
        }

        const rows = result.data.rows;
        for (const row of rows) {
            const tr = tableBody.insertRow();
            tr.insertCell().textContent = row.list_rank;
            tr.insertCell().textContent = row.application_id;
            tr.insertCell().textContent = row.quota_category;
            tr.insertCell().textContent = row.category_score;
        }

        message.textContent = rows.length
            ? `${rows.length} saved applications.`
            : 'This draft has no saved rankings yet.';
    } catch (error) {
        message.textContent = error.message;
    } finally {
        panel.removeAttribute('aria-busy');
    }
}

function iaInitInterviewAssignment(data) {
    const form = document.getElementById('iaInterviewAssignmentForm');
    if (!form) return;

    const applicant = document.getElementById('iaWaitingApplicant');
    const slot = document.getElementById('iaAssignmentSlot');
    const message = document.getElementById('iaAssignmentMessage');
    const button = form.querySelector('button[type="submit"]');

    applicant.replaceChildren(new Option('Select an applicant', ''));
    slot.replaceChildren(new Option('Select a slot', ''));

    for (const application of data.awaiting_applications) {
        applicant.add(new Option(
            `Application #${application.application_id}`,
            application.application_id
        ));
    }

    const availableSlots = data.slots.filter(item =>
        item.assigned_application_ids.length < Number(item.applicant_limit)
    );

    for (const item of availableSlots) {
        const remaining =
            Number(item.applicant_limit) - item.assigned_application_ids.length;

        slot.add(new Option(
            `${item.panel_name} — ${item.scheduled_at} (${remaining} available)`,
            item.interview_slot_id
        ));
    }

    applicant.disabled = data.awaiting_applications.length === 0;
    slot.disabled = availableSlots.length === 0;
    button.disabled = applicant.disabled || slot.disabled;

    if (applicant.disabled) {
        message.textContent = 'No shortlisted applicants awaiting a slot.';
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        button.disabled = true;

        try {
            const response = await fetch(
                '/api/institution/interview-scheduling/assign',
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        application_id: Number(applicant.value),
                        interview_slot_id: Number(slot.value)
                    })
                }
            );

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message);
            }

            window.location.reload();

        } catch (error) {
            message.textContent = error.message;
            button.disabled = false;
        }
    });
}