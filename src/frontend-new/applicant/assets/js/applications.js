/*
 * SAMS Applicant Portal — My Applications.
 * !! The API is authoritative for ownership, admission rules and persistence.
 * !! Database values are always written using textContent, never innerHTML.
 * !! The wizard does not promise draft saving because no draft API exists.
 */
(() => {
  'use strict';
  const body = document.body;
  const page = body.dataset.applicantView;
  if (!['applications', 'application-create', 'application-details'].includes(page)) return;
  const $ = id => document.getElementById(id);
  const origin = '/frontend-new/applicant/';
  const listURL = origin + 'applications.php';
  const detailURL = id => origin + 'application-details.php?id=' + encodeURIComponent(id);
  const apiList = body.dataset.apiApplications || '/api/applicant/applications';
  const apiDetails = body.dataset.apiApplicationDetails || '/api/applicant/view-application';
  const apiCreate = body.dataset.apiApplicationCreate || '/api/applicant/create-application';
  const apiDoc = body.dataset.apiDocument || '/api/applicant/view-document';
  const loginURL = body.dataset.loginUrl || '/frontend-new/auth/login.php';
  const icons = origin + 'assets/img/icons.svg#';
  const knownMime = new Set(['application/pdf', 'image/jpeg', 'image/png']);
  const maxUpload = 5 * 1024 * 1024;

  function el(tag, className = '', content) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (content !== undefined) node.textContent = String(content ?? '');
    return node;
  }
  function icon(name) {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('class', 'icon'); svg.setAttribute('aria-hidden', 'true');
    const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
    use.setAttribute('href', icons + name); svg.append(use); return svg;
  }
  function value(input, fallback = 'Not recorded') {
    return input === undefined || input === null || String(input).trim() === '' ? fallback : String(input);
  }
  function formatDate(input) {
    if (!input) return '—';
    const s = String(input);
    const match = s.match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!match) return s;
    const [, year, month, day] = match;
    const d = new Date(Number(year), Number(month) - 1, Number(day));
    if (d.getFullYear() !== Number(year) || d.getMonth() !== Number(month) - 1 || d.getDate() !== Number(day)) return s;
    return new Intl.DateTimeFormat('en-GB', {day: '2-digit', month: 'short', year: 'numeric'}).format(d);
  }
  function statusBadge(status) {
    const label = value(status, 'Unknown');
    const lower = label.toLowerCase();
    const kind = /enrolled|accepted|submitted|complete/.test(lower) ? 'good' : /draft|progress/.test(lower) ? 'pending' : 'neutral';
    return el('span', `apps-status apps-status-${kind}`, label);
  }
  function appendLink(parent, text, href, classes = 'btn btn-outline') {
    const link = el('a', classes, text); link.href = href; parent.append(link); return link;
  }
  function message(target, text) {
    if (!target) return;
    target.replaceChildren(el('div', 'apps-empty', text));
  }
  function showError(text) {
    const wrap = $('appsError'); if (!wrap) return;
    wrap.hidden = !text;
    $('appsErrorText').textContent = String(text || '');
  }
  async function request(url, options = {}) {
    let response;
    try {
      response = await fetch(url, {
        method: 'GET', credentials: 'same-origin', cache: 'no-store',
        ...options,
        headers: {
          Accept: 'application/json',
          ...(options.headers || {}),
          ...(String(options.method || 'GET').toUpperCase() !== 'GET'
            ? window.SAMSApplicantSecurity.headers() : {})
        }
      });
    } catch { throw new Error('Unable to connect to SAMS. Check your connection and retry.'); }
    if (response.status === 401) {
      window.location.replace(loginURL);
      throw new Error('Your session has expired. Redirecting to login…');
    }
    const type = response.headers.get('content-type') || '';
    if (!type.includes('application/json')) throw new Error(`Unexpected server response (HTTP ${response.status}).`);
    let result;
    try { result = await response.json(); } catch { throw new Error('Invalid JSON received from SAMS.'); }
    if (!response.ok || result.success !== true) throw new Error(value(result.message, `Request failed (HTTP ${response.status}).`));
    return result.data;
  }
  async function loadIdentity() {
    try {
      const data = await request(body.dataset.apiMe || '/api/applicant/me');
      const name = value(data?.full_name, 'Parent / Guardian');
      const initials = name.split(/\s+/).slice(0, 2).map(part => part[0]?.toUpperCase()).filter(Boolean).join('') || 'PG';
      ['sidebarAccountName', 'topbarAccountName'].forEach(id => { if ($(id)) $(id).textContent = name; });
      ['sidebarAvatar', 'topbarAvatar'].forEach(id => { if ($(id)) $(id).textContent = initials; });
    } catch { /* Identity is cosmetic. The application request handles its own failures. */ }
  }
  loadIdentity();

  // --------------------- Applications list ---------------------
  const PAGE_SIZE = 8;
  let applications = [];
  let currentPage = 1;
  function filteredApplications() {
    const q = $('appsSearch').value.trim().toLowerCase();
    const child = $('appsChild').value;
    const status = $('appsStatus').value;
    return applications.filter(app => {
      const id = `APP-${app.application_id}`.toLowerCase();
      const schools = Array.isArray(app.preferences) ? app.preferences.join(' ') : '';
      const search = [id, app.application_id, app.child_name, app.round_name, schools].join(' ').toLowerCase();
      return (!q || search.includes(q)) && (!child || app.child_name === child) && (!status || app.status === status);
    });
  }
  function renderList() {
    const rows = $('appsRows'); if (!rows) return;
    rows.replaceChildren();
    const filtered = filteredApplications();
    const totalPages = Math.max(1, Math.ceil(filtered.length / PAGE_SIZE));
    currentPage = Math.max(1, Math.min(totalPages, currentPage));
    const part = filtered.slice((currentPage - 1) * PAGE_SIZE, currentPage * PAGE_SIZE);
    if (!part.length) {
      const tr = el('tr'); const td = el('td', 'apps-table-empty', applications.length ? 'No applications match these filters.' : 'No applications yet. Create a new application to get started.');
      td.colSpan = 7; tr.append(td); rows.append(tr);
    }
    for (const app of part) {
      const tr = el('tr');
      const idCell = el('td'); appendLink(idCell, `APP-${app.application_id}`, detailURL(app.application_id), 'apps-id-link'); tr.append(idCell);
      tr.append(el('td', '', value(app.child_name)));
      tr.append(el('td', '', value(app.round_name)));
      tr.append(el('td', '', value(Array.isArray(app.preferences) ? app.preferences[0] : null, 'No preference recorded')));
      const badge = el('td'); badge.append(statusBadge(app.status)); tr.append(badge);
      tr.append(el('td', 'apps-muted', value(app.last_updated, '—')));
      const actions = el('td'); appendLink(actions, 'View', detailURL(app.application_id)); tr.append(actions);
      rows.append(tr);
    }
    $('appsCount').textContent = filtered.length ? `Showing ${(currentPage - 1) * PAGE_SIZE + 1}–${(currentPage - 1) * PAGE_SIZE + part.length} of ${filtered.length} applications` : 'Showing 0 applications';
    $('appsPage').textContent = `${currentPage} / ${totalPages}`;
    $('appsPrevious').disabled = currentPage <= 1;
    $('appsNext').disabled = currentPage >= totalPages;
  }
  async function loadList() {
    showError('');
    const rows = $('appsRows'); rows.replaceChildren();
    const loading = el('tr'); const td = el('td', 'apps-table-empty', 'Loading applications…'); td.colSpan = 7; loading.append(td); rows.append(loading);
    try {
      const data = await request(apiList);
      if (!Array.isArray(data)) throw new Error('Invalid applications list returned by SAMS.');
      applications = data; currentPage = 1;
      for (const [id, prop, title] of [['appsChild', 'child_name', 'All Children'], ['appsStatus', 'status', 'All Statuses']]) {
        const sel = $(id); const prior = sel.value; sel.replaceChildren(el('option', '', title));
        sel.firstChild.value = '';
        const vals = [...new Set(data.map(row => row[prop]).filter(Boolean))].sort();
        vals.forEach(item => { const opt = el('option', '', item); opt.value = item; sel.append(opt); });
        if (vals.includes(prior)) sel.value = prior;
      }
      renderList();
    } catch (error) {
      showError(error.message);
      message(rows, 'Applications could not be loaded.');
      $('appsCount').textContent = 'Unavailable';
    }
  }
  if (page === 'applications') {
    $('appsRetry').addEventListener('click', loadList);
    for (const id of ['appsSearch', 'appsChild', 'appsStatus']) {
      $(id).addEventListener(id === 'appsSearch' ? 'input' : 'change', () => { currentPage = 1; renderList(); });
    }
    $('appsReset').addEventListener('click', () => {
      $('appsSearch').value = ''; $('appsChild').value = ''; $('appsStatus').value = ''; currentPage = 1; renderList();
    });
    $('appsPrevious').addEventListener('click', () => { currentPage--; renderList(); });
    $('appsNext').addEventListener('click', () => { currentPage++; renderList(); });
    loadList();
  }

  // --------------------- Application details ---------------------
  function field(parent, label, data) {
    const box = el('div'); box.append(el('dt', '', label), el('dd', '', value(data)));
    parent.append(box);
  }
  function detailItems(targetId, items, type) {
    const dest = $(targetId); dest.replaceChildren();
    if (!items.length) return message(dest, `No ${type} recorded for this application.`);
    items.forEach((item, index) => {
      const row = el('div', 'apps-detail-item');
      row.append(el('strong', '', type === 'school preferences' ? `${index + 1}. ${value(item.institution_name)}` : value(item.name)));
      if (type === 'school preferences') row.append(el('span', 'apps-muted', value(item.status, '')));
      else if (item.description) row.append(el('span', 'apps-muted', item.description));
      dest.append(row);
    });
  }
  function renderDetails(data, id) {
    if (!data || !data.summary || !data.child || !Array.isArray(data.preferences)) throw new Error('Invalid application detail response.');
    const summary = data.summary, child = data.child;
    const status = value(summary.status, 'Status unavailable');
    $('appsDetailId').textContent = `APP-${id}`;
    $('appsDetailDate').textContent = formatDate(summary.submitted_at);
    $('appsDetailStatus').textContent = status;
    $('appsDetailStatusHelp').textContent = summary.submitted_at ? 'Your application has been submitted. Review its recorded details below.' : 'This application has not been submitted.';
    const overview = $('appsDetailSummary'); overview.replaceChildren();
    field(overview, 'Application Number', `APP-${id}`);
    field(overview, 'Child', child.full_name);
    field(overview, 'Date of Birth', formatDate(child.dob));
    field(overview, 'Gender', child.gender);
    field(overview, 'Admission Round', summary.round_name);
    field(overview, 'Status', status);
    field(overview, 'Created On', formatDate(summary.created_at));
    field(overview, 'Submitted On', formatDate(summary.submitted_at));
    detailItems('appsDetailPreferences', data.preferences, 'school preferences');
    detailItems('appsDetailCategories', data.categories || [], 'admission categories');
    const responses = $('appsDetailResponses'); responses.replaceChildren();
    const dataFields = data.responses?.data_fields || [];
    if (!dataFields.length) message(responses, 'No additional answers recorded.');
    dataFields.forEach(item => field(responses, item.label, item.value));
    const docs = $('appsDetailDocuments'); docs.replaceChildren();
    const documents = data.responses?.document_fields || [];
    if (!documents.length) message(docs, 'No document fields recorded.');
    documents.forEach(doc => {
      const item = el('div', 'apps-detail-item');
      item.append(el('strong', '', value(doc.label, 'Document')));
      if (doc.has_file) {
        const url = `${apiDoc}?application_id=${encodeURIComponent(id)}&field_id=${encodeURIComponent(doc.field_id)}`;
        const a = appendLink(item, 'View file', url); a.target = '_blank'; a.rel = 'noopener noreferrer';
      } else item.append(el('span', 'apps-muted', 'No file uploaded'));
      docs.append(item);
    });
    const timeline = $('appsTimeline'); timeline.replaceChildren();
    const line = el('div', 'apps-progress-record');
    line.append(statusBadge(status));
    line.append(el('p', '', summary.submitted_at ? `Submitted ${formatDate(summary.submitted_at)}.` : 'Not submitted.'));
    timeline.append(line);
  }
  // --------------------- Submitted application lifecycle (M12) ---------------------
  const actionAPI = '/api/applicant/application-actions';
  const editAPI = '/api/applicant/edit-application-answers';
  const withdrawAPI = '/api/applicant/withdraw-application';
  let detailRecord = null;
  let busy = false;

  function openAnswerEditor() {
    if (!detailRecord) return;
    const fields = $('appsEditFields'); fields.replaceChildren();
    const answers = detailRecord.responses?.data_fields || [];
    if (!answers.length) {
      $('appsManageNotice').textContent = 'No editable answers are recorded.';
      return;
    }
    for (const field of answers) {
      const label = el('label', 'apps-field');
      label.append(el('span', '', value(field.label)));
      const input = el('input');
      input.type = 'text'; input.maxLength = 500; input.required = true;
      input.name = `field_${field.field_id}`;
      input.value = field.value === null ? '' : String(field.value);
      label.append(input); fields.append(label);
    }
    $('appsEditForm').hidden = false;
    $('appsEditAnswers').hidden = true;
    fields.querySelector('input')?.focus();
  }

  async function loadActions(id) {
    $('appsEditAnswers').hidden = true;
    $('appsWithdraw').hidden = true;
    $('appsManageNotice').textContent = 'Checking permitted actions…';
    try {
      const action = await request(`${actionAPI}?application_id=${encodeURIComponent(id)}`);
      $('appsEditAnswers').hidden = !action.can_edit_answers;
      $('appsWithdraw').hidden = !action.can_withdraw;
      $('appsManageNotice').textContent = action.can_edit_answers
        ? `Answer editing is permitted until ${value(action.editable_until)} (server time).`
        : action.can_withdraw ? 'Withdrawal is currently available; answer editing has closed.'
          : 'No changes are available for this application. Contact the responsible admissions authority for assistance.';
    } catch (error) { $('appsManageNotice').textContent = error.message; }
  }

  if (page === 'application-details') {
    $('appsPrintSummary').addEventListener('click', () => window.print());
    $('appsEditAnswers').addEventListener('click', openAnswerEditor);
    $('appsCancelEdit').addEventListener('click', () => {
      $('appsEditForm').hidden = true; $('appsEditAnswers').hidden = false;
    });
    $('appsEditForm').addEventListener('submit', async event => {
      event.preventDefault();
      if (busy || !$('appsEditForm').reportValidity()) return;
      const answers = {};
      for (const input of $('appsEditFields').querySelectorAll('input')) {
        if (!/^field_[1-9]\d*$/.test(input.name)) return;
        answers[input.name.slice(6)] = input.value.trim();
      }
      const payload = new FormData();
      payload.set('application_id', detailId);
      payload.set('details', JSON.stringify(answers));
      busy = true; $('appsSaveAnswers').disabled = true;
      try {
        await request(editAPI, {method: 'POST', body: payload});
        $('appsEditForm').hidden = true;
        await loadDetails();
        $('appsManageNotice').textContent = 'Answers saved successfully.';
      } catch (error) { $('appsManageNotice').textContent = error.message; }
      finally { busy = false; $('appsSaveAnswers').disabled = false; }
    });
    $('appsWithdraw').addEventListener('click', async () => {
      if (busy || !window.confirm('Withdraw this application? This hides it from current admissions processing. You cannot undo this action.')) return;
      const payload = new FormData(); payload.set('application_id', detailId);
      busy = true; $('appsWithdraw').disabled = true;
      try {
        await request(withdrawAPI, {method: 'POST', body: payload});
        window.location.assign(listURL);
      } catch (error) {
        $('appsManageNotice').textContent = error.message;
        busy = false; $('appsWithdraw').disabled = false;
      }
    });
  }

  const detailId = new URLSearchParams(location.search).get('id');
  async function loadDetails() {
    showError('');
    if (!detailId || !/^[1-9]\d*$/.test(detailId) || !Number.isSafeInteger(Number(detailId))) {
      showError('Invalid application ID. Open an application from My Applications.'); return;
    }
    try {
      const data = await request(`${apiDetails}?application_id=${encodeURIComponent(detailId)}`);
      detailRecord = data;
      renderDetails(data, detailId);
      await loadActions(detailId);
    } catch (error) { showError(error.message); $('appsDetailStatus').textContent = 'Unable to load application'; }
  }
  if (page === 'application-details') { $('appsRetry').addEventListener('click', loadDetails); loadDetails(); }

  // --------------------- Five-step application wizard ---------------------
  const stepLabels = ['Select Child', 'Application Details', 'School Preferences', 'Category & Documents', 'Review & Submit'];
  const descriptions = [
    'Select the child for whom you want to submit an application.',
    'Complete the fields supplied by the active admission round.',
    'Choose eligible schools and arrange them in priority order.',
    'Choose admission categories and attach required documents.',
    'Review your answers, accept the declaration and submit once.'
  ];
  const state = {
    config: null, childId: null, details: {}, preferences: [], categories: [], files: {}, step: 0, posting: false
  };
  const selectedChild = () => state.config?.children.find(child => Number(child.id) === state.childId);
  const selectedSchools = () => state.preferences.map(id => state.config.schools.find(s => Number(s.id) === id)).filter(Boolean);
  const selectedCategories = () => state.categories.map(id => state.config.categories.find(c => Number(c.id) === id)).filter(Boolean);
  function stepError(text) { const box = $('appsStepError'); box.hidden = !text; box.textContent = text || ''; }
  function section(title, hint = '') {
    const box = el('section', 'apps-stage-section'); box.append(el('h3', '', title));
    if (hint) box.append(el('p', 'apps-muted', hint)); return box;
  }
  function radioCard(parent, name, id, title, meta, checked, callback, multiple = false) {
    const label = el('label', 'apps-selection' + (checked ? ' is-selected' : ''));
    const input = el('input'); input.type = multiple ? 'checkbox' : 'radio'; input.name = name; input.value = id; input.checked = checked;
    input.addEventListener('change', callback);
    const text = el('span'); text.append(el('strong', '', title)); if (meta) text.append(el('small', '', meta));
    label.append(input, text); parent.append(label); return input;
  }
  function reviewRow(parent, label, content) {
    const line = el('div', 'apps-review-row'); line.append(el('span', '', label), el('strong', '', value(content, '—'))); parent.append(line);
  }
  function renderWizard() {
    const step = state.step, main = $('appsWizardContent'); main.replaceChildren();
    $('appsStepTitle').textContent = `Step ${step + 1} of 5: ${stepLabels[step]}`;
    $('appsStepDescription').textContent = descriptions[step];
    $('appsSteps').querySelectorAll('li').forEach((li, i) => {
      li.classList.toggle('is-current', i === step); li.classList.toggle('is-done', i < step);
      if (i === step) li.setAttribute('aria-current', 'step'); else li.removeAttribute('aria-current');
    });
    $('appsProgress').querySelectorAll('li').forEach((li, i) => {
      li.classList.toggle('is-current', i === step); li.classList.toggle('is-done', i < step);
    });
    $('appsBack').textContent = step === 0 ? '← My Applications' : '← Back';
    $('appsContinue').textContent = step === 4 ? 'Submit Application' : `Continue to ${stepLabels[step + 1]} →`;
    $('appsContinue').disabled = state.posting || state.config.submission_blocked === true;
    stepError('');
    if (step === 0) renderSelectChild(main);
    if (step === 1) renderApplicationFields(main);
    if (step === 2) renderSchoolPreferences(main);
    if (step === 3) renderCategoriesFiles(main);
    if (step === 4) renderReview(main);
  }
  function renderSelectChild(main) {
    const sec = section('Your Children', 'Only children already registered in SAMS can be selected.');
    const grid = el('div', 'apps-selection-grid'); sec.append(grid);
    if (!state.config.children.length) {
      message(grid, 'No children linked to this account. Register your child first.');
      appendLink(sec, 'Add Child', origin + 'child-add.php', 'btn btn-primary');
    }
    for (const child of state.config.children) {
      const id = Number(child.id);
      radioCard(grid, 'selected_child', id, `${child.first_name} ${child.last_name}`, `Date of birth: ${formatDate(child.dob)}`, state.childId === id, () => {
        state.childId = id; renderWizard();
      });
    }
    const round = section('Admission Round');
    reviewRow(round, 'Round', state.config.round_config.name);
    reviewRow(round, 'School preference limit', state.config.round_config.max_school_preferences);
    if (state.config.round_config.applications_open_date) reviewRow(round, 'Opens', formatDate(state.config.round_config.applications_open_date));
    if (state.config.round_config.applications_close_date) reviewRow(round, 'Closes', formatDate(state.config.round_config.applications_close_date));
    main.append(sec, round);
  }
  function renderApplicationFields(main) {
    const child = selectedChild();
    const childSec = section('Child Information (Read Only)');
    reviewRow(childSec, 'Name', `${child.first_name} ${child.last_name}`);
    reviewRow(childSec, 'DOB', formatDate(child.dob));
    main.append(childSec);
    const sec = section('Application Details', 'Only database-supported admission form fields appear below.');
    const fields = el('div', 'apps-field-grid');
    if (!state.config.form_fields.length) message(fields, 'This round has no additional data fields.');
    state.config.form_fields.forEach(item => {
      const label = el('label', 'apps-field');
      label.append(el('span', '', `${item.label}${item.is_required ? ' *' : ''}`));
      const input = el('input');
      input.type = ['date', 'number', 'email'].includes(String(item.type).toLowerCase()) ? item.type.toLowerCase() : 'text';
      input.maxLength = 500;
      input.name = `data_${item.id}`;
      input.required = Boolean(item.is_required);
      input.value = state.details[item.id] || '';
      input.addEventListener('input', () => { state.details[item.id] = input.value; });
      label.append(input);
      if (item.type === 'select') label.append(el('small', '', 'Enter the appropriate official value; the current API does not expose selectable options.'));
      fields.append(label);
    });
    sec.append(fields); main.append(sec);
  }
  function renderSchoolPreferences(main) {
    const max = Number(state.config.round_config.max_school_preferences);
    const sec = section('Participating Schools', `Select up to ${max} schools. Use the priority controls to change order.`);
    const filter = el('input', 'apps-school-search'); filter.type = 'search'; filter.placeholder = 'Search by school name or address'; filter.setAttribute('aria-label', 'Search schools'); sec.append(filter);
    const all = el('div', 'apps-schools-list'); sec.append(all);
    function draw() {
      all.replaceChildren(); const query = filter.value.trim().toLowerCase();
      const available = state.config.schools.filter(s => `${s.name} ${s.address || ''}`.toLowerCase().includes(query));
      if (!available.length) message(all, 'No matching participating schools.');
      available.forEach(s => {
        const id = Number(s.id);
        radioCard(all, 'school_' + id, id, s.name, value(s.address, ''), state.preferences.includes(id), () => {
          if (state.preferences.includes(id)) state.preferences = state.preferences.filter(x => x !== id);
          else if (state.preferences.length >= max) { stepError(`Select at most ${max} schools.`); draw(); return; }
          else state.preferences.push(id);
          stepError(''); renderWizard();
        }, true);
      });
    }
    filter.addEventListener('input', draw); draw(); main.append(sec);
    const ranks = section(`Your School Preferences (${state.preferences.length}/${max})`);
    const list = el('div', 'apps-ranked-list'); ranks.append(list);
    if (!state.preferences.length) message(list, 'No schools selected.');
    selectedSchools().forEach((school, index) => {
      const row = el('div', 'apps-ranked-item');
      row.append(el('strong', 'apps-rank', String(index + 1)), el('span', '', school.name));
      const actions = el('div', 'apps-rank-actions');
      for (const [title, dir] of [['Move up', -1], ['Move down', 1]]) {
        const button = el('button', 'btn btn-outline', dir === -1 ? '↑' : '↓');
        button.type = 'button'; button.title = title; button.setAttribute('aria-label', title + ' ' + school.name);
        button.disabled = index + dir < 0 || index + dir >= state.preferences.length;
        button.addEventListener('click', () => {
          [state.preferences[index], state.preferences[index + dir]] = [state.preferences[index + dir], state.preferences[index]];
          renderWizard();
        }); actions.append(button);
      }
      row.append(actions); list.append(row);
    });
    main.append(ranks);
  }
  function renderCategoriesFiles(main) {
    const cats = section('Admission Categories', 'Select the categories that apply to this application. The current backend requires at least one.');
    const options = el('div', 'apps-selection-grid'); cats.append(options);
    if (!state.config.categories.length) message(options, 'No admission categories are configured for this round. Contact the administrator.');
    state.config.categories.forEach(cat => {
      const id = Number(cat.id);
      radioCard(options, 'category_' + id, id, cat.name, '', state.categories.includes(id), () => {
        state.categories = state.categories.includes(id) ? state.categories.filter(x => x !== id) : [...state.categories, id];
        renderWizard();
      }, true);
    }); main.append(cats);
    const sec = section('Required Documents', 'PDF, JPG and PNG files are supported (maximum 5 MB each).');
    const list = el('div', 'apps-doc-fields');
    if (!state.config.document_fields.length) message(list, 'No document fields configured for this round.');
    state.config.document_fields.forEach(doc => {
      const field = el('label', 'apps-doc-field');
      const caption = el('strong', '', `${doc.label}${doc.is_required ? ' *' : ''}`);
      const status = el('small', '', state.files[doc.id] ? state.files[doc.id].name : 'No file selected');
      const file = el('input'); file.type = 'file'; file.accept = doc.accepted_types || '.pdf,.jpg,.jpeg,.png'; file.dataset.documentId = doc.id;
      file.addEventListener('change', () => {
        const selected = file.files?.[0];
        if (!selected) { delete state.files[doc.id]; status.textContent = 'No file selected'; return; }
        if (selected.size <= 0 || selected.size > maxUpload || !knownMime.has(selected.type)) {
          file.value = ''; delete state.files[doc.id]; stepError(`Invalid file for ${doc.label}. Please upload PDF, JPG or PNG up to 5 MB.`); status.textContent = 'No file selected'; return;
        }
        if (doc.accepted_types) {
          const allowed = doc.accepted_types.toLowerCase().split(',').map(x => x.trim());
          const ext = '.' + selected.name.toLowerCase().split('.').pop();
          if (!allowed.includes(ext) && !(ext === '.jpeg' && allowed.includes('.jpg'))) {
            file.value = ''; delete state.files[doc.id]; stepError(`The format of ${doc.label} is not accepted.`); status.textContent = 'No file selected'; return;
          }
        }
        state.files[doc.id] = selected; stepError(''); status.textContent = selected.name;
      });
      field.append(caption, status, file); list.append(field);
    }); sec.append(list); main.append(sec);
  }
  function renderReview(main) {
    const child = selectedChild();
    const blocks = [
      ['Child Information', [['Child', `${child.first_name} ${child.last_name}`], ['DOB', formatDate(child.dob)]]],
      ['Admission Round', [['Round', state.config.round_config.name]]],
      ['School Preferences', selectedSchools().map((school, i) => [`Priority ${i + 1}`, school.name])],
      ['Categories', selectedCategories().map((cat, i) => [`Category ${i + 1}`, cat.name])],
      ['Application Answers', state.config.form_fields.map(item => [item.label, state.details[item.id]])],
      ['Documents', state.config.document_fields.map(doc => [doc.label, state.files[doc.id]?.name || 'Not uploaded'])]
    ];
    blocks.forEach(([title, entries]) => {
      const block = section(title);
      entries.forEach(([name, val]) => reviewRow(block, name, val));
      main.append(block);
    });
    const declaration = el('label', 'apps-declaration');
    const input = el('input'); input.id = 'appsDeclaration'; input.type = 'checkbox';
    declaration.append(input, el('span', '', 'I confirm that the information and documents in this application are accurate, and I understand that submission is final in the current system.'));
    main.append(declaration);
  }
  function validateStep() {
    if (state.step === 0) {
      if (!selectedChild()) return 'Select a registered child before continuing.';
    } else if (state.step === 1) {
      for (const field of state.config.form_fields) {
        if (field.is_required && !String(state.details[field.id] || '').trim()) return `Complete the required field: ${field.label}.`;
        if (String(state.details[field.id] || '').length > 500) return `${field.label} exceeds 500 characters.`;
      }
    } else if (state.step === 2) {
      if (!state.preferences.length) return 'Select at least one school.';
      if (state.preferences.length > Number(state.config.round_config.max_school_preferences)) return 'Too many schools selected.';
    } else if (state.step === 3) {
      if (!state.categories.length) return 'Select at least one admission category.';
      for (const doc of state.config.document_fields) if (doc.is_required && !state.files[doc.id]) return `Upload the required document: ${doc.label}.`;
    } else if (state.step === 4) {
      if (!$('appsDeclaration').checked) return 'Confirm the declaration before submitting.';
    }
    return '';
  }
  async function submit() {
    const confirmButton = $('appsContinue');
    state.posting = true; confirmButton.disabled = true; confirmButton.textContent = 'Submitting…';
    const data = new FormData();
    data.set('round_id', state.config.round_config.admission_round_id);
    data.set('child_id', String(state.childId));
    data.set('preferences', JSON.stringify(state.preferences));
    data.set('categories', JSON.stringify(state.categories));
    data.set('details', JSON.stringify(state.details));
    for (const [fieldId, file] of Object.entries(state.files)) data.set(`document_${fieldId}`, file, file.name);
    try {
      const saved = await request(apiCreate, {method: 'POST', body: data});
      if (!saved?.application_id || !Number.isSafeInteger(Number(saved.application_id))) throw new Error('Submission returned no valid application ID. Check My Applications before trying again.');
      window.location.assign(detailURL(saved.application_id));
    } catch (error) {
      stepError(error.message);
      state.posting = false; confirmButton.disabled = false; confirmButton.textContent = 'Submit Application';
    }
  }
  function step(delta) {
    if (state.posting) return;
    if (delta > 0) {
      const error = validateStep(); if (error) { stepError(error); return; }
      if (state.step === 4) return submit();
    }
    if (delta < 0 && state.step === 0) { window.location.assign(listURL); return; }
    state.step = Math.max(0, Math.min(4, state.step + delta));
    renderWizard(); window.scrollTo({top: 0, behavior: 'auto'});
  }
  async function loadWizard() {
    showError(''); $('appsWizardLoading').hidden = false; $('appsWizard').hidden = true;
    try {
      const data = await request(apiCreate);
      if (!data?.round_config || !Array.isArray(data.children) || !Array.isArray(data.schools) || !Array.isArray(data.categories) || !Array.isArray(data.form_fields) || !Array.isArray(data.document_fields)) {
        throw new Error('SAMS returned an incomplete admission round configuration.');
      }
      state.config = data; state.step = 0;
      // This is advisory UX. The server MUST still validate dates and eligibility.
      const round = data.round_config;
      const now = new Date();
      const today = [now.getFullYear(), String(now.getMonth() + 1).padStart(2, '0'), String(now.getDate()).padStart(2, '0')].join('-');
      state.config.submission_blocked = Boolean((round.applications_open_date && today < round.applications_open_date) || (round.applications_close_date && today > round.applications_close_date));
      $('appsWizardLoading').hidden = true; $('appsWizard').hidden = false;
      renderWizard();
      if (state.config.submission_blocked) stepError('This admission round is not currently open for applications.');
    } catch (error) { $('appsWizardLoading').hidden = true; showError(error.message); }
  }
  if (page === 'application-create') {
    $('appsRetry').addEventListener('click', loadWizard);
    $('appsBack').addEventListener('click', () => step(-1));
    $('appsContinue').addEventListener('click', () => step(1));
    loadWizard();
  }
})();
