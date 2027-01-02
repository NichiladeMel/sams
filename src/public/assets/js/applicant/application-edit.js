/* Full Edit: render untrusted API text using textContent, never HTML injection. */
(() => {
  'use strict';
  if (document.body.dataset.applicantView !== 'application-edit') return;
  const $ = id => document.getElementById(id);
  const applicationId = Number(document.body.dataset.applicationId);
  const endpoint = `/api/applicant/applications-v2/${encodeURIComponent(applicationId)}/edit`;
  const state = { config: null, schools: [], categories: [], csrf: '', saving: false };
  const selected = { preferences: [], categories: [], details: {} };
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
  function renderSchools() {
    const c = state.config;
    const target = $('editSchools'); target.replaceChildren();
    const query = $('editSchoolSearch').value.trim().toLowerCase();
    $('editSchoolLimit').textContent = `Select up to ${c.max_school_preferences} schools in priority order.`;
    for (const school of c.schools.filter(s => `${s.name} ${s.address || ''}`.toLowerCase().includes(query))) {
      const label = elem('label', 'edit-choice');
      const checkbox = elem('input'); checkbox.type = 'checkbox';
      checkbox.checked = selected.preferences.includes(Number(school.id));
      checkbox.disabled = !checkbox.checked && selected.preferences.length >= Number(c.max_school_preferences);
      checkbox.addEventListener('change', () => {
        const id = Number(school.id);
        if (checkbox.checked) {
          if (selected.preferences.length < Number(c.max_school_preferences)) selected.preferences.push(id);
        } else selected.preferences = selected.preferences.filter(item => item !== id);
        renderSchools(); renderRanks();
      });
      const text = elem('span'); text.append(elem('strong', '', school.name));
      if (school.address) text.append(elem('small', '', school.address));
      label.append(checkbox, text); target.append(label);
    }
    if (!target.childNodes.length) target.append(elem('p', 'apps-muted', 'No matching schools.'));
  }
  function renderRanks() {
    const target = $('editRanks'); target.replaceChildren();
    for (const [index, id] of selected.preferences.entries()) {
      const row = elem('div', 'edit-rank');
      row.append(elem('strong', '', `${index + 1}. ${state.config.schools.find(s => Number(s.id) === id)?.name || 'School'}`));
      const actions = elem('span');
      for (const direction of [-1, 1]) {
        const button = elem('button', '', direction === -1 ? '↑' : '↓');
        button.type = 'button'; button.disabled = index + direction < 0 || index + direction >= selected.preferences.length;
        button.addEventListener('click', () => {
          [selected.preferences[index], selected.preferences[index + direction]] =
            [selected.preferences[index + direction], selected.preferences[index]];
          renderRanks();
        });
        actions.append(button);
      }
      row.append(actions); target.append(row);
    }
  }
  function activeFields() {
    const forms = new Set(state.config.categories.filter(category => selected.categories.includes(Number(category.id))).map(category => Number(category.form_id)));
    const all = [...state.config.fields.form_fields, ...state.config.fields.document_fields];
    return all.filter(field => field.forms.some(form => form.is_common || forms.has(Number(form.id))))
      .map(field => ({...field, required: field.forms.some(form =>
        (form.is_common || forms.has(Number(form.id))) && form.is_required)}));
  }
  function renderCategories() {
    const target = $('editCategories'); target.replaceChildren();
    for (const category of state.config.categories) {
      const label = elem('label', 'edit-choice');
      const box = elem('input'); box.type = 'checkbox';
      box.checked = selected.categories.includes(Number(category.id));
      box.addEventListener('change', () => {
        const id = Number(category.id);
        selected.categories = box.checked ? [...selected.categories, id] : selected.categories.filter(x => x !== id);
        renderAnswers(); renderDocuments();
      });
      label.append(box, elem('span', '', category.name)); target.append(label);
    }
  }
  function renderAnswers() {
    const target = $('editAnswers'); target.replaceChildren();
    for (const field of activeFields().filter(x => x.type === 'data')) {
      const label = elem('label', 'edit-field'); label.append(elem('span', '', field.label + (field.required ? ' *' : '')));
      let input;
      if (field.data_type === 'select' && field.options?.length) {
        input = elem('select');
        const blank = elem('option', '', 'Select'); blank.value = ''; input.append(blank);
        field.options.forEach(option => { const item = elem('option', '', option); item.value = option; input.append(item); });
      } else {
        input = elem('input'); input.type = ['number', 'date', 'email'].includes(field.data_type) ? field.data_type : 'text';
        input.maxLength = 500;
      }
      input.required = !!field.required;
      input.value = selected.details[field.id] ?? '';
      input.addEventListener('input', () => { selected.details[field.id] = input.value; });
      input.dataset.fieldId = field.id;
      label.append(input); target.append(label);
    }
    if (!target.childNodes.length) target.append(elem('p', 'apps-muted', 'No answers are required.'));
  }
  function renderDocuments() {
    const target = $('editDocuments'); target.replaceChildren();
    for (const field of activeFields().filter(x => x.type === 'document')) {
      const label = elem('label', 'edit-field');
      label.append(elem('span', '', field.label + (field.required ? ' *' : '')));
      const current = state.config.selected.documents[field.id];
      if (current?.has_file) {
        const link = elem('a', '', 'View current document');
        link.href = `/api/applicant/applications-v2/${applicationId}/document?field_id=${field.id}`;
        link.target = '_blank'; link.rel = 'noopener noreferrer'; label.append(link);
      }
      const input = elem('input'); input.type = 'file'; input.dataset.documentId = field.id;
      input.accept = field.accepted_types || '.pdf,.jpg,.png';
      input.required = !!field.required && !current?.has_file;
      label.append(input); target.append(label);
    }
    if (!target.childNodes.length) target.append(elem('p', 'apps-muted', 'No documents required.'));
  }
  function render() {
    selected.preferences = (state.config.selected.preferences || []).map(Number);
    selected.categories = (state.config.selected.categories || []).map(Number);
    selected.details = {...state.config.selected.details};
    $('editChild').replaceChildren(elem('div', '', `Child: ${state.config.child_name}`));
    $('editSchoolSearch').addEventListener('input', renderSchools);
    renderSchools(); renderRanks(); renderCategories(); renderAnswers(); renderDocuments();
  }
  $('editForm').addEventListener('submit', async event => {
    event.preventDefault(); if (state.saving) return;
    if (!state.config?.permissions?.can_edit_full) { showError('Editing is unavailable.'); return; }
    showError('');
    if (!selected.preferences.length || selected.preferences.length > Number(state.config.max_school_preferences)) {
      showError('Please select schools within the allowed preference limit.'); return;
    }
    if (!selected.categories.length) { showError('Choose at least one admission category.'); return; }
    if (!$('editForm').reportValidity()) return;
    const data = new FormData();
    data.append('preferences', JSON.stringify(selected.preferences));
    data.append('categories', JSON.stringify(selected.categories));
    const details = {};
    for (const field of activeFields().filter(x => x.type === 'data')) {
      details[field.id] = String(selected.details[field.id] ?? '').trim();
    }
    data.append('details', JSON.stringify(details));
    const allowedMimes = new Set(['application/pdf', 'image/jpeg', 'image/png']);
    for (const input of $('editDocuments').querySelectorAll('input[data-document-id]')) {
      const file = input.files?.[0]; if (!file) continue;
      if (file.size < 1 || file.size > 5242880 || !allowedMimes.has(file.type)) {
        showError('Use PDF, JPEG or PNG files up to 5 MB.'); return;
      }
      data.append(`document_${input.dataset.documentId}`, file, file.name);
    }
    state.saving = true; $('editSave').disabled = true;
    try {
      await api({method: 'POST', headers: {'X-CSRF-Token': state.csrf}, body: data});
      location.assign(`/applicant/applications/${applicationId}`);
    } catch (error) {
      showError(error.message); state.saving = false; $('editSave').disabled = false;
    }
  });
  load();
})();
