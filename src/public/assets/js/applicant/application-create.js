/* SAMS Applicant: application creation. The server is authoritative for validation. */
(() => {
  'use strict';
  if (document.body.dataset.applicantView !== 'application-create') return;
  const $ = id => document.getElementById(id);
  const api = '/api/applicant/application-create-v2';
  const state = { config: null, step: 0, childId: '', details: {}, preferences: [], categories: [], documents: {}, posting: false, csrf: '' };
  function element(tag, className = '', label) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (label !== undefined) node.textContent = String(label);
    return node;
  }
  function error(message) {
    $('createAlert').hidden = !message;
    $('createAlertText').textContent = message || '';
  }
  async function request(options = {}) {
    const response = await fetch(api, {
      credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json', ...(options.headers || {}) }, ...options,
    });
    if (response.status === 401) { location.assign('/login'); throw new Error('Your session expired. Sign in again.'); }
    if (!response.headers.get('content-type')?.includes('application/json')) throw new Error(`Unexpected server response (${response.status}).`);
    const payload = await response.json();
    if (!response.ok || payload.success !== true) throw new Error(payload.message || `Request failed (${response.status}).`);
    return { data: payload.data, response };
  }
  async function load() {
    error('');
    $('createLoading').hidden = false;
    $('createWizard').hidden = true;
    try {
      const {data, response} = await request();
      state.csrf = response.headers.get('X-CSRF-Token') || '';
      if (!data?.round_config || !Array.isArray(data.children) || !Array.isArray(data.schools) || !Array.isArray(data.categories)) throw new Error('Incomplete application configuration.');
      state.config = data;
      state.step = 0;
      render();
      $('createLoading').hidden = true;
      $('createWizard').hidden = false;
    } catch (err) { $('createLoading').hidden = true; error(err.message); }
  }
  function render() {} // Wizard steps are added incrementally below.
  $('createRetry').addEventListener('click', load);
  load();
})();
