/*
 * SAMS Applicant Portal: My Children (new frontend only).
 * !! The authenticated server is authoritative for ownership and validation.
 * !! Every API value is rendered through textContent, never innerHTML.
 */
(() => {
  'use strict';

  const body = document.body;
  const page = body.dataset.applicantView;
  const endpoint = body.dataset.apiChildren || '/api/applicant/children';
  const meEndpoint = body.dataset.apiDashboard || '/api/applicant/dashboard-v2';
  const loginUrl = body.dataset.loginUrl || '/login';
  const iconHref = '/assets/images/applicant/icons.svg#';
  const childrenUrl = '/applicant/children';
  const detailsUrl = (id) => `/applicant/children/${encodeURIComponent(id)}`;
  const editUrl = (id) => `/applicant/children/${encodeURIComponent(id)}/edit`;
  const byId = (id) => document.getElementById(id);

  let children = [];
  let selectedChild = null;
  let submitting = false;
  let csrfToken = '';

  function create(tag, className = '', text) {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (text !== undefined) element.textContent = String(text);
    return element;
  }

  function icon(name) {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('class', 'icon');
    svg.setAttribute('aria-hidden', 'true');
    const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
    use.setAttribute('href', iconHref + name);
    svg.append(use);
    return svg;
  }

  function fullName(child) { return [child.first_name, child.last_name].filter(Boolean).join(' ') || 'Unnamed child'; }
  function printable(value, fallback = 'Not recorded') {
    return value === null || value === undefined || String(value).trim() === '' ? fallback : String(value);
  }
  function dateOfBirth(raw) {
    if (typeof raw !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(raw.slice(0, 10))) return printable(raw);
    const [year, month, day] = raw.slice(0, 10).split('-').map(Number);
    const parsed = new Date(year, month - 1, day);
    if (parsed.getFullYear() !== year || parsed.getMonth() !== month - 1 || parsed.getDate() !== day) return raw;
    return new Intl.DateTimeFormat('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }).format(parsed);
  }

  function invalidId() {
    const match = window.location.pathname.match(/^\/applicant\/children\/([1-9]\d*)(?:\/edit)?\/?$/);
    const id = match?.[1];
    return !id || !Number.isSafeInteger(Number(id)) ? null : Number(id);
  }

  async function request(method = 'GET', data) {
    const options = {
      method,
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { Accept: 'application/json', ...(method !== 'GET' ? { 'X-CSRF-Token': csrfToken } : {}) }
    };
    if (data) {
      options.headers['Content-Type'] = 'application/x-www-form-urlencoded;charset=UTF-8';
      options.body = data.toString();
    }
    let response;
    try { response = await fetch(endpoint, options); }
    catch { throw new Error('Unable to reach SAMS. Check your connection and try again.'); }
    if (response.ok && method === 'GET') {
      csrfToken = response.headers.get('X-CSRF-Token') || '';
    }
    if (response.status === 401) {
      window.location.replace(loginUrl);
      throw new Error('Your session has expired. Redirecting to login…');
    }
    const type = response.headers.get('content-type') || '';
    if (!type.includes('application/json')) throw new Error(`Unexpected server response (HTTP ${response.status}).`);
    let result;
    try { result = await response.json(); }
    catch { throw new Error('SAMS returned invalid JSON.'); }
    if (!response.ok || result.success !== true) {
      throw new Error(printable(result.message, `Request failed (HTTP ${response.status}).`));
    }
    return result.data;
  }

  async function loadChildren() {
    const data = await request();
    if (!Array.isArray(data)) throw new Error('Unexpected children response from SAMS.');
    children = data;
    return data;
  }

  // Loads only the applicant name; Child CRUD does not depend on this cosmetic request.
  async function loadApplicantIdentity() {
    try {
      const response = await fetch(meEndpoint, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } });
      if (response.status === 401) return;
      const result = await response.json();
      if (!response.ok || result.success !== true) return;
      const name = printable(result.data?.applicant?.full_name, 'Parent / Guardian');
      const initials = name.split(/\s+/).slice(0, 2).map(word => word[0]?.toUpperCase()).filter(Boolean).join('') || 'PG';
      for (const id of ['sidebarAccountName', 'topbarAccountName']) if (byId(id)) byId(id).textContent = name;
      for (const id of ['sidebarAvatar', 'topbarAvatar']) if (byId(id)) byId(id).textContent = initials;
    } catch { /* Existing placeholder identity remains until the endpoint recovers. */ }
  }

  function report(id, text) {
    const panel = byId(id);
    if (!panel) return;
    panel.hidden = !text;
    const label = panel.querySelector('p');
    if (label) label.textContent = text || '';
  }

  function childStatus(child) {
    const status = printable(child.application_status, 'No Application');
    return { text: status, className: /enrolled/i.test(status) ? 'is-good' : /draft|review|submitted/i.test(status) ? 'is-waiting' : 'is-neutral' };
  }

  function listCard(child) {
    const article = create('article', 'registered-child-card');
    const avatar = create('span', 'child-list-avatar');
    avatar.append(icon('user-round'));
    const info = create('div', 'child-list-info');
    info.append(create('h3', '', fullName(child)));
    const details = create('div', 'child-list-details');
    details.append(create('span', '', `Date of birth: ${dateOfBirth(child.dob)}`));
    details.append(create('span', '', `Birth certificate: ${printable(child.birth_certificate_no)}`));
    details.append(create('span', '', `Gender: ${printable(child.gender)}`));
    info.append(details);
    const status = childStatus(child);
    const badge = create('span', `child-status ${status.className}`, status.text);
    const actions = create('div', 'child-list-actions');
    const view = create('a', 'btn btn-outline', 'View Details');
    view.href = detailsUrl(child.id);
    const edit = create('a', 'btn btn-primary', 'Edit');
    edit.href = editUrl(child.id);
    actions.append(view, edit);
    article.append(avatar, info, badge, actions);
    return article;
  }

  function renderList(value) {
    const list = byId('registeredChildrenList');
    if (!list) return;
    list.replaceChildren();
    const term = value.toLocaleLowerCase().trim();
    const matching = children.filter(child => fullName(child).toLocaleLowerCase().includes(term));
    if (!matching.length) {
      const panel = create('div', 'children-empty');
      panel.append(create('h3', '', children.length && term ? 'No matching children' : 'No children registered yet'));
      panel.append(create('p', '', children.length && term ? 'Try another search term.' : 'Register your first child to get started.'));
      if (!children.length) { const add = create('a', 'btn btn-primary', 'Add Child'); add.href = '/applicant/children/add'; panel.append(add); }
      list.append(panel);
    } else {
      for (const child of matching) list.append(listCard(child));
    }
    list.setAttribute('aria-busy', 'false');
  }

  async function initList() {
    byId('childSearch')?.addEventListener('input', event => renderList(event.currentTarget.value));
    const reload = async () => {
      report('childrenAlert', '');
      byId('registeredChildrenList').setAttribute('aria-busy', 'true');
      try {
        await loadChildren();
        byId('childrenCount').textContent = String(children.length);
        renderList(byId('childSearch').value);
      } catch (error) {
        byId('registeredChildrenList').replaceChildren(create('p', 'children-empty', 'Children could not be loaded.'));
        byId('registeredChildrenList').setAttribute('aria-busy', 'false');
        byId('childrenCount').textContent = '—';
        report('childrenAlert', error.message);
      }
    };
    byId('retryChildren')?.addEventListener('click', reload);
    await reload();
  }

  function setField(form, name, value) {
    const field = form.elements.namedItem(name);
    if (field) field.value = value === null || value === undefined ? '' : String(value);
  }
  function hydrateForm(form, child) {
    for (const name of ['first_name', 'last_name', 'dob', 'birth_certificate_no', 'religion']) setField(form, name, child[name]);
    setField(form, 'gender', child.gender === 'Male' ? 'M' : child.gender === 'Female' ? 'F' : child.gender);
    setField(form, 'relationship', child.relationship === 'Mother' ? 'M' : child.relationship === 'Father' ? 'F' : child.relationship === 'Guardian' ? 'G' : child.relationship);
    form.elements.namedItem('is_primary_guardian').checked = Number(child.is_primary_guardian) === 1;
  }

  async function initForm() {
    const form = byId('childForm');
    const edit = page === 'child-edit';
    const id = edit ? invalidId() : null;
    const today = new Date();
    byId('childDob').max = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
    if (edit && id === null) {
      report('childFormAlert', 'Invalid child ID. Return to My Children and choose a child to edit.');
      form.hidden = true;
      return;
    }
    if (!edit) {
      try { await loadChildren(); }
      catch (error) { report('childFormAlert', error.message); form.hidden = true; return; }
    }
    if (edit) {
      form.hidden = true;
      try {
        await loadChildren();
        selectedChild = children.find(child => Number(child.id) === id) || null;
        if (!selectedChild) throw new Error('Child not found or not linked to your account.');
        hydrateForm(form, selectedChild);
        byId('cancelChildForm').href = detailsUrl(id);
        form.hidden = false;
      } catch (error) { report('childFormAlert', error.message); return; }
      byId('resetChildForm').addEventListener('click', event => {
        event.preventDefault();
        hydrateForm(form, selectedChild);
        report('childFormAlert', '');
      });
    }
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (submitting || !form.reportValidity()) return;
      report('childFormAlert', '');
      submitting = true;
      const button = byId('saveChildButton');
      const originalLabel = edit ? 'Save Changes' : 'Save Child';
      button.disabled = true;
      byId('saveChildLabel').textContent = 'Saving…';
      try {
        if (!csrfToken) throw new Error('Security token missing. Reload this page and try again.');
        const fields = new URLSearchParams(new FormData(form));
        fields.set('action', edit ? 'edit' : 'add');
        if (edit) fields.set('child_id', String(id));
        const data = await request('POST', fields);
        const savedId = edit ? id : Number(data?.child_id);
        if (!Number.isSafeInteger(savedId) || savedId < 1) throw new Error('Saved, but SAMS did not return a valid child ID. Check My Children before trying again.');
        window.location.assign(detailsUrl(savedId));
      } catch (error) {
        report('childFormAlert', error.message);
        button.disabled = false;
        byId('saveChildLabel').textContent = originalLabel;
        submitting = false;
      }
    });
  }

  function detailRow(label, text) {
    const row = create('div', 'child-detail-row');
    row.append(create('dt', '', label), create('dd', '', printable(text)));
    return row;
  }

  function detailsCard(child) {
    const section = create('section', 'child-details-card');
    section.append(create('h2', '', 'Child Summary'));
    const heading = create('div', 'child-details-person');
    const avatar = create('span', 'child-list-avatar');
    avatar.append(icon('user-round'));
    const nameAndStatus = create('div');
    nameAndStatus.append(create('h3', '', fullName(child)));
    nameAndStatus.append(create('p', '', `Child ID: ${child.id}`));
    heading.append(avatar, nameAndStatus);
    section.append(heading);
    const fields = create('dl', 'child-detail-list');
    for (const [label, text] of [
      ['Date of birth', dateOfBirth(child.dob)],
      ['Gender', child.gender],
      ['Birth certificate number', child.birth_certificate_no],
      ['Religion', ({ B:'Buddhist', C:'Christian', M:'Muslim', H:'Hindu', O:'Other' })[child.religion] || child.religion],
      ['Applicant relationship', child.relationship],
      ['Primary guardian', Number(child.is_primary_guardian) === 1 ? 'Yes' : 'No'],
      ['Application status', child.application_status || 'No Application'],
      ['Linked application ID', child.application_id || 'None']
    ]) fields.append(detailRow(label, text));
    section.append(fields);
    return section;
  }

  async function initDetails() {
    const id = invalidId();
    if (id === null) { report('childDetailsAlert', 'Invalid child ID.'); byId('childDetailsContent').replaceChildren(); return; }
    try {
      await loadChildren();
      selectedChild = children.find(child => Number(child.id) === id) || null;
      if (!selectedChild) throw new Error('Child not found or not linked to your account.');
      const content = byId('childDetailsContent');
      const actions = create('aside', 'child-details-card child-details-actions');
      actions.append(create('h2', '', 'Quick Actions'));
      const edit = create('a', 'btn btn-primary', 'Edit Child Details');
      edit.href = editUrl(id);
      const back = create('a', 'btn btn-outline', 'Back to My Children');
      back.href = childrenUrl;
      const remove = create('button', 'btn btn-danger-outline', 'Remove Child');
      remove.type = 'button';
      remove.id = 'openDeleteChild';
      remove.addEventListener('click', () => byId('deleteChildDialog').showModal());
      actions.append(edit, back, remove);
      const note = create('p', 'details-disclaimer', 'Address and supporting documents are not part of the current child record. Application records are managed separately.');
      actions.append(note);
      content.replaceChildren(detailsCard(selectedChild), actions);
      content.setAttribute('aria-busy', 'false');
    } catch (error) {
      byId('childDetailsContent').replaceChildren();
      report('childDetailsAlert', error.message);
    }
    const dialog = byId('deleteChildDialog');
    byId('cancelDeleteChild').addEventListener('click', () => dialog.close());
    byId('confirmDeleteChild').addEventListener('click', async () => {
      if (submitting || !selectedChild) return;
      submitting = true;
      const button = byId('confirmDeleteChild');
      button.disabled = true;
      button.textContent = 'Removing…';
      try {
        await request('POST', new URLSearchParams({ action: 'delete', child_id: String(id) }));
        dialog.close();
        window.location.assign(childrenUrl);
      } catch (error) {
        dialog.close();
        report('childDetailsAlert', error.message);
        button.disabled = false;
        button.textContent = 'Remove Child';
        submitting = false;
      }
    });
  }

  loadApplicantIdentity();
  if (page === 'children') initList();
  else if (page === 'child-add' || page === 'child-edit') initForm();
  else if (page === 'child-details') initDetails();
})();
