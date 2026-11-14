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
  const labels = ['Child', 'Answers', 'Schools', 'Categories & Documents', 'Review'];
  function childStep(panel) {
    panel.append(element('h3', '', 'Select a child'));
    panel.append(element('p', '', 'Choose a child linked to your Applicant account.'));
    const options = element('div', 'create-options');
    for (const child of state.config.children) {
      const row = element('label', 'create-option');
      const input = element('input'); input.type = 'radio'; input.name = 'createChild';
      input.value = String(child.id); input.checked = String(child.id) === state.childId;
      input.disabled = !child.eligible;
      input.addEventListener('change', () => { state.childId = input.value; });
      const content = element('span');
      content.append(element('strong', '', `${child.first_name} ${child.last_name}`), element('small', '',
        `Born ${child.dob}${child.eligible ? '' : ' — outside this round’s age range'}`));
      row.append(input, content); options.append(row);
    }
    if (!state.config.children.length) {
      panel.append(element('p', 'create-empty', 'No children registered. Add a child before applying.'));
      const link = element('a', 'btn btn-outline', 'Add Child'); link.href = '/applicant/children/add'; panel.append(link);
    } else panel.append(options);
  }
  function validateStep() {
    if (state.step === 0 && !state.config.children.some(child => String(child.id) === state.childId && child.eligible)) {
      return 'Select an eligible child to continue.';
    }
    return '';
  }
  function render() {
    const round = state.config.round_config;
    $('createRoundName').textContent = round.name;
    $('createRoundDates').textContent = `Applications: ${round.applications_open_date} to ${round.applications_close_date}`;
    $('createRoundState').textContent = round.submission_open ? 'Applications open' : 'Applications closed';
    $('createWindowNotice').hidden = Boolean(round.submission_open);
    $('createWindowNotice').textContent = round.submission_open ? '' : 'Submissions are not open. You may review requirements but cannot submit an application.';
    const progress = $('createProgress'); progress.replaceChildren();
    labels.forEach((label, index) => {
      const item = element('li', index === state.step ? 'active' : index < state.step ? 'complete' : '', `${index + 1}. ${label}`);
      if (index === state.step) item.setAttribute('aria-current', 'step');
      progress.append(item);
    });
    const panel = $('createStep'); panel.replaceChildren();
    if (state.step === 0) childStep(panel);
    $('createBack').textContent = state.step === 0 ? 'Cancel' : 'Back';
    $('createContinue').textContent = state.step === 4 ? 'Submit Application' : 'Continue';
    $('createContinue').disabled = state.posting || (state.step === 4 && !round.submission_open);
  }
  function move(delta) {
    if (state.posting) return;
    if (delta < 0 && state.step === 0) { location.assign('/applicant/applications'); return; }
    if (delta > 0) {
      const issue = validateStep(); if (issue) { error(issue); return; }
    }
    error('');
    state.step = Math.max(0, Math.min(4, state.step + delta));
    render(); window.scrollTo({ top: 0, behavior: 'auto' });
  }
  $('createBack').addEventListener('click', () => move(-1));
  $('createContinue').addEventListener('click', () => move(1));
  $('createRetry').addEventListener('click', load);
  load();
})();
