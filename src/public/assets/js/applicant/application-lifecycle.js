/* Read only recorded lifecycle facts; never infer official offers from preference status. */
(() => {
  'use strict';
  if (document.body.dataset.applicantView !== 'application-details') return;
  const $ = id => document.getElementById(id);
  const id = Number(document.body.dataset.applicationId);
  if (!Number.isSafeInteger(id) || id < 1) return;
  const path = `/api/applicant/applications-v2/${encodeURIComponent(id)}`;
  const readable = value => value === undefined || value === null || String(value).trim() === '' ? 'Not recorded' : String(value);
  const make = (tag, value, className = '') => {
    const node = document.createElement(tag);
    node.textContent = value;
    if (className) node.className = className;
    return node;
  };
  let token = '';
  let isAllowed = false;
  const error = $('appsLifecycleError');
  const action = $('appsWithdrawButton');
  const reason = $('appsWithdrawReason');
  const dialog = $('appsWithdrawDialog');
  const confirm = $('appsWithdrawConfirm');
  async function request(url, options = {}) {
    const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store',
      headers: { Accept: 'application/json', ...(options.headers || {}) }, ...options });
    let body;
    try { body = await response.json(); } catch { throw new Error('Invalid server response.'); }
    if (!response.ok || body?.success !== true) throw new Error(body?.message || `HTTP ${response.status}`);
    return { data: body.data, token: response.headers.get('X-CSRF-Token') || '' };
  }
  async function load() {
    action.hidden = true; action.disabled = true; isAllowed = false; token = '';
    error.hidden = true;
    try {
      const response = await request(`${path}/lifecycle`);
      const data = response.data;
      if (!data || !Array.isArray(data.stages) || !Array.isArray(data.preferences) || !data.permissions) {
        throw new Error('Incomplete lifecycle response.');
      }
      $('appsLifecycleNotice').textContent = readable(data.notice);
      const stages = $('appsLifecycleStages'); stages.replaceChildren();
      for (const stage of data.stages) {
        const li = make('li', '');
        if (stage.recorded === true) li.classList.add('is-recorded');
        const content = make('div', '');
        content.append(make('strong', readable(stage.label)));
        content.append(make('small', stage.recorded === true
          ? (stage.timestamp ? `Recorded: ${stage.timestamp}` : 'Recorded in SAMS')
          : 'No corresponding official record yet'));
        li.append(content); stages.append(li);
      }
      const prefs = $('appsLifecyclePreferences'); prefs.replaceChildren();
      if (!data.preferences.length) prefs.append(make('p', 'No school preferences recorded.', 'apps-muted'));
      for (const pref of data.preferences) {
        const item = make('div', '', 'apps-detail-item');
        item.append(make('strong', `${readable(pref.preference_number)}. ${readable(pref.institution_name)}`));
        item.append(make('span', `Recorded status: ${readable(pref.recorded_status)}`, 'apps-muted'));
        prefs.append(item);
      }
      isAllowed = data.permissions.can_withdraw === true && response.token.length > 0;
      token = isAllowed ? response.token : '';
      action.hidden = !isAllowed; action.disabled = !isAllowed;
      reason.textContent = isAllowed
        ? 'Withdrawal is available while the round is open and before official processing.'
        : (data.permissions.withdraw_reason || 'Withdrawal is not available.');
    } catch (caught) {
      error.textContent = caught.message; error.hidden = false;
      reason.textContent = 'Withdrawal availability could not be confirmed.';
    }
  }
  action.addEventListener('click', () => {
    if (!isAllowed || !token || action.disabled) return;
    if (typeof dialog.showModal === 'function') dialog.showModal();
  });
  $('appsWithdrawCancel').addEventListener('click', () => dialog.close());
  confirm.addEventListener('click', async () => {
    if (!isAllowed || !token || confirm.disabled) return;
    confirm.disabled = true; action.disabled = true;
    try {
      await request(`${path}/withdraw`, { method: 'POST', headers: { 'X-CSRF-Token': token } });
      dialog.close();
      window.location.assign('/applicant/applications');
    } catch (caught) {
      dialog.close();
      error.textContent = caught.message;
      error.hidden = false;
      reason.textContent = 'Withdrawal was not completed. Refresh eligibility before retrying.';
      action.hidden = true; isAllowed = false; token = '';
    } finally { confirm.disabled = false; }
  });
  void load();
})();
