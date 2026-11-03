/*
 * SAMS Applicant Dashboard - DOM View rendering from real API data.
 * !! Never use innerHTML with database/API values. All dynamic text flows
 * !! through textContent; cookie-based authentication is HttpOnly.
 */
(() => {
  'use strict';
  const assetIcons = '/frontend-new/applicant/assets/img/icons.svg#';
  const $ = (id) => document.getElementById(id);
  const asText = (value, fallback = '—') => value === null || value === undefined || String(value).trim() === '' ? fallback : String(value);
  const api = document.body.dataset.apiDashboard || '/api/applicant/dashboard';
  const login = document.body.dataset.loginUrl || '/frontend-new/auth/login.php';
  let applicationsById = new Map();
  let allApplications = [];
  let allNotifications = [];
  let showAllApplications = false;
  let showAllNotifications = false;

  function node(tag, className = '', content) {
    const item = document.createElement(tag);
    if (className) item.className = className;
    if (content !== undefined) item.textContent = asText(content, '');
    return item;
  }

  function icon(name, className = 'icon') {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('class', className);
    svg.setAttribute('aria-hidden', 'true');
    const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
    // Icon names below are hard-coded by this module, never from API data.
    use.setAttribute('href', assetIcons + name);
    svg.append(use);
    return svg;
  }

  function empty(target, message) { target.replaceChildren(node('div', 'empty-state', message)); }
  function nameOf(child) {
    return asText(child.full_name || [child.first_name, child.last_name].filter(Boolean).join(' ').trim(), 'Child');
  }
  function formattedDate(value, withTime = false) {
    if (!value) return '—';
    const str = String(value);
    const match = str.match(/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2}))?/);
    if (!match) return str;
    const [, year, month, day, hours, minutes] = match;
    const parsed = new Date(Number(year), Number(month) - 1, Number(day), Number(hours || 0), Number(minutes || 0));
    if (Number.isNaN(parsed.getTime())) return str;
    const fmt = new Intl.DateTimeFormat('en-GB', { day: '2-digit', month: 'short', year: 'numeric', ...(withTime && hours ? { hour: '2-digit', minute: '2-digit', hour12: true } : {}) });
    return fmt.format(parsed);
  }

  function updateIdentity(applicant) {
    const fullName = asText(applicant.full_name, 'Parent / Guardian');
    const first = fullName.split(/\s+/)[0];
    const initials = fullName.split(/\s+/).slice(0, 2).map(word => word[0]?.toUpperCase()).filter(Boolean).join('') || 'PG';
    $('welcomeTitle').textContent = `Welcome back, ${first}!`;
    $('sidebarAccountName').textContent = fullName;
    $('topbarAccountName').textContent = fullName;
    $('sidebarAvatar').textContent = initials;
    $('topbarAvatar').textContent = initials;
  }

  function statusInfo(value) {
    const label = asText(value, 'Unknown');
    const lower = label.toLowerCase();
    if (lower === 'enrolled' || lower === 'submitted') return { label, type: 'submitted', icon: 'check-circle' };
    if (lower === 'draft' || lower === 'in progress' || lower === 'application draft') return { label, type: 'draft', icon: 'clock' };
    return { label, type: 'neutral', icon: 'info' };
  }

  function renderApplications(applications) {
    const body = $('applicationsBody');
    body.replaceChildren();
    applicationsById = new Map();
    if (!applications.length) {
      const tr = node('tr');
      const td = node('td', 'empty-table', 'No applications yet. Your applications will appear here once created.');
      td.colSpan = 6;
      tr.append(td);
      body.append(tr);
      return;
    }
    for (const application of (showAllApplications ? applications : applications.slice(0, 5))) {
      const tr = node('tr');
      const id = asText(application.application_id ?? application.id);
      applicationsById.set(id, application);
      tr.append(node('td', 'application-identifier', id === '—' ? '—' : `APP-${id}`));
      tr.append(node('td', '', asText(application.child_name)));
      tr.append(node('td', '', asText(application.round_name || application.admission_round_name || application.admission_grade)));
      const status = statusInfo(application.status);
      const badgeCell = node('td');
      const badge = node('span', `status-badge status-${status.type}`);
      badge.append(icon(status.icon));
      badge.append(node('span', '', status.label));
      badgeCell.append(badge);
      tr.append(badgeCell);
      tr.append(node('td', 'muted-cell', formattedDate(application.updated_at || application.last_updated || application.created_at || application.submitted_at, true)));
      const actions = node('td');
      const view = node('button', 'btn btn-outline application-action', 'View');
      view.type = 'button';
      view.dataset.applicationId = id;
      view.setAttribute('aria-label', `View application ${id}`);
      actions.append(view);
      tr.append(actions);
      body.append(tr);
    }
  }

  function renderChildren(children) {
    const list = $('childrenList');
    list.replaceChildren();
    if (!children.length) {
      empty(list, 'No children registered yet. Use Add Child to register a child.');
      return;
    }
    for (const child of children.slice(0, 4)) {
      const item = node('a', 'child-card');
      item.href = `/frontend-new/applicant/child-details.php?id=${encodeURIComponent(child.id)}`;
      const symbol = node('span', 'child-icon');
      symbol.append(icon('user-round'));
      const copy = node('span', 'child-card-copy');
      copy.append(node('strong', '', nameOf(child)));
      copy.append(node('span', '', `Date of Birth: ${formattedDate(child.dob)}`));
      item.append(symbol, copy, icon('chevron-right'));
      list.append(item);
    }
  }

  function renderActions(actions) {
    const list = $('actionsList');
    list.replaceChildren();
    const badge = $('actionsBadge');
    badge.hidden = actions.length === 0;
    badge.textContent = `${actions.length} ${actions.length === 1 ? 'item' : 'items'}`;
    if (!actions.length) return empty(list, 'You are all caught up. No actions required right now.');
    for (const action of actions.slice(0, 3)) {
      const item = node('div', 'action-item');
      const bullet = node('span', 'action-bullet');
      bullet.setAttribute('aria-hidden', 'true');
      const copy = node('div', 'action-copy');
      copy.append(node('strong', '', asText(action.title || action.action || action.type, 'Action required')));
      copy.append(node('p', '', asText(action.message || action.description || action.child_name, 'Review the details of this application.')));
      item.append(bullet, copy);
      const btn = node('button', 'btn btn-primary', 'Review');
      btn.type = 'button';
      const id = action.application_id;
      if (id !== undefined && id !== null && applicationsById.has(String(id))) {
        btn.dataset.applicationId = String(id);
      } else {
        btn.dataset.notReady = 'Action management';
      }
      item.append(btn);
      list.append(item);
    }
  }

  function renderDates(dates) {
    const list = $('importantDatesList');
    list.replaceChildren();
    if (!Array.isArray(dates) || !dates.length) {
      return empty(list, 'No admission deadlines are provided by the current Dashboard API.');
    }
    for (const date of dates.slice(0, 3)) {
      if (!date || typeof date !== 'object') continue;
      const row = node('div', 'date-row');
      row.append(icon('calendar-days'));
      row.append(node('span', 'date-label', asText(date.label || date.title || date.name, 'Admission date')));
      row.append(node('span', 'date-value', formattedDate(date.date || date.value || date.deadline)));
      list.append(row);
    }
  }

  function renderNotifications(notifications) {
    const list = $('notificationsList');
    list.replaceChildren();
    if (!notifications.length) return empty(list, 'No recent notifications for your account.');
    for (const notification of (showAllNotifications ? notifications : notifications.slice(0, 4))) {
      const row = node('article', 'notification-row');
      const avatar = node('div', 'notification-icon');
      avatar.append(icon('file-text'));
      const copy = node('div', 'notification-copy');
      const heading = node('div', 'notification-heading');
      heading.append(node('strong', '', asText(notification.title || notification.event_trigger, 'Application Update')));
      const when = node('time', '', formattedDate(notification.timestamp || notification.created_at, true));
      if (notification.timestamp || notification.created_at) when.dateTime = String(notification.timestamp || notification.created_at);
      heading.append(when);
      copy.append(heading, node('p', '', asText(notification.message, 'A new update is available.')));
      row.append(avatar, copy);
      list.append(row);
    }
  }

  function showApplication(id) {
    const value = applicationsById.get(id);
    if (!value) return;
    const details = $('applicationDialogDetails');
    details.replaceChildren();
    const fields = [
      ['Application ID', id],
      ['Child', asText(value.child_name)],
      ['Admission Round', asText(value.round_name || value.admission_round_name || value.admission_grade)],
      ['Status', asText(value.status)],
      ['Last Updated', formattedDate(value.updated_at || value.last_updated || value.created_at || value.submitted_at, true)]
    ];
    for (const [key, val] of fields) {
      details.append(node('dt', '', key), node('dd', '', val));
    }
    $('applicationDialog').showModal();
  }

  function render(data) {
    if (!data || typeof data !== 'object' || !data.applicant ||
        !Array.isArray(data.children) || !Array.isArray(data.applications) ||
        !Array.isArray(data.action_required) || !Array.isArray(data.notifications)) {
      throw new Error('Dashboard API returned an unexpected data structure.');
    }
    updateIdentity(data.applicant);
    $('countChildren').textContent = String(data.children.length);
    $('countApplications').textContent = String(data.applications.length);
    $('countActions').textContent = String(data.action_required.length);
    allApplications = data.applications;
    allNotifications = data.notifications;
    showAllApplications = false;
    showAllNotifications = false;
    $('viewAllApplicationsLabel').textContent = 'View All Applications';
    $('viewAllNotificationsLabel').textContent = 'View All';
    renderApplications(data.applications);
    renderChildren(data.children);
    renderActions(data.action_required);
    renderDates(data.important_dates);
    renderNotifications(data.notifications);
    // Notification records do not contain read/unread state; never label their count "unread".
    const count = $('sidebarNotificationCount');
    if (count) {
      count.hidden = data.notifications.length === 0;
      count.textContent = data.notifications.length > 99 ? '99+' : String(data.notifications.length);
      count.title = 'Recent notifications (not an unread count)';
    }
  }

  async function load() {
    $('dashboardAlert').hidden = true;
    $('dashboard-main').setAttribute('aria-busy', 'true');
    try {
      const response = await fetch(api, {
        method: 'GET', credentials: 'same-origin', cache: 'no-store',
        headers: { Accept: 'application/json' }
      });
      if (response.status === 401) {
        window.location.replace(login);
        return;
      }
      const contentType = response.headers.get('content-type') || '';
      if (!contentType.includes('application/json')) throw new Error(`Server returned a non-JSON response (${response.status}).`);
      const body = await response.json();
      if (!response.ok || body.success !== true) {
        throw new Error(response.status === 403 ? 'You do not have permission to access the Applicant Dashboard.' : asText(body.message, `Dashboard request failed (${response.status}).`));
      }
      render(body.data);
    } catch (error) {
      $('dashboardAlertText').textContent = 'Unable to load your dashboard. ' + (error.message || 'Please try again.');
      $('dashboardAlert').hidden = false;
      // Do not leave misleading sample counts in the UI after a failed request.
      $('countChildren').textContent = '—';
      $('countApplications').textContent = '—';
      $('countActions').textContent = '—';
      empty($('childrenList'), 'Dashboard data unavailable.');
      empty($('actionsList'), 'Dashboard data unavailable.');
      empty($('notificationsList'), 'Dashboard data unavailable.');
      empty($('importantDatesList'), 'Dashboard data unavailable.');
      $('applicationsBody').replaceChildren();
      const row = node('tr');
      const cell = node('td', 'empty-table', 'Dashboard data unavailable.');
      cell.colSpan = 6;
      row.append(cell);
      $('applicationsBody').append(row);
      console.error('SAMS Dashboard request failed:', error);
    } finally {
      $('dashboard-main').removeAttribute('aria-busy');
    }
  }

  $('applicationsBody').addEventListener('click', (event) => {
    const button = event.target.closest('[data-application-id]');
    if (button) showApplication(button.dataset.applicationId);
  });
  $('actionsList').addEventListener('click', (event) => {
    const button = event.target.closest('[data-application-id]');
    if (button) showApplication(button.dataset.applicationId);
  });
  document.querySelectorAll('[data-close-dialog]').forEach(button => {
    button.addEventListener('click', () => $('applicationDialog').close());
  });
  $('applicationDialog').addEventListener('click', (event) => {
    if (event.target === $('applicationDialog')) $('applicationDialog').close();
  });
  $('viewAllApplications').addEventListener('click', (event) => {
    event.preventDefault();
    showAllApplications = !showAllApplications;
    $('viewAllApplicationsLabel').textContent = showAllApplications ? 'Show Recent' : 'View All Applications';
    renderApplications(allApplications);
  });
  $('viewAllNotifications').addEventListener('click', (event) => {
    event.preventDefault();
    showAllNotifications = !showAllNotifications;
    $('viewAllNotificationsLabel').textContent = showAllNotifications ? 'Show Recent' : 'View All';
    renderNotifications(allNotifications);
  });
  $('retryDashboard').addEventListener('click', load);
  load();
})();
