/* Full Edit: render untrusted API text using textContent, never HTML injection. */
(() => {
  'use strict';
  if (document.body.dataset.applicantView !== 'application-edit') return;
  const $ = id => document.getElementById(id);
  const applicationId = Number(document.body.dataset.applicationId);
  const endpoint = `/api/applicant/applications-v2/${encodeURIComponent(applicationId)}/edit`;
  const state = { config: null, schools: [], categories: [], csrf: '', saving: false };
  const elem = (tag, className = '', label) => {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (label !== undefined) node.textContent = String(label ?? '');
    return node;
  };
  const showError = message => {
    $('editError').textContent = message || '';
    $('editError').hidden = !message;
  };
  async function api(options = {}) {
    const response = await fetch(endpoint, {
      credentials: 'same-origin', cache: 'no-store',
      headers: { Accept: 'application/json', ...(options.headers || {}) },
      ...options,
    });
    if (response.status === 401) {
      location.assign('/login');
      throw new Error('Session expired. Please sign in again.');
    }
    if (!response.headers.get('Content-Type')?.includes('application/json')) {
      throw new Error(`Unexpected server response (${response.status}).`);
    }
    const result = await response.json();
    if (!response.ok || result.success !== true) throw new Error(result.message || 'Unable to update application.');
    return { data: result.data, response };
  }
  async function load() {
    if (!Number.isSafeInteger(applicationId) || applicationId < 1) { showError('Invalid application ID.'); return; }
    try {
      const {data, response} = await api();
      state.config = data;
      state.csrf = response.headers.get('X-CSRF-Token') || '';
      $('editTitle').textContent = `APP-${applicationId} · ${data.round_name}`;
      $('editStatus').textContent = data.permissions.can_edit_full
        ? `Editing permitted until ${data.permissions.editable_until} (server time).`
        : data.permissions.reason || 'Editing is unavailable.';
      render();
      $('editForm').hidden = false;
      if (!data.permissions.can_edit_full) {
        for (const input of $('editForm').querySelectorAll('input, select, textarea, button')) input.disabled = true;
      }
    } catch (error) { showError(error.message); }
  }
  function render() {
    // Each panel is implemented in a focused commit below.
  }
  load();
})();
