/* Applicant Applications — read-only MVC list and details.
 * All server values are rendered using textContent, never innerHTML.
 */
(() => {
  'use strict';
  const body = document.body;
  const view = body.dataset.applicantView;
  if (!['applications', 'application-details'].includes(view)) return;
  const $ = (id) => document.getElementById(id);
  const make = (tag, className = '', value) => {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (value !== undefined) element.textContent = String(value ?? '');
    return element;
  };
  const text = (value, fallback = 'Not recorded') => value === undefined || value === null || String(value).trim() === '' ? fallback : String(value);
  const base = '/applicant/applications';
  const detailUrl = (id) => `${base}/${encodeURIComponent(id)}`;
  const apiList = '/api/applicant/applications-v2';
  const apiDetail = '/api/applicant/applications-v2/';
  const loginUrl = '/login';
  const showError = (message) => {
    const box = $('appsError');
    if (!box) return;
    box.hidden = !message;
    $('appsErrorText').textContent = String(message || '');
  };
  async function request(url) {
    let response;
    try { response = await fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } }); }
    catch { throw new Error('Unable to connect to SAMS. Try again.'); }
    if (response.status === 401) { window.location.replace(loginUrl); throw new Error('Session expired.'); }
    if (!response.headers.get('content-type')?.includes('application/json')) throw new Error(`Unexpected server response (HTTP ${response.status}).`);
    const payload = await response.json();
    if (!response.ok || payload.success !== true) throw new Error(text(payload.message, `Request failed (HTTP ${response.status}).`));
    return payload.data;
  }
  let applications = [];
  let currentPage = 1;
  const PAGE_SIZE = 8;
  function statusBadge(status) {
    const label = text(status, 'Unknown');
    const kind = /enrolled|completed/i.test(label) ? 'good' : /draft/i.test(label) ? 'pending' : 'neutral';
    return make('span', `apps-status apps-status-${kind}`, label);
  }
  function filtered() {
    const query = $('appsSearch').value.trim().toLowerCase();
    const child = $('appsChild').value;
    const status = $('appsStatus').value;
    return applications.filter((app) => {
      const schools = Array.isArray(app.preferences) ? app.preferences.join(' ') : '';
      const searchable = [`APP-${app.application_id}`, app.child_name, app.round_name, schools].join(' ').toLowerCase();
      return (!query || searchable.includes(query)) && (!child || child === app.child_name) && (!status || status === app.status);
    });
  }
  function renderList() {
    const table = $('appsRows'); if (!table) return;
    table.replaceChildren();
    const matching = filtered();
    const pages = Math.max(1, Math.ceil(matching.length / PAGE_SIZE));
    currentPage = Math.min(Math.max(currentPage, 1), pages);
    const visible = matching.slice((currentPage - 1) * PAGE_SIZE, currentPage * PAGE_SIZE);
    for (const application of visible) {
      const row = make('tr');
      const id = make('td');
      const link = make('a', 'apps-id-link', `APP-${application.application_id}`);
      link.href = detailUrl(application.application_id); id.append(link); row.append(id);
      row.append(make('td', '', text(application.child_name)));
      row.append(make('td', '', text(application.round_name)));
      row.append(make('td', '', text(application.preferences?.[0], 'No preference recorded')));
      const status = make('td'); status.append(statusBadge(application.status)); row.append(status);
      row.append(make('td', 'apps-muted', text(application.last_updated, '—')));
      const action = make('td'); const viewLink = make('a', 'btn btn-outline', 'View');
      viewLink.href = detailUrl(application.application_id); action.append(viewLink); row.append(action);
      table.append(row);
    }
    if (!visible.length) {
      const row = make('tr'); const cell = make('td', 'apps-table-empty', applications.length ? 'No matching applications.' : 'No applications yet.');
      cell.colSpan = 7; row.append(cell); table.append(row);
    }
    $('appsCount').textContent = matching.length
      ? `Showing ${(currentPage - 1) * PAGE_SIZE + 1}–${(currentPage - 1) * PAGE_SIZE + visible.length} of ${matching.length} applications`
      : 'Showing 0 applications';
    $('appsPage').textContent = `${currentPage} / ${pages}`;
    $('appsPrevious').disabled = currentPage <= 1;
    $('appsNext').disabled = currentPage >= pages;
  }
  async function loadList() {
    showError('');
    try {
      const data = await request(apiList);
      if (!Array.isArray(data)) throw new Error('Unexpected applications list.');
      applications = data;
      for (const [id, property, label] of [['appsChild', 'child_name', 'All Children'], ['appsStatus', 'status', 'All Statuses']]) {
        const select = $(id);
        select.replaceChildren();
        const initial = make('option', '', label); initial.value = ''; select.append(initial);
        [...new Set(data.map((entry) => entry[property]).filter(Boolean))].sort().forEach((value) => {
          const option = make('option', '', value); option.value = value; select.append(option);
        });
      }
      renderList();
    } catch (error) { showError(error.message); }
  }
  const dateText = (date) => {
    if (!date) return '—';
    const match = String(date).match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!match) return String(date);
    return `${match[3]}/${match[2]}/${match[1]}`;
  };
  function field(target, label, value) {
    const div = make('div');
    div.append(make('dt', '', label), make('dd', '', text(value)));
    target.append(div);
  }
  function renderDetails(data, id) {
    if (!data?.summary || !data?.child || !Array.isArray(data.preferences)) throw new Error('Incomplete details from server.');
    const summary = data.summary;
    $('appsDetailId').textContent = `APP-${id}`;
    $('appsDetailDate').textContent = dateText(summary.submitted_at);
    $('appsDetailStatus').textContent = text(summary.status);
    $('appsDetailStatusHelp').textContent = summary.submitted_at ? 'This application has been submitted.' : 'This application is still a draft.';
    const overview = $('appsDetailSummary'); overview.replaceChildren();
    field(overview, 'Application Number', `APP-${id}`);
    field(overview, 'Child', data.child.full_name);
    field(overview, 'Date of Birth', dateText(data.child.dob));
    field(overview, 'Gender', data.child.gender);
    field(overview, 'Admission Round', summary.round_name);
    field(overview, 'Status', summary.status);
    field(overview, 'Created On', dateText(summary.created_at));
    field(overview, 'Submitted On', dateText(summary.submitted_at));
    for (const [containerId, entries, isSchool] of [
      ['appsDetailPreferences', data.preferences, true],
      ['appsDetailCategories', data.categories || [], false]
    ]) {
      const container = $(containerId); container.replaceChildren();
      if (!entries.length) { container.append(make('p', 'apps-muted', 'No records.')); continue; }
      entries.forEach((entry, index) => {
        const card = make('div', 'apps-detail-item');
        card.append(make('strong', '', isSchool ? `${index + 1}. ${text(entry.institution_name)}` : text(entry.name)));
        if (isSchool && entry.status) card.append(make('span', 'apps-muted', entry.status));
        if (!isSchool && entry.description) card.append(make('span', 'apps-muted', entry.description));
        container.append(card);
      });
    }
    const answers = $('appsDetailResponses'); answers.replaceChildren();
    const fields = data.responses?.data_fields || [];
    if (!fields.length) answers.append(make('p', 'apps-muted', 'No answers recorded.'));
    fields.forEach((answer) => field(answers, answer.label, answer.value));
    const documents = $('appsDetailDocuments'); documents.replaceChildren();
    const documentFields = data.responses?.document_fields || [];
    if (!documentFields.length) documents.append(make('p', 'apps-muted', 'No document fields recorded.'));
    for (const documentField of documentFields) {
      const box = make('div', 'apps-detail-item');
      box.append(make('strong', '', text(documentField.label, 'Document')));
      if (documentField.has_file) {
        const link = make('a', 'btn btn-outline', 'View file');
        link.href = `${apiDetail}${encodeURIComponent(id)}/document?field_id=${encodeURIComponent(documentField.field_id)}`;
        link.target = '_blank'; link.rel = 'noopener noreferrer'; box.append(link);
      } else box.append(make('span', 'apps-muted', 'No file uploaded'));
      documents.append(box);
    }
    const timeline = $('appsTimeline'); timeline.replaceChildren();
    const record = make('div', 'apps-progress-record');
    record.append(statusBadge(summary.status));
    record.append(make('p', '', summary.submitted_at ? `Submitted ${dateText(summary.submitted_at)}.` : 'Not submitted.'));
    timeline.append(record);
  }
  async function refreshEditPermission(id) {
    const link = $('appsEditLink');
    const reason = $('appsEditReason');
    if (!link || !reason) return;
    try {
      const response = await fetch(`${apiDetail}${encodeURIComponent(id)}/edit`, {
        credentials: 'same-origin', cache: 'no-store', headers: {Accept: 'application/json'}
      });
      const result = await response.json();
      if (!response.ok || !result.success) throw new Error(result.message || 'Editing unavailable.');
      link.hidden = !result.data.permissions.can_edit_full;
      link.href = `/applicant/applications/${encodeURIComponent(id)}/edit`;
      reason.textContent = result.data.permissions.can_edit_full
        ? `Edit before ${result.data.permissions.editable_until} (server time).`
        : result.data.permissions.reason || 'Editing unavailable.';
    } catch (error) { link.hidden = true; reason.textContent = error.message; }
  }
  async function loadDetails() {
    showError('');
    const id = Number(body.dataset.applicationId);
    if (!Number.isSafeInteger(id) || id <= 0) { showError('Invalid application ID.'); return; }
    try { renderDetails(await request(apiDetail + encodeURIComponent(id)), id); refreshEditPermission(id); }
    catch (error) { showError(error.message); }
  }
  if (view === 'application-details') {
    $('appsRetry').addEventListener('click', loadDetails);
    $('appsPrintSummary').addEventListener('click', () => window.print());
    loadDetails();
  }
  if (view === 'applications') {
    $('appsRetry').addEventListener('click', loadList);
    for (const name of ['appsSearch', 'appsChild', 'appsStatus']) {
      $(name).addEventListener(name === 'appsSearch' ? 'input' : 'change', () => { currentPage = 1; renderList(); });
    }
    $('appsReset').addEventListener('click', () => {
      $('appsSearch').value = ''; $('appsChild').value = ''; $('appsStatus').value = '';
      currentPage = 1; renderList();
    });
    $('appsPrevious').addEventListener('click', () => { currentPage--; renderList(); });
    $('appsNext').addEventListener('click', () => { currentPage++; renderList(); });
    loadList();
  }
})();
