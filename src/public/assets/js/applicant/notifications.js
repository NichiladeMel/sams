/* Applicant Notifications - safe DOM rendering, server-side pagination, no fake unread count. */
(() => {
  'use strict';
  if (document.body.dataset.applicantView !== 'notifications') return;
  const $ = id => document.getElementById(id);
  const state = {page: 1, pageCount: 1, items: [], controller: null};
  const text = v => v === null || v === undefined || String(v).trim() === '' ? 'Not recorded' : String(v);
  const node = (tag, value, className = '') => { const n = document.createElement(tag); n.textContent = value; if (className) n.className = className; return n; };
  function details(record) {
    const box = $('ap09Detail'); box.replaceChildren();
    box.append(node('p', text(record.message), 'ap09-message'));
    const dl = node('dl', '');
    for (const [label, value] of [['Event',record.event_trigger],['Recorded',record.recorded_at],['Child',[record.first_name,record.last_name].filter(Boolean).join(' ')],['Application',record.application_id]]) {
      const line = node('div', '', 'ap09-detail-line'); line.append(node('dt', label), node('dd', text(value))); dl.append(line);
    }
    box.append(dl);
    const link = $('ap09ApplicationLink');
    if (Number.isSafeInteger(record.application_id) && record.application_id > 0) {
      link.href = `/applicant/applications/${encodeURIComponent(record.application_id)}`; link.hidden = false;
    } else { link.hidden = true; }
  }
  function render(data) {
    state.items = data.items; state.page = data.page; state.pageCount = data.page_count;
    $('ap09Total').textContent = String(data.total);
    $('ap09Page').textContent = String(data.page);
    $('ap09Pages').textContent = `Page ${data.page} of ${data.page_count}`;
    $('ap09Prev').disabled = data.page <= 1;
    $('ap09Next').disabled = data.page >= data.page_count;
    const container = $('ap09Items'); container.replaceChildren();
    $('ap09Detail').textContent = 'Select a notification to view the recorded message.';
    $('ap09ApplicationLink').hidden = true;
    if (!data.items.length) { container.append(node('p', 'No recorded notifications match your filters.', 'ap09-empty')); return; }
    for (const item of data.items) {
      const button = node('button','', 'ap09-item'); button.type = 'button';
      button.append(node('strong', text(item.event_trigger).replaceAll('_',' ')), node('small', text(item.recorded_at)));
      button.append(node('span', text(item.message).slice(0,170)));
      button.addEventListener('click', () => details(item)); container.append(button);
    }
  }
  async function load() {
    state.controller?.abort(); const controller = new AbortController(); state.controller = controller;
    $('ap09Error').hidden = true;
    const params = new URLSearchParams({page: String(state.page), category: $('ap09Category').value,
      period: $('ap09Period').value, search: $('ap09Search').value.trim()});
    try {
      const response = await fetch(`/api/applicant/notifications-v2?${params}`, {credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'},signal:controller.signal});
      const body = await response.json();
      if (!response.ok || body?.success !== true) throw new Error(body?.message || `Request failed (HTTP ${response.status})`);
      if (!Array.isArray(body.data?.items)) throw new Error('Unexpected notifications response.');
      // A newer filter/page request may have started while JSON was parsing.
      if (controller.signal.aborted || state.controller !== controller) return;
      render(body.data);
    } catch (error) {
      if (error.name === 'AbortError' || state.controller !== controller) return;
      $('ap09Error').textContent = error.message || 'Unable to load notifications.'; $('ap09Error').hidden = false;
    }
  }
  $('ap09Filters').addEventListener('submit', event => {event.preventDefault();state.page = 1;void load();});
  $('ap09Refresh').addEventListener('click', () => void load());
  $('ap09Prev').addEventListener('click', () => {if (state.page > 1) {state.page--;void load();}});
  $('ap09Next').addEventListener('click', () => {if (state.page < state.pageCount) {state.page++;void load();}});
  void load();
})();
