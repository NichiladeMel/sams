<?php
declare(strict_types=1);
if (!defined('SAMS_APPLICANT_VIEW')) { http_response_code(404); exit; }
$icons = $assetBase . 'img/icons.svg#';
?>
<nav class="apps-breadcrumb" aria-label="Breadcrumb"><a href="/frontend-new/applicant/applications.php">My Applications</a><span aria-hidden="true">›</span><span>Application Details</span></nav>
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
<section class="apps-card apps-section" id="appsManageSection" aria-labelledby="appsManageTitle">
  <h2 id="appsManageTitle">Manage Application</h2>
  <p class="apps-muted">Changes and withdrawal are limited by admission rules. Printed summaries are not official offer letters.</p>
  <div class="apps-manage-actions">
    <button type="button" class="btn btn-outline" id="appsPrintSummary">Print application summary</button>
    <button type="button" class="btn btn-outline" id="appsEditAnswers" hidden>Edit answers</button>
    <button type="button" class="btn btn-danger" id="appsWithdraw" hidden>Withdraw application</button>
  </div>
  <p id="appsManageNotice" class="apps-muted" role="status">Checking permitted actions…</p>
  <form id="appsEditForm" class="apps-inline-editor" hidden>
    <h3>Update submitted answers</h3>
    <p class="apps-muted">Only text answers may be edited here. School preferences, categories and uploaded documents remain unchanged.</p>
    <div id="appsEditFields" class="apps-field-grid"></div>
    <div class="apps-manage-actions">
      <button type="submit" class="btn btn-primary" id="appsSaveAnswers">Save answers</button>
      <button type="button" class="btn btn-outline" id="appsCancelEdit">Cancel</button>
    </div>
  </form>
</section>
<div class="apps-bottom-nav"><a class="btn btn-outline" href="/frontend-new/applicant/applications.php">← Back to My Applications</a></div>
