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
  function renderList() {
    const table = $('appsRows'); if (!table) return;
    table.replaceChildren();
    for (const application of applications) {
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
    if (!applications.length) {
      const row = make('tr'); const cell = make('td', 'apps-table-empty', 'No applications yet.');
      cell.colSpan = 7; row.append(cell); table.append(row);
    }
    $('appsCount').textContent = `${applications.length} application(s)`;
    $('appsPage').textContent = '1 / 1';
    $('appsPrevious').disabled = true;
    $('appsNext').disabled = true;
  }
  async function loadList() {
    showError('');
    try {
      const data = await request(apiList);
      if (!Array.isArray(data)) throw new Error('Unexpected applications list.');
      applications = data;
      renderList();
    } catch (error) { showError(error.message); }
  }
  if (view === 'applications') {
    $('appsRetry').addEventListener('click', loadList);
    loadList();
  }
})();
