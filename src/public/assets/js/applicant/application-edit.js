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
  function render() {
    selected.preferences = (state.config.selected.preferences || []).map(Number);
    selected.categories = (state.config.selected.categories || []).map(Number);
    selected.details = {...state.config.selected.details};
    $('editChild').replaceChildren(elem('div', '', `Child: ${state.config.child_name}`));
    $('editSchoolSearch').addEventListener('input', renderSchools);
    renderSchools(); renderRanks();
  }
  load();
})();
