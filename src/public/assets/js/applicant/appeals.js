/* SAMS Applicant Portal | Appeals / Objections — Milestone 06
 * !! API contracts: GET/POST /api/applicant/appeals-v2, GET /api/applicant/appeal-lists-v2.
 * !! Backend only supports list_id, type (Ranking/Information/Other), body (max 5000 chars).
 * !! No fake submission dates, supporting uploads, withdrawal, or status timeline.
 * !! Untrusted API strings are rendered exclusively as text nodes/textContent.
 */
(() => {
  'use strict';
  const root = document.body;
  const page = root.dataset.applicantView;
  if (!['appeals', 'appeal-create', 'appeal-details'].includes(page)) return;

  const $ = id => document.getElementById(id);
  const endpoint = root.dataset.apiAppeals || '/api/applicant/appeals-v2';
  const eligibleEndpoint = root.dataset.apiAppealLists || '/api/applicant/appeal-lists-v2';
  const meEndpoint = root.dataset.apiMe || '/api/applicant/me';
  const loginUrl = root.dataset.loginUrl || '/login';
  let appealCsrf = ''; // Populated only by authenticated eligible-lists GET.
  const listPage = '/applicant/appeals';
  const detailUrl = id => `/applicant/appeals/${encodeURIComponent(String(id))}`;
  const PAGE_SIZE = 7;
  const make = (tag, cls = '', value) => {
    const element = document.createElement(tag);
    if (cls) element.className = cls;
    if (value !== undefined) element.textContent = String(value ?? '');
    return element;
  };
  const safeId = value => /^\d+$/.test(String(value)) && Number.isSafeInteger(Number(value)) && Number(value) > 0;
  const clean = value => value === null || value === undefined ? '' : String(value).trim();
  const present = (value, fallback = 'Not recorded') => clean(value) || fallback;
  const capWords = text => present(text, 'Unknown').replace(/[_-]+/g, ' ').toLowerCase().replace(/\b\w/g, c => c.toUpperCase());
  const statusKey = raw => clean(raw).toLowerCase().replace(/[\s-]+/g, '_');
  const statusGroup = status => {
    const key = statusKey(status);
    if (['pending', 'under_review', 'in_review', 'submitted'].includes(key)) return 'pending';
    if (['approved', 'resolved', 'accepted'].includes(key)) return 'resolved';
    if (['rejected', 'declined', 'denied'].includes(key)) return 'rejected';
    return 'other';
  };

  async function request(url, {method = 'GET', body} = {}) {
    let response;
    try {
      response = await fetch(url, {
        method, body, credentials: 'same-origin', cache: 'no-store',
        headers: {Accept: 'application/json', ...(method !== 'GET' ? {'X-CSRF-Token': appealCsrf} : {})}
      });
    } catch {
      throw new Error('Unable to connect to SAMS. Check the connection and try again.');
    }
    if (response.status === 401) {
      window.location.replace(loginUrl);
      throw new Error('Session expired. Please sign in again.');
    }
    if (!(response.headers.get('content-type') || '').includes('application/json')) {
      throw new Error(`Unexpected server response (HTTP ${response.status}).`);
    }
    let result;
    try { result = await response.json(); }
    catch { throw new Error('SAMS returned an invalid response.'); }
    if (!response.ok || result?.success !== true) {
      throw new Error(present(result?.message, `Request failed (HTTP ${response.status}).`));
    }
    if (url === eligibleEndpoint && method === 'GET') {
      appealCsrf = response.headers.get('X-CSRF-Token') || '';
    }
    return result.data;
  }

  async function loadIdentity() {
    try {
      const account = await request(meEndpoint);
      const name = present(account?.full_name, 'Parent / Guardian');
      const initials = name.split(/\s+/).slice(0, 2).map(word => word.charAt(0).toUpperCase()).join('') || 'PG';
      ['sidebarAccountName', 'topbarAccountName'].forEach(id => { if ($(id)) $(id).textContent = name; });
      ['sidebarAvatar', 'topbarAvatar'].forEach(id => { if ($(id)) $(id).textContent = initials; });
    } catch { /* The page-specific API supplies its own authentication and error handling. */ }
  }

  function showError(id, text) {
    const box = $(id), message = $(id + 'Text');
    if (!box || !message) return;
    box.hidden = !text;
    message.textContent = text || '';
  }
  const toAppeal = row => row && typeof row === 'object' && safeId(row.appeal_id) ? row : null;
  const showStatus = (text) => {
    const pill = make('span', `appeals-status ${statusGroup(text)}`, capWords(text));
    return pill;
  };

  // ---------------------- Overview ----------------------
  if (page === 'appeals') {
    const state = {rows: [], filtered: [], page: 1};

    function populateStatuses() {
      const select = $('appealsStatus');
      const current = select.value;
      select.replaceChildren(make('option', '', 'All Statuses'));
      select.firstChild.value = '';
      const statuses = new Set(state.rows.map(row => statusKey(row.status)).filter(Boolean));
      for (const key of [...statuses].sort()) {
        const opt = make('option', '', capWords(key)); opt.value = key; select.append(opt);
      }
      if (statuses.has(current)) select.value = current;
    }
    function updateSummary() {
      $('appealsTotal').textContent = String(state.rows.length);
      $('appealsPending').textContent = String(state.rows.filter(row => statusGroup(row.status) === 'pending').length);
      $('appealsResolved').textContent = String(state.rows.filter(row => statusGroup(row.status) === 'resolved').length);
      $('appealsRejected').textContent = String(state.rows.filter(row => statusGroup(row.status) === 'rejected').length);
    }
    function applyFilters() {
      const query = $('appealsSearch').value.trim().toLocaleLowerCase();
      const type = $('appealsType').value.toLowerCase();
      const status = $('appealsStatus').value;
      state.filtered = state.rows.filter(row => {
        const terms = [row.appeal_id, `AP-${row.appeal_id}`, row.list_name, row.type, row.body]
          .map(term => clean(term).toLocaleLowerCase()).join(' ');
        return (!query || terms.includes(query)) && (!type || clean(row.type).toLowerCase() === type)
          && (!status || statusKey(row.status) === status);
      });
      state.page = 1;
      render();
    }
    function render() {
      const rows = $('appealsRows'); rows.replaceChildren();
      if (!state.filtered.length) {
        const tr = make('tr'); const td = make('td', 'appeals-empty-cell', state.rows.length ? 'No appeals match your filters.' : 'No appeals have been submitted yet.');
        td.colSpan = 6; tr.append(td); rows.append(tr);
      } else {
        const visible = state.filtered.slice((state.page - 1) * PAGE_SIZE, state.page * PAGE_SIZE);
        for (const row of visible) {
          const tr = make('tr'); const id = String(row.appeal_id);
          const link = make('a', 'appeals-link', `AP-${id}`); link.href = detailUrl(id);
          const idCell = make('td'); idCell.append(link);
          const listCell = make('td', '', present(row.list_name, 'List not recorded'));
          const typeCell = make('td', '', capWords(row.type));
          const description = clean(row.body); const short = [...description].slice(0, 95).join('');
          const reasonCell = make('td', '', short + (description.length > short.length ? '…' : ''));
          const statusCell = make('td'); statusCell.append(showStatus(row.status));
          const actionCell = make('td'); const view = make('a', 'appeals-action-link', 'View Details'); view.href = detailUrl(id); actionCell.append(view);
          tr.append(idCell, listCell, typeCell, reasonCell, statusCell, actionCell); rows.append(tr);
        }
      }
      const totalPages = Math.max(1, Math.ceil(state.filtered.length / PAGE_SIZE));
      const start = state.filtered.length ? (state.page - 1) * PAGE_SIZE + 1 : 0;
      const end = Math.min(state.page * PAGE_SIZE, state.filtered.length);
      $('appealsCount').textContent = `Showing ${start}–${end} of ${state.filtered.length} appeal${state.filtered.length === 1 ? '' : 's'}`;
      $('appealsPage').textContent = `${state.page} / ${totalPages}`;
      $('appealsPrev').disabled = state.page <= 1;
      $('appealsNext').disabled = state.page >= totalPages;
    }
    async function load() {
      showError('appealsError', '');
      $('appealsRetry').disabled = true;
      try {
        const data = await request(endpoint);
        if (!Array.isArray(data)) throw new Error('Unexpected appeals data format.');
        state.rows = data.map(toAppeal).filter(Boolean);
        populateStatuses(); updateSummary(); applyFilters();
      } catch (error) {
        showError('appealsError', error.message);
        state.rows = []; state.filtered = []; state.page = 1;
        populateStatuses(); updateSummary(); render();
      } finally { $('appealsRetry').disabled = false; }
    }
    $('appealsFilters').addEventListener('submit', event => { event.preventDefault(); applyFilters(); });
    $('appealsSearch').addEventListener('input', applyFilters);
    $('appealsType').addEventListener('change', applyFilters);
    $('appealsStatus').addEventListener('change', applyFilters);
    $('appealsClear').addEventListener('click', () => {
      $('appealsSearch').value = ''; $('appealsType').value = ''; $('appealsStatus').value = ''; applyFilters();
    });
    $('appealsPrev').addEventListener('click', () => { if (state.page > 1) { state.page--; render(); } });
    $('appealsNext').addEventListener('click', () => {
      if (state.page * PAGE_SIZE < state.filtered.length) { state.page++; render(); }
    });
    $('appealsRetry').addEventListener('click', load);
    void load();
  }

  // ---------------------- Create appeal ----------------------
  if (page === 'appeal-create') {
    const titles = ['Appeal Details', 'Reason & Justification', 'Supporting Information', 'Review & Submit'];
    const descriptions = [
      'Choose an eligible admission list and the reason category.',
      'Provide a clear explanation of the admission-list concern.',
      'Add optional supporting facts in text. File uploads are not supported.',
      'Verify your information and submit the appeal.'
    ];
    const state = {step: 1, lists: [], loaded: false, submitting: false};
    const form = $('appealWizardForm');
    const forward = $('appealForward');
    const back = $('appealBack');
    const declaration = $('appealDeclaration');
    const listControl = $('appealListId');
    const typeControl = $('appealType');
    const bodyControl = $('appealBody');
    const extraControl = $('appealExtra');

    const utf8Bytes = text => new TextEncoder().encode(text).byteLength;
    const combinedBody = () => {
      const body = bodyControl.value.trim();
      const extra = extraControl.value.trim();
      return extra ? `${body}\n\nSupporting information:\n${extra}` : body;
    };
    function validStep(step) {
      if (step === 1) return state.lists.some(list => String(list.list_id) === listControl.value)
        && ['Ranking', 'Information', 'Other'].includes(typeControl.value);
      if (step === 2) return bodyControl.value.trim().length >= 15;
      if (step === 3) return utf8Bytes(combinedBody()) <= 5000;
      return validStep(1) && validStep(2) && validStep(3) && declaration.checked;
    }
    function review() {
      const list = state.lists.find(item => String(item.list_id) === listControl.value);
      $('appealReviewList').textContent = present(list?.list_name);
      $('appealReviewType').textContent = present(typeControl.value);
      $('appealReviewBody').textContent = present(bodyControl.value.trim());
      $('appealReviewExtra').textContent = present(extraControl.value.trim(), 'No additional information provided.');
      $('appealReviewExtraTitle').hidden = false;
    }
    function showStage() {
      document.querySelectorAll('[data-appeal-stage]').forEach(element => {
        element.hidden = Number(element.dataset.appealStage) !== state.step;
      });
      [...$('appealsSteps').children].forEach((item, index) => {
        item.classList.toggle('is-current', index + 1 === state.step);
        item.classList.toggle('is-done', index + 1 < state.step);
        if (index + 1 === state.step) item.setAttribute('aria-current', 'step');
        else item.removeAttribute('aria-current');
      });
      $('appealWizardTitle').textContent = `Step ${state.step}: ${titles[state.step - 1]}`;
      $('appealWizardSubtitle').textContent = descriptions[state.step - 1];
      back.textContent = state.step === 1 ? 'Back to Appeals' : 'Previous Step';
      forward.textContent = state.step === 4 ? 'Submit Appeal' : 'Continue';
      if (state.step === 4) review();
      updateControls();
    }
    function updateControls() {
      $('appealBodyCount').textContent = String(bodyControl.value.length);
      $('appealExtraCount').textContent = String(extraControl.value.length);
      forward.disabled = !state.loaded || state.submitting || !validStep(state.step);
      back.disabled = state.submitting;
    }
    function fail(message) {
      showError('appealFormError', message);
      $('appealFormError').scrollIntoView({behavior: 'auto', block: 'nearest'});
    }
    async function loadLists() {
      state.loaded = false; showError('appealFormError', '');
      $('appealFormRetry').hidden = true;
      listControl.replaceChildren(make('option', '', 'Loading eligible admission lists…'));
      listControl.firstChild.value = '';
      updateControls();
      try {
        const data = await request(eligibleEndpoint);
        if (!Array.isArray(data)) throw new Error('Unexpected eligibility data format.');
        state.lists = data.filter(item => item && safeId(item.list_id));
        listControl.replaceChildren(make('option', '', 'Select an eligible admission list'));
        listControl.firstChild.value = '';
        for (const item of state.lists) {
          const option = make('option', '', present(item.list_name, `Admission List ${item.list_id}`));
          option.value = String(item.list_id); listControl.append(option);
        }
        if (!appealCsrf) throw new Error('Appeal security token missing. Reload the form.');
        if (!state.lists.length) {
          fail('You have no eligible admission lists at present. Appeals can only be submitted for lists linked to your applications.');
        } else state.loaded = true;
      } catch (error) {
        listControl.replaceChildren(make('option', '', 'Unable to load eligible lists'));
        listControl.firstChild.value = '';
        fail(error.message);
        $('appealFormRetry').hidden = false;
      }
      updateControls();
    }
    async function submit() {
      if (state.submitting || !state.loaded || !validStep(4)) return;
      const body = combinedBody();
      if (utf8Bytes(body) > 5000) { fail('Your combined justification exceeds the server limit of 5000 UTF-8 bytes. Please shorten the information.'); return; }
      const payload = new URLSearchParams();
      payload.set('list_id', listControl.value);
      payload.set('type', typeControl.value);
      payload.set('body', body);
      state.submitting = true; showError('appealFormError', ''); updateControls();
      forward.textContent = 'Submitting…';
      try {
        const data = await request(endpoint, {method: 'POST', body: payload});
        if (!data || !safeId(data.appeal_id)) throw new Error('Appeal submitted but the server did not return a valid appeal ID. Please check My Appeals before trying again.');
        window.location.assign(`${detailUrl(data.appeal_id)}?submitted=1`);
      } catch (error) {
        fail(error.message);
      } finally {
        state.submitting = false; updateControls();
        forward.textContent = 'Submit Appeal';
      }
    }
    forward.addEventListener('click', () => {
      showError('appealFormError', '');
      if (!validStep(state.step)) {
        fail('Complete all required fields for this step before continuing.'); return;
      }
      if (state.step < 4) { state.step++; showStage(); }
      else void submit();
    });
    back.addEventListener('click', () => {
      if (state.step === 1) { window.location.assign(listPage); return; }
      if (state.submitting) return;
      showError('appealFormError', ''); state.step--; showStage();
    });
    form.addEventListener('submit', event => event.preventDefault());
    [listControl, typeControl, declaration].forEach(element => element.addEventListener('change', updateControls));
    [bodyControl, extraControl].forEach(element => element.addEventListener('input', updateControls));
    $('appealFormRetry').addEventListener('click', loadLists);
    showStage(); void loadLists();
  }

  // ---------------------- Owned appeal detail ----------------------
  if (page === 'appeal-details') {
    const params = new URLSearchParams(window.location.search);
    const id = params.get('id');
    const successFlag = params.get('submitted') === '1';
    $('appealDetailsSuccess').hidden = !successFlag;
    async function load() {
      showError('appealDetailsError', '');
      $('appealDetailsContent').hidden = true;
      $('appealDetailsRetry').disabled = true;
      try {
        if (!safeId(id)) throw new Error('Invalid appeal number. Open an appeal from My Appeals.');
        const data = await request(endpoint);
        if (!Array.isArray(data)) throw new Error('Unexpected appeals data format.');
        const record = data.map(toAppeal).find(row => row && String(row.appeal_id) === String(id));
        if (!record) throw new Error('Appeal not found or access denied.');
        $('appealDetailId').textContent = `AP-${record.appeal_id}`;
        $('appealDetailList').textContent = present(record.list_name);
        $('appealDetailType').textContent = capWords(record.type);
        $('appealDetailBody').textContent = present(record.body);
        $('appealRecordedStatus').textContent = capWords(record.status);
        $('appealDetailStatus').replaceWith(showStatus(record.status));
        // Preserve the status element ID for reloads.
        document.querySelector('.appeals-detail-card-heading .appeals-status').id = 'appealDetailStatus';
        $('appealDetailsContent').hidden = false;
      } catch (error) {
        $('appealDetailsSuccess').hidden = true;
        showError('appealDetailsError', error.message);
      } finally { $('appealDetailsRetry').disabled = false; }
    }
    $('appealDetailsRetry').addEventListener('click', load);
    void load();
  }
  void loadIdentity();
})();
