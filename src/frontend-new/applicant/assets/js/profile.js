/* SAMS Applicant Portal — My Profile (Milestone 08)
 * !! Profile values are treated as untrusted strings and rendered only using textContent.
 * !! Passwords are POSTed only to the authenticated API, never logged or persisted locally.
 * !! This page uses the existing /api/applicant/profile and /change-password routes.
 */
(() => {
  'use strict';
  const root = document.body;
  if (root.dataset.applicantView !== 'profile') return;

  const $ = id => document.getElementById(id);
  const endpoints = {
    profile: root.dataset.apiProfile || '/api/applicant/profile',
    password: root.dataset.apiChangePassword || '/api/applicant/change-password',
    children: root.dataset.apiChildren || '/api/applicant/children'
  };
  const loginUrl = root.dataset.loginUrl || '/frontend-new/auth/login.php';
  const state = { profile: null, saving: false, passwordSaving: false, loading: false };
  const text = value => value === null || value === undefined ? '' : String(value).trim();
  const value = raw => text(raw) || 'Not provided';
  const setText = (id, content) => { const el = $(id); if (el) el.textContent = content; };
  const show = (id, visible) => { const el = $(id); if (el) el.hidden = !visible; };

  async function api(url, method = 'GET', formData = null) {
    let response;
    try {
      response = await fetch(url, {
        method, credentials: 'same-origin', cache: 'no-store',
        headers: {Accept: 'application/json', ...(method !== 'GET' ? window.SAMSApplicantSecurity.headers() : {})},
        ...(formData ? {body: formData} : {})
      });
    } catch {
      throw new Error('Unable to reach SAMS. Check your connection and retry.');
    }
    if (response.status === 401) {
      window.location.replace(loginUrl);
      throw new Error('Session expired. Sign in again.');
    }
    if (!(response.headers.get('content-type') || '').includes('application/json')) {
      throw new Error(`Unexpected server response (HTTP ${response.status}).`);
    }
    let json;
    try { json = await response.json(); }
    catch { throw new Error('The server returned an invalid JSON response.'); }
    if (!response.ok || json?.success !== true) {
      throw new Error(text(json?.message) || `Request failed (HTTP ${response.status}).`);
    }
    return json.data;
  }

  function setMessage(id, message, error = false) {
    const el = $(id);
    if (!el) return;
    el.textContent = message || '';
    el.classList.toggle('is-error', Boolean(error));
    el.hidden = !message;
  }

  function initialsOf(name) {
    return text(name).split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0].toUpperCase()).join('') || 'PG';
  }

  function updateIdentity(name) {
    const initials = initialsOf(name);
    ['sidebarAvatar', 'topbarAvatar', 'profileAvatar'].forEach(id => setText(id, initials));
    ['sidebarAccountName', 'topbarAccountName'].forEach(id => setText(id, name));
  }

  function statusFor(row) {
    if (Number(row.is_active) !== 1) {
      return {label:'Inactive', heading:'Inactive Account', description:'Your account is currently inactive.', className:'is-pending'};
    }
    const verification = text(row.verification_status).toLowerCase();
    if (verification === 'verified') {
      return {label:'Verified', heading:'Verified Account', description:'Your applicant verification status is recorded as verified.', className:'is-verified'};
    }
    if (verification === 'pending') {
      return {label:'Verification Pending', heading:'Verification Pending', description:'Your applicant verification has not yet been completed.', className:'is-pending'};
    }
    // For installations without the optional backend patch: do not invent verification.
    return {label:'Active', heading:'Active Account', description:'Your account is active. Verification status is not available from this API.', className:''};
  }

  function updateProfile(row) {
    state.profile = row;
    const fullName = value(row.full_name);
    const status = statusFor(row);
    setText('profileDisplayName', fullName);
    setText('profileFullName', fullName);
    setText('profileNic', value(row.nic));
    setText('profilePhone', value(row.phone));
    setText('profileEmail', value(row.email));
    setText('profileAddress', value(row.address));
    setText('profileRegistered', value(row.created_at));
    setText('profileUpdated', value(row.updated_at));
    setText('profileStatus', status.label);
    setText('profileStatusHeadline', status.heading);
    setText('profileStatusDescription', status.description);
    setText('profileEmailVerification', !('email_verified_at' in row) ? 'Not available' : row.email_verified_at ? 'Verified' : 'Not verified');
    setText('profilePhoneVerification', !('phone_verified_at' in row) ? 'Not available' : row.phone_verified_at ? 'Verified' : 'Not verified');
    $('profileStatus').className = `profile-status ${status.className}`.trim();
    $('profileStatusBox').className = `profile-account-state ${status.className}`.trim();
    updateIdentity(fullName);
    fillEditForm();
  }

  function fillEditForm() {
    const row = state.profile;
    if (!row) return;
    $('profileEditName').value = text(row.full_name);
    $('profileEditNic').value = text(row.nic);
    $('profileEditEmail').value = text(row.email);
    $('profileEditPhone').value = text(row.phone);
    $('profileEditAddress').value = text(row.address);
  }

  async function loadProfile() {
    if (state.loading) return;
    state.loading = true;
    show('profileLoading', true);
    show('profileLoadError', false);
    try {
      const profile = await api(endpoints.profile);
      if (!profile || typeof profile !== 'object' || Array.isArray(profile)) {
        throw new Error('The server returned incomplete profile information.');
      }
      updateProfile(profile);
      show('profileContent', true);
    } catch (err) {
      setText('profileLoadErrorText', err.message || 'Unable to load your profile.');
      show('profileLoadError', true);
      if (!state.profile) show('profileContent', false);
    } finally {
      show('profileLoading', false);
      state.loading = false;
    }
  }

  async function loadChildren() {
    try {
      const records = await api(endpoints.children);
      if (!Array.isArray(records)) throw new Error('Unexpected children list.');
      const target = $('profileChildrenList');
      target.replaceChildren();
      setText('profileChildrenCount', `${records.length} linked child${records.length === 1 ? '' : 'ren'}`);
      if (!records.length) {
        const p = document.createElement('p'); p.className = 'profile-empty';
        p.textContent = 'No children are linked to this account yet.';
        target.append(p);
        return;
      }
      for (const child of records) {
        const item = document.createElement('div'); item.className = 'profile-child';
        const name = document.createElement('span'); name.className = 'profile-child-name';
        name.textContent = [child.first_name, child.last_name].map(text).filter(Boolean).join(' ') || 'Unnamed child';
        item.append(name);
        const id = Number(child.id);
        if (Number.isSafeInteger(id) && id > 0) {
          const link = document.createElement('a'); link.className = 'profile-child-link';
          link.href = `/frontend-new/applicant/child-details.php?id=${encodeURIComponent(String(id))}`;
          link.textContent = 'View Details';
          item.append(link);
        }
        target.append(item);
      }
    } catch (err) {
      setText('profileChildrenCount', 'Unable to load linked children.');
      const target = $('profileChildrenList');
      target.replaceChildren();
      const p = document.createElement('p'); p.className = 'profile-empty';
      p.textContent = err.message || 'Unable to load children.';
      target.append(p);
    }
  }

  function setEditMode(editing) {
    if (state.saving) return;
    if (editing) { fillEditForm(); setMessage('profileEditMessage', ''); }
    show('profileEditPanel', editing);
    if (editing) $('profileEditName').focus();
    else $('profileEditToggle').focus();
  }

  $('profileEditToggle').addEventListener('click', () => setEditMode(true));
  $('profileEditCancel').addEventListener('click', () => setEditMode(false));
  $('profileRetry').addEventListener('click', loadProfile);

  $('profileEditForm').addEventListener('submit', async event => {
    event.preventDefault();
    if (state.saving || !state.profile) return;
    const fullName = $('profileEditName').value.trim();
    const phone = $('profileEditPhone').value.trim();
    const email = $('profileEditEmail').value.trim();
    const address = $('profileEditAddress').value.trim();
    if (!fullName || !email || !address || !/^\d{10}$/.test(phone) || !$('profileEditEmail').checkValidity()) {
      setMessage('profileEditMessage', 'Enter your full name, valid email, 10-digit phone number and address.', true);
      return;
    }
    if (new TextEncoder().encode(fullName).length > 150 ||
        new TextEncoder().encode(email).length > 150 ||
        new TextEncoder().encode(address).length > 255) {
      setMessage('profileEditMessage', 'One or more fields exceed the database length limit.', true);
      return;
    }
    state.saving = true;
    $('profileSaveButton').disabled = true;
    $('profileEditCancel').disabled = true;
    setMessage('profileEditMessage', 'Saving changes…');
    let saveCompleted = false;
    try {
      const form = new FormData();
      form.set('full_name', fullName);
      form.set('email', email);
      form.set('phone', phone);
      form.set('address', address);
      await api(endpoints.profile, 'POST', form);
      saveCompleted = true;
      // Reload server-owned state instead of optimistically claiming unsaved fields.
      const updated = await api(endpoints.profile);
      updateProfile(updated);
      setMessage('profileEditMessage', 'Changes saved successfully.');
      window.SAMSApplicantNavigation?.notify('Profile updated successfully.');
      show('profileEditPanel', false);
      $('profileEditToggle').focus();
    } catch (err) {
      setMessage('profileEditMessage', saveCompleted
        ? 'Changes were saved, but your profile could not be refreshed. Reload the page to verify.'
        : (err.message || 'Could not save profile.'), true);
    } finally {
      state.saving = false;
      $('profileSaveButton').disabled = false;
      $('profileEditCancel').disabled = false;
    }
  });

  $('profilePasswordForm').addEventListener('submit', async event => {
    event.preventDefault();
    if (state.passwordSaving) return;
    const current = $('profileCurrentPassword').value;
    const next = $('profileNewPassword').value;
    const confirmation = $('profileConfirmPassword').value;
    if (!current || next.length < 8 || next !== confirmation) {
      setMessage('profilePasswordMessage', 'Enter the current password, a new password of at least 8 characters and a matching confirmation.', true);
      return;
    }
    if (next === current) {
      setMessage('profilePasswordMessage', 'Your new password must differ from your current password.', true);
      return;
    }
    state.passwordSaving = true;
    $('profilePasswordButton').disabled = true;
    setMessage('profilePasswordMessage', 'Updating password…');
    try {
      const form = new FormData();
      form.set('current_password', current);
      form.set('new_password', next);
      form.set('confirm_password', confirmation);
      await api(endpoints.password, 'POST', form);
      $('profilePasswordForm').reset();
      setMessage('profilePasswordMessage', 'Password changed. Please sign in again.');
      window.location.assign(loginUrl);
      window.SAMSApplicantNavigation?.notify('Your password was changed.');
    } catch (err) {
      setMessage('profilePasswordMessage', err.message || 'Could not change password.', true);
    } finally {
      // Explicitly clear sensitive values even after a failure.
      $('profileCurrentPassword').value = '';
      $('profileNewPassword').value = '';
      $('profileConfirmPassword').value = '';
      state.passwordSaving = false;
      $('profilePasswordButton').disabled = false;
    }
  });

  loadProfile().then(() => { if (state.profile) loadChildren(); });
})();
