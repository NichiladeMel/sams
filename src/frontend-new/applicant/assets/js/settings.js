/* SAMS Applicant Portal — Settings & Security (Milestone 09)
 * !! Server-owned profile values are never injected through innerHTML.
 * !! Passwords are never logged, cached or stored in localStorage/sessionStorage.
 * !! No API exists for listing or remotely revoking other login sessions.
 */
(() => {
  'use strict';
  const root = document.body;
  if (root.dataset.applicantView !== 'settings') return;

  const $ = id => document.getElementById(id);
  const endpoints = {
    profile: root.dataset.apiProfile || '/api/applicant/profile',
    password: root.dataset.apiChangePassword || '/api/applicant/change-password'
  };
  const loginUrl = root.dataset.loginUrl || '/frontend-new/auth/login.php';
  const state = { profile: null, loading: false, saving: false, changingPassword: false, tab: 'account' };
  const safeText = value => value === undefined || value === null ? '' : String(value).trim();
  const output = value => safeText(value) || 'Not available';
  const setText = (id, value) => { const node = $(id); if (node) node.textContent = String(value); };
  const show = (id, visible) => { const node = $(id); if (node) node.hidden = !visible; };

  async function api(url, method = 'GET', body = undefined) {
    let response;
    try {
      response = await fetch(url, {
        method,
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {Accept: 'application/json', ...(method !== 'GET' ? window.SAMSApplicantSecurity.headers() : {})},
        ...(body ? {body} : {})
      });
    } catch {
      throw new Error('Unable to reach SAMS. Check your connection and retry.');
    }
    if (response.status === 401) {
      window.location.replace(loginUrl);
      throw new Error('Your session has expired. Please sign in again.');
    }
    if (!(response.headers.get('content-type') || '').includes('application/json')) {
      throw new Error(`Unexpected server response (HTTP ${response.status}).`);
    }
    let data;
    try { data = await response.json(); }
    catch { throw new Error('SAMS returned invalid JSON.'); }
    if (!response.ok || data?.success !== true) {
      throw new Error(safeText(data?.message) || `Request failed (HTTP ${response.status}).`);
    }
    return data.data;
  }

  function message(id, content, isError = false) {
    const el = $(id);
    if (!el) return;
    el.textContent = content;
    el.classList.toggle('is-error', isError);
    el.hidden = !content;
  }

  function initials(name) {
    return safeText(name).split(/\s+/).filter(Boolean).slice(0, 2)
      .map(word => Array.from(word)[0]?.toLocaleUpperCase() || '').join('') || 'PG';
  }

  function fillAccountForm() {
    const profile = state.profile;
    if (!profile) return;
    $('settingsFullName').value = safeText(profile.full_name);
    $('settingsNic').value = safeText(profile.nic);
    $('settingsEmail').value = safeText(profile.email);
    $('settingsPhone').value = safeText(profile.phone);
    $('settingsAddress').value = safeText(profile.address);
  }

  function verificationLabel(profile, key) {
    if (!Object.hasOwn(profile, key)) return 'Not available';
    return profile[key] ? 'Verified' : 'Not verified';
  }

  function statusFor(profile) {
    if (!Object.hasOwn(profile, 'is_active')) {
      return {heading: 'Status unavailable', detail: 'The server did not return an account activity status.', kind: ''};
    }
    if (Number(profile.is_active) !== 1) {
      return {heading: 'Inactive account', detail: 'Your account is marked inactive. Contact an administrator if this is unexpected.', kind: 'is-inactive'};
    }
    const status = safeText(profile.verification_status).toLowerCase();
    if (status === 'verified') {
      return {heading: 'Verified applicant account', detail: 'Your applicant verification status is recorded as verified.', kind: 'is-verified'};
    }
    if (status === 'pending') {
      return {heading: 'Verification pending', detail: 'Your applicant verification status is pending. This does not indicate a login security scan.', kind: 'is-pending'};
    }
    return {heading: 'Active applicant account', detail: 'Your account is active. Verification status was not provided by the API.', kind: ''};
  }

  function applyProfile(profile) {
    state.profile = profile;
    fillAccountForm();
    const status = statusFor(profile);
    for (const id of ['settingsAccountStatus', 'settingsSecurityStatus']) setText(id, status.heading);
    for (const id of ['settingsAccountStatusDetail', 'settingsSecurityStatusDetail']) setText(id, status.detail);
    for (const id of ['settingsAccountStatusBox', 'settingsSecurityStatusBox']) {
      const el = $(id);
      el.className = `settings-status ${status.kind}`.trim();
    }
    const verified = safeText(profile.verification_status).toLowerCase();
    setText('settingsVerifiedStatus', verified === 'verified' ? 'Verified' : verified === 'pending' ? 'Pending' : 'Not available');
    setText('settingsEmailVerified', verificationLabel(profile, 'email_verified_at'));
    setText('settingsPhoneVerified', verificationLabel(profile, 'phone_verified_at'));
    setText('settingsSecurityEmailVerified', verificationLabel(profile, 'email_verified_at'));
    setText('settingsSecurityPhoneVerified', verificationLabel(profile, 'phone_verified_at'));
    setText('settingsRegistered', output(profile.created_at));
    setText('settingsUpdated', output(profile.updated_at));
    const name = safeText(profile.full_name) || 'Parent / Guardian';
    for (const id of ['sidebarAccountName', 'topbarAccountName']) setText(id, name);
    for (const id of ['sidebarAvatar', 'topbarAvatar']) setText(id, initials(name));
  }

  async function loadProfile() {
    if (state.loading) return;
    state.loading = true;
    show('settingsLoading', true);
    show('settingsLoadError', false);
    try {
      const profile = await api(endpoints.profile);
      if (!profile || typeof profile !== 'object' || Array.isArray(profile)) {
        throw new Error('Incomplete account information returned by SAMS.');
      }
      applyProfile(profile);
      show('settingsContent', true);
    } catch (error) {
      setText('settingsLoadErrorText', error.message || 'Unable to load settings.');
      show('settingsLoadError', true);
      if (!state.profile) show('settingsContent', false);
    } finally {
      state.loading = false;
      show('settingsLoading', false);
    }
  }

  function switchTab(target, focus = false) {
    if (!['account', 'security'].includes(target)) return;
    state.tab = target;
    for (const name of ['account', 'security']) {
      const active = name === target;
      const button = $(`settings${name === 'account' ? 'Account' : 'Security'}Tab`);
      const panel = $(`settings${name === 'account' ? 'Account' : 'Security'}Panel`);
      button.classList.toggle('is-active', active);
      button.setAttribute('aria-selected', String(active));
      button.tabIndex = active ? 0 : -1;
      panel.hidden = !active;
    }
    if (focus) $(target === 'account' ? 'settingsAccountTab' : 'settingsSecurityTab').focus();
  }

  const tabButtons = [$('settingsAccountTab'), $('settingsSecurityTab')];
  tabButtons.forEach((tab, index) => {
    tab.addEventListener('click', () => switchTab(index === 0 ? 'account' : 'security'));
    tab.addEventListener('keydown', event => {
      if (event.key === 'ArrowRight' || event.key === 'ArrowLeft' || event.key === 'Home' || event.key === 'End') {
        event.preventDefault();
        const next = event.key === 'Home' ? 0 : event.key === 'End' ? 1 : (index + (event.key === 'ArrowRight' ? 1 : -1) + 2) % 2;
        switchTab(next === 0 ? 'account' : 'security', true);
      }
    });
  });
  $('settingsOpenSecurity').addEventListener('click', () => switchTab('security', true));
  $('settingsRetry').addEventListener('click', loadProfile);
  $('settingsResetAccount').addEventListener('click', () => {
    if (state.saving) return;
    fillAccountForm();
    message('settingsAccountMessage', 'Changes reverted to the last loaded account information.');
  });

  $('settingsAccountForm').addEventListener('submit', async event => {
    event.preventDefault();
    if (state.saving || !state.profile) return;
    const fullName = $('settingsFullName').value.trim();
    const email = $('settingsEmail').value.trim();
    const phone = $('settingsPhone').value.trim();
    const address = $('settingsAddress').value.trim();
    const byteLength = value => new TextEncoder().encode(value).length;
    if (!fullName || !email || !address || !/^\d{10}$/.test(phone) || !$('settingsEmail').checkValidity()) {
      message('settingsAccountMessage', 'Enter a full name, a valid email, a 10-digit phone number, and a postal address.', true);
      return;
    }
    if (byteLength(fullName) > 150 || byteLength(email) > 150 || byteLength(address) > 255) {
      message('settingsAccountMessage', 'A field is too long for the database. Please shorten it.', true);
      return;
    }
    state.saving = true;
    $('settingsSaveAccount').disabled = true;
    $('settingsResetAccount').disabled = true;
    message('settingsAccountMessage', 'Saving your changes…');
    let saved = false;
    try {
      const body = new FormData();
      for (const [key, value] of Object.entries({full_name: fullName, email, phone, address})) body.set(key, value);
      await api(endpoints.profile, 'POST', body);
      saved = true;
      const updated = await api(endpoints.profile);
      if (!updated || typeof updated !== 'object' || Array.isArray(updated)) throw new Error('Updated profile could not be reloaded.');
      applyProfile(updated);
      message('settingsAccountMessage', 'Account details saved successfully.');
      window.SAMSApplicantNavigation?.notify('Account details saved.');
    } catch (error) {
      message('settingsAccountMessage', saved ? 'Changes were saved, but the latest account data could not be reloaded. Please refresh.' : (error.message || 'Save failed.'), !saved);
    } finally {
      state.saving = false;
      $('settingsSaveAccount').disabled = false;
      $('settingsResetAccount').disabled = false;
    }
  });

  $('settingsPasswordForm').addEventListener('submit', async event => {
    event.preventDefault();
    if (state.changingPassword) return;
    const current = $('settingsCurrentPassword').value;
    const next = $('settingsNewPassword').value;
    const confirm = $('settingsConfirmPassword').value;
    if (!current || !next || !confirm) {
      message('settingsPasswordMessage', 'All password fields are required.', true); return;
    }
    if (next.length < 8) {
      message('settingsPasswordMessage', 'The new password must have at least 8 characters.', true); return;
    }
    if (next !== confirm) {
      message('settingsPasswordMessage', 'The new passwords do not match.', true); return;
    }
    if (current === next) {
      message('settingsPasswordMessage', 'Choose a new password different from your current password.', true); return;
    }
    state.changingPassword = true;
    $('settingsUpdatePassword').disabled = true;
    message('settingsPasswordMessage', 'Updating password…');
    try {
      const body = new FormData();
      body.set('current_password', current);
      body.set('new_password', next);
      body.set('confirm_password', confirm);
      await api(endpoints.password, 'POST', body);
      $('settingsPasswordForm').reset();
      message('settingsPasswordMessage', 'Password changed. Please sign in again.');
      window.location.assign(loginUrl);
      window.SAMSApplicantNavigation?.notify('Password updated successfully.');
    } catch (error) {
      message('settingsPasswordMessage', error.message || 'Password update failed.', true);
    } finally {
      // Never retain passwords in JS state; clear even after failed requests.
      $('settingsCurrentPassword').value = '';
      $('settingsNewPassword').value = '';
      $('settingsConfirmPassword').value = '';
      state.changingPassword = false;
      $('settingsUpdatePassword').disabled = false;
    }
  });

  $('settingsSignOut').addEventListener('click', () => {
    // Reuse the existing shared navigation sign-out handler; no new auth API.
    const logout = $('logoutButton');
    if (logout) logout.click();
    else message('settingsPasswordMessage', 'Sign-out control unavailable. Use the account menu.', true);
  });

  // Preserve a direct link from the Profile password section without adding a new API.
  if (window.location.hash === '#security') switchTab('security');
  loadProfile();
})();
