/* SAMS Applicant Portal | Notifications Center — Milestone 07
 * !! GET /api/applicant/notifications returns saved records only.
 * !! No read/unread state, attachment, offer confirmation or mark-as-read endpoint exists.
 * !! Never treat a selected notification as "read" or display an invented unread count.
 * !! Render all API text with textContent, never innerHTML.
 */
(() => {
  'use strict';
  const root = document.body;
  if (root.dataset.applicantView !== 'notifications') return;

  const $ = id => document.getElementById(id);
  const endpoint = root.dataset.apiNotifications || '/api/applicant/notifications';
  const meEndpoint = root.dataset.apiMe || '/api/applicant/me';
  const loginUrl = root.dataset.loginUrl || '/frontend-new/auth/login.php';
  const PAGE_SIZE = 6;
  const state = { all: [], filtered: [], page: 1, category: 'all', selectedId: null, loaded: false };
  const clean = value => value === null || value === undefined ? '' : String(value).trim();
  const make = (tag, className = '', content) => {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (content !== undefined) node.textContent = String(content ?? '');
    return node;
  };
  const positiveId = raw => /^\d+$/.test(String(raw)) && Number.isSafeInteger(Number(raw)) && Number(raw) > 0;
  const readableEvent = value => clean(value).replace(/[_-]+/g, ' ').replace(/\s+/g, ' ').replace(/\b\w/g, chr => chr.toUpperCase()) || 'Notification';

  function categoryFor(row) {
    const type = clean(row.friendly_type).toLowerCase();
    if (type === 'application' || type === 'document verification') return 'applications';
    if (type === 'interview' || type === 'result' || type === 'enrollment') return 'admissions';
    if (type === 'appeal') return 'appeals';
    return 'other';
  }

  function iconFor(row) {
    const category = categoryFor(row);
    return category === 'appeals' ? 'gavel'
      : category === 'admissions' ? 'school'
      : category === 'applications' ? 'file-text' : 'bell';
  }

  function parseDate(row) {
    // Newer API versions supply an ISO-like DATETIME value; old installations
    // supply a formatted "04 Nov 2026, 10:24 AM" string instead.
    const stamp = clean(row.timestamp);
    if (/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}$/.test(stamp)) {
      const date = new Date(stamp.replace(' ', 'T'));
      return Number.isFinite(date.getTime()) ? date : null;
    }
    const match = /^(\d{1,2})\s+(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)\s+(\d{4}),\s+(\d{1,2}):(\d{2})\s+(AM|PM)$/i.exec(clean(row.formatted_date));
    if (!match) return null;
    const months = ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'];
    const day = Number(match[1]);
    const month = months.indexOf(match[2].toLowerCase());
    const year = Number(match[3]);
    let hour = Number(match[4]) % 12;
    if (match[6].toUpperCase() === 'PM') hour += 12;
    const date = new Date(year, month, day, hour, Number(match[5]));
    if (date.getFullYear() !== year || date.getMonth() !== month || date.getDate() !== day) return null;
    return date;
  }

  async function request(url) {
    let response;
    try {
      response = await fetch(url, {
        method: 'GET', credentials: 'same-origin', cache: 'no-store',
        headers: {Accept: 'application/json'}
      });
    } catch {
      throw new Error('Cannot connect to SAMS. Check your connection and try again.');
    }
    if (response.status === 401) {
      window.location.replace(loginUrl);
      throw new Error('Your session has expired. Please sign in again.');
    }
    if (!(response.headers.get('content-type') || '').includes('application/json')) {
      throw new Error(`Unexpected server response (HTTP ${response.status}).`);
    }
    let body;
    try { body = await response.json(); }
    catch { throw new Error('SAMS returned an invalid JSON response.'); }
    if (!response.ok || body?.success !== true) {
      throw new Error(clean(body?.message) || `Notification request failed (HTTP ${response.status}).`);
    }
    return body.data;
  }

  async function loadIdentity() {
    try {
      const account = await request(meEndpoint);
      const name = clean(account?.full_name) || 'Parent / Guardian';
      const initials = name.split(/\s+/).slice(0, 2).map(word => word[0]?.toUpperCase() || '').join('') || 'PG';
      ['sidebarAccountName', 'topbarAccountName'].forEach(id => { if ($(id)) $(id).textContent = name; });
      ['sidebarAvatar', 'topbarAvatar'].forEach(id => { if ($(id)) $(id).textContent = initials; });
    } catch { /* List endpoint handles authentication and visible error states. */ }
  }

  function showError(message) {
    const box = $('notificationsError');
    box.hidden = !message;
    $('notificationsErrorText').textContent = message || '';
  }

  function updateSummary() {
    $('notificationsCountAll').textContent = String(state.all.length);
    $('notificationsCountApplications').textContent = String(state.all.filter(row => categoryFor(row) === 'applications').length);
    $('notificationsCountAdmissions').textContent = String(state.all.filter(row => categoryFor(row) === 'admissions').length);
    // No unread state is stored. Do not show a red "unread" badge.
    const badge = $('sidebarNotificationCount');
    if (badge) badge.hidden = true;
  }

  function timeMatches(row, range) {
    if (range === 'all') return true;
    const date = parseDate(row);
    if (!date) return false;  // Don't invent dates when the API cannot supply one.
    const now = new Date();
    if (date > now) return false;
    if (range === 'year') return date.getFullYear() === now.getFullYear();
    const days = Number(range);
    return (now.getTime() - date.getTime()) <= days * 24 * 60 * 60 * 1000;
  }

  function applyFilters() {
    const query = clean($('notificationsSearch').value).toLocaleLowerCase();
    const range = $('notificationsDateFilter').value;
    state.filtered = state.all.filter(row => {
      if (state.category !== 'all' && categoryFor(row) !== state.category) return false;
      if (!timeMatches(row, range)) return false;
      if (!query) return true;
      const haystack = [row.notification_id, row.event_trigger, row.friendly_type, row.message, row.child_name, row.application_id]
        .map(value => clean(value).toLocaleLowerCase()).join(' ');
      return haystack.includes(query);
    });
    state.page = 1;
    if (!state.filtered.some(row => String(row.notification_id) === String(state.selectedId))) {
      state.selectedId = state.filtered[0]?.notification_id ?? null;
    }
    render();
  }

  function icon(id) {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('class', 'icon'); svg.setAttribute('aria-hidden', 'true');
    const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
    use.setAttribute('href', `/frontend-new/applicant/assets/img/icons.svg#${id}`);
    svg.append(use);
    return svg;
  }

  function renderList() {
    const items = $('notificationsItems');
    items.replaceChildren();
    const allCount = state.all.length;
    const found = state.filtered.length;
    $('notificationsShowing').textContent = !state.loaded
      ? 'Loading notifications…'
      : `${found} of ${allCount} notification${allCount === 1 ? '' : 's'}`;
    if (!found) {
      items.append(make('p', 'notifications-empty', allCount
        ? 'No notifications match your search or filters.'
        : 'No notifications have been recorded for your applications yet.'));
      $('notificationsPagination').hidden = true;
      return;
    }
    const pageCount = Math.ceil(found / PAGE_SIZE);
    state.page = Math.max(1, Math.min(state.page, pageCount));
    const first = (state.page - 1) * PAGE_SIZE;
    state.filtered.slice(first, first + PAGE_SIZE).forEach(row => {
      const selected = String(state.selectedId) === String(row.notification_id);
      const button = make('button', `notifications-item${selected ? ' is-selected' : ''}`);
      button.type = 'button';
      button.setAttribute('aria-pressed', String(selected));
      button.dataset.notificationId = String(row.notification_id);
      const itemIcon = make('span', `notifications-item-icon ${categoryFor(row)}`);
      itemIcon.append(icon(iconFor(row)));
      const copy = make('span', 'notifications-item-copy');
      copy.append(make('strong', '', readableEvent(row.event_trigger)));
      const preview = clean(row.message);
      copy.append(make('span', 'notifications-item-preview', preview || 'No message provided.'));
      const meta = make('span', 'notifications-item-date', clean(row.formatted_date) || 'Date not available');
      button.append(itemIcon, copy, meta);
      button.addEventListener('click', () => {
        state.selectedId = row.notification_id;
        renderList();
        renderDetail();
        if (window.matchMedia('(max-width: 1000px)').matches) {
          $('notificationDetailPanel').scrollIntoView?.({behavior: 'smooth', block: 'start'});
        }
      });
      items.append(button);
    });
    const pagination = $('notificationsPagination');
    pagination.hidden = found <= PAGE_SIZE;
    $('notificationsPageSummary').textContent = `Showing ${first + 1}–${Math.min(found, first + PAGE_SIZE)} of ${found}`;
    $('notificationsPageNumber').textContent = `${state.page} / ${pageCount}`;
    $('notificationsPrevious').disabled = state.page <= 1;
    $('notificationsNext').disabled = state.page >= pageCount;
  }

  function renderDetail() {
    const row = state.filtered.find(item => String(item.notification_id) === String(state.selectedId));
    $('notificationsDetailEmpty').hidden = !!row;
    $('notificationsDetailContent').hidden = !row;
    if (!row) return;
    const title = readableEvent(row.event_trigger);
    $('notificationDetailHeading').textContent = title;
    $('notificationDetailType').textContent = clean(row.friendly_type) || 'General';
    $('notificationDetailType').className = `notifications-type-badge ${categoryFor(row)}`;
    $('notificationDetailDate').textContent = clean(row.formatted_date) || 'Date not available';
    const date = parseDate(row);
    if (date) $('notificationDetailDate').dateTime = date.toISOString();
    else $('notificationDetailDate').removeAttribute('datetime');
    $('notificationDetailMessage').textContent = clean(row.message) || 'No message provided.';
    $('notificationDetailChild').textContent = clean(row.child_name) || 'Not recorded';
    $('notificationDetailApplication').textContent = positiveId(row.application_id) ? `APP-${row.application_id}` : 'Not linked';
    $('notificationDetailEvent').textContent = title;
    const link = $('notificationApplicationLink');
    link.hidden = !positiveId(row.application_id);
    if (!link.hidden) link.href = `/frontend-new/applicant/application-details.php?id=${encodeURIComponent(String(row.application_id))}`;
    const iconHolder = $('notificationDetailIcon');
    iconHolder.className = `notifications-detail-icon ${categoryFor(row)}`;
    iconHolder.replaceChildren(icon(iconFor(row)));
  }

  function render() { renderList(); renderDetail(); }

  async function load() {
    const refresh = $('notificationsRefresh');
    refresh.disabled = true;
    showError('');
    if (!state.loaded) $('notificationsShowing').textContent = 'Loading notifications…';
    try {
      const data = await request(endpoint);
      if (!Array.isArray(data)) throw new Error('Notification API returned an unexpected data structure.');
      const ids = new Set();
      state.all = data.filter(row => row && typeof row === 'object' && positiveId(row.notification_id) && !ids.has(String(row.notification_id)) && ids.add(String(row.notification_id)));
      state.loaded = true;
      updateSummary();
      applyFilters();
    } catch (error) {
      showError(error.message || 'Unable to load notifications.');
      if (!state.loaded) {
        $('notificationsShowing').textContent = 'Could not load notifications';
        $('notificationsItems').replaceChildren(make('p', 'notifications-empty', 'Notifications are temporarily unavailable.'));
      }
    } finally { refresh.disabled = false; }
  }

  document.querySelectorAll('[data-notification-category]').forEach(button => {
    button.addEventListener('click', () => {
      state.category = button.dataset.notificationCategory;
      document.querySelectorAll('[data-notification-category]').forEach(item => {
        const selected = item === button;
        item.classList.toggle('is-selected', selected);
        item.setAttribute('aria-pressed', String(selected));
      });
      applyFilters();
    });
  });
  $('notificationsSearch').addEventListener('input', applyFilters);
  $('notificationsDateFilter').addEventListener('change', applyFilters);
  $('notificationsPrevious').addEventListener('click', () => { if (state.page > 1) { state.page--; renderList(); } });
  $('notificationsNext').addEventListener('click', () => { if (state.page < Math.ceil(state.filtered.length / PAGE_SIZE)) { state.page++; renderList(); } });
  $('notificationsRetry').addEventListener('click', load);
  $('notificationsRefresh').addEventListener('click', load);
  $('notificationsBackToList').addEventListener('click', () => {
    $('notificationsListTitle').scrollIntoView?.({behavior: 'smooth', block: 'start'});
  });

  loadIdentity();
  load();
})();
