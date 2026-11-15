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
  function activeForms(field) {
    const categoryForms = new Set(state.config.categories
      .filter(category => state.categories.includes(Number(category.id)))
      .map(category => Number(category.form_id)));
    return (field.forms || []).filter(form => form.is_common || categoryForms.has(Number(form.id)));
  }
  function requiredField(field) { return activeForms(field).some(form => form.is_required); }
  function answersStep(panel) {
    panel.append(element('h3', '', 'Application answers'));
    panel.append(element('p', '', 'Complete the admission template fields. Fields for selected categories are shown when relevant.'));
    // Show all template questions; the server determines which are mandatory
    // after the applicant selects categories later in the wizard.
    const available = state.config.form_fields;
    if (!available.length) panel.append(element('p', 'create-empty', 'This admission round has no additional data questions.'));
    for (const field of available) {
      const wrapper = element('div', 'create-field');
      const id = `createAnswer${field.id}`;
      const label = element('label', '', `${field.label}${requiredField(field) ? ' *' : ''}`); label.htmlFor = id;
      const isSelect = field.data_type === 'select' && field.options.length > 0;
      const control = element(isSelect ? 'select' : field.data_type === 'text' ? 'textarea' : 'input');
      control.id = id; control.name = `field_${field.id}`;
      if (isSelect) {
        const blank = element('option', '', 'Select an answer'); blank.value = ''; control.append(blank);
        field.options.forEach(option => { const entry = element('option', '', option); entry.value = option; control.append(entry); });
      } else if (control.tagName === 'INPUT') {
        control.type = ['number', 'date', 'email'].includes(field.data_type) ? field.data_type : 'text';
      }
      if (field.description) wrapper.append(element('small', '', field.description));
      if (field.constraints?.match(/max:(\d+)/)) {
        const limit = Number(field.constraints.match(/max:(\d+)/)[1]);
        if (limit > 0 && limit <= 500 && control.tagName !== 'SELECT') control.maxLength = limit;
      }
      control.value = state.details[field.id] || '';
      control.addEventListener('input', () => { state.details[field.id] = control.value; });
      wrapper.prepend(label); wrapper.append(control); panel.append(wrapper);
    }
  }
  function schoolsStep(panel) {
    panel.append(element('h3', '', 'Preferred schools'));
    panel.append(element('p', '', `Select up to ${state.config.round_config.max_school_preferences} schools, ordered from most preferred.`));
    const options = element('div', 'create-options');
    const selected = element('div', 'create-field');
    const fieldLabel = element('label', '', 'School preference order');
    for (const [index, id] of state.preferences.entries()) {
      const school = state.config.schools.find(item => item.id === id);
      const entry = element('div', 'create-option', `${index + 1}. ${school?.name || id}`);
      const up = element('button', 'btn btn-outline', 'Move up'); up.type = 'button'; up.disabled = index === 0;
      up.addEventListener('click', () => { [state.preferences[index - 1], state.preferences[index]] = [state.preferences[index], state.preferences[index - 1]]; render(); });
      const remove = element('button', 'btn btn-outline', 'Remove'); remove.type = 'button';
      remove.addEventListener('click', () => { state.preferences.splice(index, 1); render(); });
      entry.append(up, remove); options.append(entry);
    }
    const select = element('select');
    select.setAttribute('aria-label', 'Add a school');
    const placeholder = element('option', '', 'Choose a school to add'); placeholder.value = ''; select.append(placeholder);
    for (const school of state.config.schools) {
      if (state.preferences.includes(school.id)) continue;
      const option = element('option', '', school.name); option.value = String(school.id); select.append(option);
    }
    select.addEventListener('change', () => {
      const id = Number(select.value);
      if (Number.isSafeInteger(id) && id > 0 && state.preferences.length < Number(state.config.round_config.max_school_preferences)) {
        state.preferences.push(id); render();
      }
    });
    select.disabled = state.preferences.length >= Number(state.config.round_config.max_school_preferences);
    selected.append(fieldLabel, select);
    if (!state.config.schools.length) panel.append(element('p', 'create-empty', 'No participating schools for this round.'));
    panel.append(options, selected);
  }
  function categoriesStep(panel) {
    panel.append(element('h3', '', 'Categories and documents'));
    panel.append(element('p', '', 'Select your admission category and upload the documents required by the selected forms.'));
    const choices = element('div', 'create-options');
    for (const category of state.config.categories) {
      const label = element('label', 'create-option');
      const input = element('input'); input.type = 'checkbox'; input.value = String(category.id);
      input.checked = state.categories.includes(category.id);
      input.addEventListener('change', () => {
        if (input.checked) state.categories.push(category.id);
        else state.categories = state.categories.filter(id => id !== category.id);
        render();
      });
      label.append(input, element('span', '', category.name)); choices.append(label);
    }
    panel.append(choices);
    for (const doc of state.config.document_fields) {
      if (!activeForms(doc).length) continue;
      const wrapper = element('div', 'create-field');
      const label = element('label', '', `${doc.label}${requiredField(doc) ? ' *' : ''}`);
      const fileInput = element('input'); fileInput.type = 'file'; fileInput.accept = doc.accepted_types || '.pdf,.jpg,.png';
      fileInput.id = `createDocument${doc.id}`; label.htmlFor = fileInput.id;
      const selectionNote = element('small', '', state.documents[doc.id] ? `Selected: ${state.documents[doc.id].name}` : '');
      fileInput.addEventListener('change', () => {
        const file = fileInput.files?.[0];
        if (!file) { delete state.documents[doc.id]; selectionNote.textContent = ''; return; }
        if (file.size < 1 || file.size > 5 * 1024 * 1024) {
          delete state.documents[doc.id]; fileInput.value = ''; selectionNote.textContent = '';
          error(`${doc.label} must be a nonempty file no larger than 5 MB.`);
          return;
        }
        state.documents[doc.id] = file;
        selectionNote.textContent = `Selected: ${file.name}`;
        error('');
      });
      wrapper.append(label, fileInput, selectionNote);
      panel.append(wrapper);
    }
  }
  function reviewStep(panel) {
    panel.append(element('h3', '', 'Review your application'));
    const review = element('div', 'create-review');
    const child = state.config.children.find(item => String(item.id) === state.childId);
    const sections = [
      ['Child', [child ? `${child.first_name} ${child.last_name}` : 'Not selected']],
      ['Schools', state.preferences.map((id, index) => `${index + 1}. ${state.config.schools.find(item => item.id === id)?.name || id}`)],
      ['Categories', state.categories.map(id => state.config.categories.find(item => item.id === id)?.name || String(id))],
      ['Answers', state.config.form_fields.filter(field => activeForms(field).length).map(field => `${field.label}: ${state.details[field.id] || 'Not provided'}`)],
      ['Documents', state.config.document_fields.filter(field => activeForms(field).length).map(field => `${field.label}: ${state.documents[field.id]?.name || 'Not provided'}`)],
    ];
    for (const [heading, lines] of sections) {
      const section = element('section'); section.append(element('h4', '', heading));
      for (const line of lines) section.append(element('p', '', line));
      review.append(section);
    }
    panel.append(review);
    const declaration = element('label', 'create-option');
    const box = element('input'); box.type = 'checkbox'; box.checked = Boolean(state.declaration);
    box.addEventListener('change', () => { state.declaration = box.checked; });
    declaration.append(box, element('span', '', 'I confirm the application details and uploaded documents are accurate.'));
    panel.append(declaration);
    panel.append(element('p', 'create-note', 'Submitting creates an official record. Changes may be restricted afterward.'));
  }
  async function submit() {
    if (state.posting || !state.config.round_config.submission_open) { error('This admission round is not open for submission.'); return; }
    if (!state.csrf) { error('Security token is missing. Reload and try again.'); return; }
    state.posting = true; render(); error('');
    const form = new FormData();
    form.set('round_id', String(state.config.round_config.admission_round_id));
    form.set('child_id', state.childId);
    form.set('preferences', JSON.stringify(state.preferences));
    form.set('categories', JSON.stringify(state.categories));
    const details = Object.fromEntries(state.config.form_fields
      .filter(field => activeForms(field).length && Object.prototype.hasOwnProperty.call(state.details, field.id))
      .map(field => [field.id, state.details[field.id]]));
    form.set('details', JSON.stringify(details));
    for (const doc of state.config.document_fields) if (activeForms(doc).length && state.documents[doc.id]) form.set(`document_${doc.id}`, state.documents[doc.id]);
    try {
      const {data} = await request({ method: 'POST', headers: { 'X-CSRF-Token': state.csrf }, body: form });
      if (!Number.isSafeInteger(Number(data?.application_id)) || Number(data.application_id) <= 0) throw new Error('Submission was recorded but its identifier was not returned. Check My Applications before retrying.');
      location.assign(`/applicant/applications/${encodeURIComponent(data.application_id)}`);
    } catch (err) { error(err.message); state.posting = false; render(); }
  }
  function validateStep() {
    if (state.step === 0 && !state.config.children.some(child => String(child.id) === state.childId && child.eligible)) {
      return 'Select an eligible child to continue.';
    }
    if (state.step === 1) {
      for (const field of state.config.form_fields) {
        if (requiredField(field) && !String(state.details[field.id] || '').trim()) return `Complete ${field.label}.`;
        if (String(state.details[field.id] || '').length > 500) return `${field.label} exceeds 500 characters.`;
      }
    }
    if (state.step === 2) {
      if (!state.preferences.length) return 'Choose at least one school.';
      if (state.preferences.length > Number(state.config.round_config.max_school_preferences)) return 'Too many schools selected.';
    }
    if (state.step === 3) {
      if (!state.categories.length) return 'Choose at least one admission category.';
      for (const doc of state.config.document_fields) {
        if (requiredField(doc) && !state.documents[doc.id]) return `Upload ${doc.label}.`;
        if (activeForms(doc).length && state.documents[doc.id]
            && (state.documents[doc.id].size < 1 || state.documents[doc.id].size > 5 * 1024 * 1024)) {
          return `${doc.label} must be a nonempty file no larger than 5 MB.`;
        }
      }
    }
    if (state.step === 4) {
      for (const field of state.config.form_fields) {
        if (requiredField(field) && !String(state.details[field.id] || '').trim()) {
          return `A selected category requires ${field.label}. Return to Answers to complete it.`;
        }
      }
      if (!state.declaration) return 'Confirm the declaration before submitting.';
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
    if (state.step === 1) answersStep(panel);
    if (state.step === 2) schoolsStep(panel);
    if (state.step === 3) categoriesStep(panel);
    if (state.step === 4) reviewStep(panel);
    $('createBack').textContent = state.step === 0 ? 'Cancel' : 'Back';
    $('createContinue').textContent = state.step === 4 ? 'Submit Application' : 'Continue';
    $('createContinue').disabled = state.posting || (state.step === 4 && !round.submission_open);
  }
  function move(delta) {
    if (state.posting) return;
    if (delta < 0 && state.step === 0) { location.assign('/applicant/applications'); return; }
    if (delta > 0) {
      const issue = validateStep(); if (issue) { error(issue); return; }
      if (state.step === 4) { submit(); return; }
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
