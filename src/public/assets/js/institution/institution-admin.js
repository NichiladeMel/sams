document.addEventListener('DOMContentLoaded', () => {

    iaLoadTopbar();

    if (document.body.dataset.iaPage === 'board-member-onboarding') {
        iaInitBoardMemberOnboarding();
    } else if (document.body.dataset.iaPage === 'board-member-management') {
        iaInitBoardMemberManagement();
    } else if (document.body.dataset.iaPage === 'institution-profile') {
        iaInitInstitutionProfile();
    }

});



function iaEscapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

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
