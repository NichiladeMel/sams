<?php
/**
 * Notifications Center presentation.
 * !! The server supplies notifications; never hardcode counts, message text or read state.
 */
declare(strict_types=1);
if (!defined('SAMS_APPLICANT_VIEW')) { http_response_code(404); exit; }
$icons = $assetBase . 'img/icons.svg#';
?>
<nav class="notifications-breadcrumb" aria-label="Breadcrumb">
  <a href="<?= sams_url_html('page.applicant.dashboard') ?>">Dashboard</a>
  <span aria-hidden="true">›</span>
  <span aria-current="page">Notifications</span>
</nav>
<header class="notifications-page-heading">
  <div>
    <h1>Notifications Center</h1>
    <p>Stay updated on your applications, admission lists and other recorded events.</p>
  </div>
  <button type="button" class="btn btn-outline notifications-refresh" id="notificationsRefresh">
    <svg class="icon" aria-hidden="true"><use href="<?= $icons ?>refresh"></use></svg> Refresh
  </button>
</header>

<section class="notifications-summary" aria-label="Notification statistics">
  <article class="notifications-summary-card">
    <span class="notifications-summary-icon blue"><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>bell"></use></svg></span>
    <div><strong id="notificationsCountAll" aria-live="polite">—</strong><span>Total Notifications</span></div>
  </article>
  <article class="notifications-summary-card">
    <span class="notifications-summary-icon light"><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>file-text"></use></svg></span>
    <div><strong id="notificationsCountApplications">—</strong><span>Application Updates</span></div>
  </article>
  <article class="notifications-summary-card">
    <span class="notifications-summary-icon green"><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>check-circle"></use></svg></span>
    <div><strong id="notificationsCountAdmissions">—</strong><span>Admission &amp; Results</span></div>
  </article>
</section>

<div id="notificationsError" class="notifications-error" role="alert" hidden>
  <span id="notificationsErrorText"></span>
  <button type="button" class="btn btn-outline" id="notificationsRetry">Retry</button>
</div>

<div class="notifications-columns">
  <section class="notifications-panel notifications-list-panel" aria-labelledby="notificationsListTitle">
    <div class="notifications-panel-heading">
      <div>
        <h2 id="notificationsListTitle">All Notifications</h2>
        <p id="notificationsShowing" aria-live="polite">Loading notifications…</p>
      </div>
    </div>
    <div class="notifications-filters">
      <div class="notifications-chips" role="group" aria-label="Filter notification category">
        <button type="button" class="notifications-chip is-selected" data-notification-category="all" aria-pressed="true">All</button>
        <button type="button" class="notifications-chip" data-notification-category="applications" aria-pressed="false">Applications</button>
        <button type="button" class="notifications-chip" data-notification-category="admissions" aria-pressed="false">Admissions</button>
        <button type="button" class="notifications-chip" data-notification-category="appeals" aria-pressed="false">Appeals</button>
        <button type="button" class="notifications-chip" data-notification-category="other" aria-pressed="false">Other</button>
      </div>
      <div class="notifications-filter-row">
        <label class="notifications-search">
          <svg class="icon" aria-hidden="true"><use href="<?= $icons ?>search"></use></svg>
          <span class="sr-only">Search notifications</span>
          <input id="notificationsSearch" type="search" placeholder="Search notifications…" autocomplete="off">
        </label>
        <label class="notifications-select-wrapper">
          <span class="sr-only">Filter by date</span>
          <select id="notificationsDateFilter">
            <option value="all">All Time</option>
            <option value="7">Last 7 Days</option>
            <option value="30">Last 30 Days</option>
            <option value="year">This Year</option>
          </select>
        </label>
      </div>
    </div>
    <div id="notificationsItems" class="notifications-items" aria-label="Notification messages" aria-live="polite">
      <p class="notifications-empty">Loading notifications…</p>
    </div>
    <div class="notifications-pagination" id="notificationsPagination" hidden>
      <span id="notificationsPageSummary"></span>
      <div class="notifications-page-actions">
        <button type="button" class="btn btn-outline" id="notificationsPrevious">Previous</button>
        <span id="notificationsPageNumber" class="notifications-page-number"></span>
        <button type="button" class="btn btn-outline" id="notificationsNext">Next</button>
      </div>
    </div>
  </section>

  <section id="notificationDetailPanel" class="notifications-panel notifications-detail-panel" aria-label="Notification details">
    <div id="notificationsDetailEmpty" class="notifications-detail-empty">
      <svg class="icon" aria-hidden="true"><use href="<?= $icons ?>bell"></use></svg>
      <h2 id="notificationDetailTitle">Notification Details</h2>
      <p>Select a notification to read the complete message.</p>
    </div>
    <div id="notificationsDetailContent" hidden>
      <div class="notifications-detail-heading">
        <span id="notificationDetailIcon" class="notifications-detail-icon"><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>file-text"></use></svg></span>
        <div class="notifications-detail-headcopy">
          <span id="notificationDetailType" class="notifications-type-badge">Update</span>
          <h2 id="notificationDetailHeading" tabindex="-1">Notification Details</h2>
          <time id="notificationDetailDate"></time>
        </div>
      </div>
      <div class="notifications-detail-message" id="notificationDetailMessage"></div>
      <dl class="notifications-meta" id="notificationDetailMeta">
        <div><dt>Child</dt><dd id="notificationDetailChild">—</dd></div>
        <div><dt>Application</dt><dd id="notificationDetailApplication">—</dd></div>
        <div><dt>Recorded Event</dt><dd id="notificationDetailEvent">—</dd></div>
      </dl>
      <div class="notifications-detail-footer">
        <button type="button" class="btn btn-outline" id="notificationsBackToList">Back to Notifications</button>
        <a class="btn btn-primary" id="notificationApplicationLink" href="/frontend-new/applicant/applications.php" hidden>View Application</a>
      </div>
    </div>
  </section>
</div>
<div class="notifications-info-note">
  <svg class="icon" aria-hidden="true"><use href="<?= $icons ?>info"></use></svg>
  <p>The current SAMS API records notifications but does not track whether they have been read. Selection does not mark a message as read; unread counts and “Mark all as read” are unavailable.</p>
</div>
