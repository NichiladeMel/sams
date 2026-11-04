<?php
/** Appeal detail view re-fetches the current user's appeal list and only displays a matching owned ID. */
declare(strict_types=1);
if (!defined('SAMS_APPLICANT_VIEW')) { http_response_code(404); exit; }
$icons = $assetBase . 'img/icons.svg#';
?>
<nav class="appeals-crumb" aria-label="Breadcrumb"><a href="/frontend-new/applicant/appeals.php">Appeals / Objections</a><span aria-hidden="true">›</span><span>Appeal Details</span></nav>
<header class="appeals-heading appeals-heading-inner"><div><h1>Appeal Details</h1><p>Review the information and current recorded status of this appeal.</p></div></header>
<div id="appealDetailsSuccess" class="appeals-success" role="status" hidden><svg class="icon"><use href="<?= $icons ?>check-circle"></use></svg><div><strong>Appeal submitted successfully</strong><p>Your appeal has been recorded. Its current status is shown below.</p></div></div>
<div class="appeals-error" id="appealDetailsError" role="alert" hidden><span id="appealDetailsErrorText"></span><button type="button" class="btn btn-outline" id="appealDetailsRetry">Retry</button></div>
<div class="appeals-details-layout" id="appealDetailsContent" hidden>
  <div class="appeals-details-main">
    <section class="appeals-panel appeals-detail-card"><div class="appeals-detail-card-heading"><h2>Appeal Information</h2><span id="appealDetailStatus" class="appeals-status">—</span></div><dl class="appeals-info-grid"><div><dt>Appeal Number</dt><dd id="appealDetailId">—</dd></div><div><dt>Appeal Type</dt><dd id="appealDetailType">—</dd></div><div><dt>Admission List</dt><dd id="appealDetailList">—</dd></div><div><dt>Submitted Date</dt><dd>Not recorded by the current system</dd></div></dl></section>
    <section class="appeals-panel appeals-detail-card"><h2>Reason / Justification</h2><p id="appealDetailBody" class="appeals-text-block">—</p></section>
  </div>
  <div class="appeals-details-side"><section class="appeals-panel appeals-detail-card"><h2>Recorded Status</h2><div class="appeals-recorded-status" id="appealRecordedStatus">—</div><p class="appeals-muted">The current API only exposes the saved status. A detailed review timeline, decision notice and decision date are not yet available.</p></section><section class="appeals-panel appeals-detail-card"><h2>What Can I Do?</h2><p class="appeals-muted">You can return to the appeals list to check for a status change. Withdrawal, editing and downloading a PDF are not currently supported by this API.</p></section></div>
</div>
<a class="btn btn-outline appeals-back-link" href="/frontend-new/applicant/appeals.php">← Back to My Appeals</a>
