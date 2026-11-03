<?php
declare(strict_types=1);
if (!defined('SAMS_APPLICANT_VIEW')) { http_response_code(404); exit; }
$iconPath = $assetBase . 'img/icons.svg#';
?>
<nav class="children-breadcrumb" aria-label="Breadcrumb"><a href="<?= sams_url_html('page.applicant.dashboard') ?>">Dashboard</a><span aria-hidden="true">›</span><a href="/frontend-new/applicant/children.php">My Children</a><span aria-hidden="true">›</span><span aria-current="page">Child Details</span></nav>
<div class="children-heading compact"><div><h1>Child Details</h1><p>View the personal details registered for this child.</p></div></div>
<section class="children-form-banner"><div><h2>Child Profile Overview</h2><p>Registered information, guardian relationship and application status.</p></div><svg class="icon" aria-hidden="true"><use href="<?= $iconPath ?>user-round"></use></svg></section>
<div class="children-alert" id="childDetailsAlert" role="alert" hidden><p id="childDetailsAlertText"></p><a class="btn btn-outline" href="/frontend-new/applicant/children.php">Back to My Children</a></div>
<div id="childDetailsContent" class="children-details-grid" aria-busy="true">
  <div class="child-details-card"><p class="children-loading">Loading child details…</p></div>
</div>
<dialog id="deleteChildDialog" class="child-confirm-dialog" aria-labelledby="deleteChildHeading">
  <h2 id="deleteChildHeading">Remove this child?</h2>
  <p>Removing a child hides their profile from this account and associated application views. This action should only be used to correct an incorrect registration.</p>
  <p><strong>This operation cannot be undone from the Applicant Portal.</strong></p>
  <div class="child-dialog-actions">
    <button class="btn btn-outline" type="button" id="cancelDeleteChild">Cancel</button>
    <button class="btn btn-danger" type="button" id="confirmDeleteChild">Remove Child</button>
  </div>
</dialog>
