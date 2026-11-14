<?php
declare(strict_types=1);
$icons = e($iconsHref);
?>
<nav class="apps-breadcrumb" aria-label="Breadcrumb"><a href="/applicant/applications">My Applications</a><span aria-hidden="true">›</span><span>Application Details</span></nav>
<header class="apps-heading"><div><h1>Application Details</h1><p>Review the recorded information and current status of your child's application.</p></div></header>
<div id="appsError" class="apps-error" role="alert" hidden><p id="appsErrorText"></p><button id="appsRetry" class="btn btn-outline" type="button">Retry</button></div>
<section class="apps-submitted-banner" aria-label="Application status"><div><h2 id="appsDetailStatus">Loading application…</h2><p id="appsDetailStatusHelp">Retrieving official application details.</p></div><div class="apps-banner-identity"><span>Application No.</span><strong id="appsDetailId">—</strong></div><div class="apps-banner-identity"><span>Submitted On</span><strong id="appsDetailDate">—</strong></div></section>
<div class="apps-detail-grid">
<div class="apps-detail-column">
<section class="apps-card apps-section" aria-labelledby="appsInfoTitle"><h2 id="appsInfoTitle">Application Overview</h2><dl id="appsDetailSummary" class="apps-data-grid"><div><dt>Status</dt><dd>Loading…</dd></div></dl></section>
<section class="apps-card apps-section" aria-labelledby="appsPreferencesTitle"><h2 id="appsPreferencesTitle">School Preferences</h2><div id="appsDetailPreferences" class="apps-detail-list">Loading…</div></section>
<section class="apps-card apps-section" aria-labelledby="appsCategoriesTitle"><h2 id="appsCategoriesTitle">Admission Categories</h2><div id="appsDetailCategories" class="apps-detail-list">Loading…</div></section>
<section class="apps-card apps-section" aria-labelledby="appsResponsesTitle"><h2 id="appsResponsesTitle">Application Answers</h2><dl id="appsDetailResponses" class="apps-data-grid"></dl></section>
</div><div class="apps-detail-column">
<section class="apps-card apps-section" aria-labelledby="appsTimelineTitle"><h2 id="appsTimelineTitle">Recorded Progress</h2><div id="appsTimeline" class="apps-timeline">Loading…</div><p class="apps-muted">Verification and assessment stages are shown only when supported by an official status record.</p></section>
<section class="apps-card apps-section" aria-labelledby="appsDocsTitle"><h2 id="appsDocsTitle">Submitted Documents</h2><div id="appsDetailDocuments" class="apps-detail-list">Loading…</div></section>
</div></div>
<section class="apps-card apps-section" id="appsLifecycle" aria-labelledby="appsLifecycleTitle">
  <h2 id="appsLifecycleTitle">Recorded Admission Progress</h2>
  <p id="appsLifecycleNotice" class="apps-muted">Loading recorded stages. These do not imply an official offer.</p>
  <ol id="appsLifecycleStages" class="apps-lifecycle-stages" aria-label="Recorded stages"></ol>
  <h3 class="apps-lifecycle-subtitle">School preference records</h3>
  <div id="appsLifecyclePreferences" class="apps-detail-list"></div>
  <p id="appsLifecycleError" role="alert" hidden></p>
</section>
<section class="apps-card apps-section" id="appsManageSection" aria-label="Application actions">
  <h2>Application actions</h2>
  <p id="appsEditReason" class="apps-muted" role="status">Checking whether full editing is permitted.</p>
  <a id="appsEditLink" class="btn btn-outline" href="#" hidden>Edit Application</a>
  <p id="appsWithdrawReason" class="apps-muted" role="status">Checking withdrawal availability.</p>
  <button type="button" id="appsWithdrawButton" class="btn btn-outline apps-withdraw-button" hidden disabled>Withdraw Application</button>
  <dialog id="appsWithdrawDialog" aria-labelledby="appsWithdrawTitle" class="apps-withdraw-dialog">
    <h3 id="appsWithdrawTitle">Withdraw this application?</h3>
    <p>This removes the application from your active list. Historical records are retained for audit.</p>
    <p>This action cannot be undone through the Applicant portal.</p>
    <div class="apps-dialog-actions">
      <button type="button" class="btn btn-outline" id="appsWithdrawCancel">Cancel</button>
      <button type="button" class="btn apps-withdraw-button" id="appsWithdrawConfirm">Confirm Withdrawal</button>
    </div>
  </dialog>
  <button type="button" class="btn btn-outline" id="appsPrintSummary">Print application summary</button>
</section>
<div class="apps-bottom-nav"><a class="btn btn-outline" href="/applicant/applications">← Back to My Applications</a></div>
