<?php
declare(strict_types=1);
if (!defined('SAMS_APPLICANT_VIEW')) { http_response_code(404); exit; }
$iconsHref = $assetBase . 'img/icons.svg#';
?>
<div class="dashboard-heading">
  <h1>Dashboard</h1>
  <p>Your admission overview and next steps</p>
</div>
<div class="dashboard-alert" id="dashboardAlert" role="alert" hidden>
  <svg class="icon"><use href="<?= $iconsHref ?>alert-triangle"></use></svg>
  <span id="dashboardAlertText"></span>
  <button class="btn btn-outline" type="button" id="retryDashboard">Try again</button>
</div>

<section class="welcome-banner" aria-labelledby="welcomeTitle">
  <div class="welcome-copy">
    <h2 id="welcomeTitle">Welcome back, Parent / Guardian!</h2>
    <p>Manage your child's admission journey, applications and important actions in one place.</p>
  </div>
  <img src="<?= $assetBase ?>img/school-illustration.svg" class="welcome-illustration" width="370" height="155" alt="" aria-hidden="true">
</section>

<section class="summary-grid" aria-label="Applicant dashboard summary">
  <article class="summary-card">
    <span class="summary-icon summary-icon-blue"><svg class="icon"><use href="<?= $iconsHref ?>users"></use></svg></span>
    <div class="summary-details"><h2>Registered Children</h2><strong id="countChildren" aria-live="polite">—</strong></div>
    <a class="summary-link" href="#children-panel" data-not-ready="My Children management">Manage Children <svg class="icon"><use href="<?= $iconsHref ?>arrow-right"></use></svg></a>
  </article>
  <article class="summary-card">
    <span class="summary-icon summary-icon-green"><svg class="icon"><use href="<?= $iconsHref ?>file-text"></use></svg></span>
    <div class="summary-details"><h2>My Applications</h2><strong id="countApplications" aria-live="polite">—</strong></div>
    <a class="summary-link" href="#applications-panel" data-section-link>View Applications <svg class="icon"><use href="<?= $iconsHref ?>arrow-right"></use></svg></a>
  </article>
  <article class="summary-card">
    <span class="summary-icon summary-icon-amber"><svg class="icon"><use href="<?= $iconsHref ?>alert-triangle"></use></svg></span>
    <div class="summary-details"><h2>Action Required</h2><strong id="countActions" aria-live="polite">—</strong></div>
    <a class="summary-link" href="#actions-panel" data-section-link>View Pending <svg class="icon"><use href="<?= $iconsHref ?>arrow-right"></use></svg></a>
  </article>
</section>

<div class="dashboard-columns">
  <div class="dashboard-left-column">
    <section class="dashboard-panel applications-panel" id="applications-panel" aria-labelledby="applicationsTitle">
      <div class="panel-header">
        <div class="panel-heading"><svg class="icon"><use href="<?= $iconsHref ?>file-text"></use></svg><h2 id="applicationsTitle">My Applications</h2></div>
        <a class="panel-link" id="viewAllApplications" href="#applications-panel"><span id="viewAllApplicationsLabel">View All Applications</span> <svg class="icon"><use href="<?= $iconsHref ?>arrow-right"></use></svg></a>
      </div>
      <div class="applications-table-scroll">
        <table class="applications-table">
          <thead><tr><th>Application No.</th><th>Child</th><th>Admission Round</th><th>Status</th><th>Last Updated</th><th><span class="sr-only">Action</span></th></tr></thead>
          <tbody id="applicationsBody"><tr><td colspan="6" class="loading-table">Loading applications…</td></tr></tbody>
        </table>
      </div>
    </section>
    <section class="dashboard-panel children-panel" id="children-panel" aria-labelledby="childrenTitle">
      <div class="panel-header">
        <div class="panel-heading"><svg class="icon"><use href="<?= $iconsHref ?>users"></use></svg><h2 id="childrenTitle">My Children</h2></div>
        <button class="btn btn-primary btn-add-child" type="button" data-not-ready="Add Child">Add Child <svg class="icon"><use href="<?= $iconsHref ?>plus"></use></svg></button>
      </div>
      <div id="childrenList" class="children-list" aria-live="polite"><div class="loading-state">Loading children…</div></div>
    </section>
  </div>

  <div class="dashboard-right-column">
    <section class="dashboard-panel actions-panel" id="actions-panel" aria-labelledby="actionsTitle">
      <div class="panel-header panel-header-alert">
        <div class="panel-heading"><svg class="icon"><use href="<?= $iconsHref ?>alert-triangle"></use></svg><h2 id="actionsTitle">Action Required</h2></div>
        <span class="count-pill" id="actionsBadge" hidden></span>
      </div>
      <div id="actionsList" class="actions-list" aria-live="polite"><div class="loading-state">Checking required actions…</div></div>
    </section>
    <section class="dashboard-panel dates-panel" id="dates-panel" aria-labelledby="datesTitle">
      <div class="panel-header">
        <div class="panel-heading"><svg class="icon"><use href="<?= $iconsHref ?>calendar-days"></use></svg><h2 id="datesTitle">Important Dates</h2></div>
      </div>
      <div id="importantDatesList" class="dates-list" aria-live="polite"><div class="loading-state">Loading important dates…</div></div>
    </section>
    <section class="dashboard-panel notifications-panel" id="notifications-panel" aria-labelledby="notificationsTitle">
      <div class="panel-header">
        <div class="panel-heading"><svg class="icon"><use href="<?= $iconsHref ?>bell"></use></svg><h2 id="notificationsTitle">Recent Notifications</h2></div>
        <a class="panel-link" id="viewAllNotifications" href="#notifications-panel"><span id="viewAllNotificationsLabel">View All</span> <svg class="icon"><use href="<?= $iconsHref ?>arrow-right"></use></svg></a>
      </div>
      <div id="notificationsList" class="notifications-list" aria-live="polite"><div class="loading-state">Loading notifications…</div></div>
    </section>
  </div>
</div>
