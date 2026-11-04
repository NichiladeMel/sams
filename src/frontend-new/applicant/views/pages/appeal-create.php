<?php
/** Four-stage appeal flow; no fake file upload or deadlines. */
declare(strict_types=1);
if (!defined('SAMS_APPLICANT_VIEW')) { http_response_code(404); exit; }
$icons = $assetBase . 'img/icons.svg#';
?>
<nav class="appeals-crumb" aria-label="Breadcrumb"><a href="/frontend-new/applicant/appeals.php">Appeals / Objections</a><span aria-hidden="true">›</span><span>Submit New Appeal</span></nav>
<header class="appeals-heading appeals-heading-inner"><div><h1>Submit New Appeal / Objection</h1><p>Request a review of a recorded admission-list outcome.</p></div></header>
<div id="appealFormError" class="appeals-error" role="alert" hidden><span id="appealFormErrorText"></span><button id="appealFormRetry" type="button" class="btn btn-outline" hidden>Retry</button></div>
<ol class="appeals-steps" id="appealsSteps" aria-label="Submission progress"><li class="is-current" aria-current="step"><span>1</span>Appeal Details</li><li><span>2</span>Reason &amp; Justification</li><li><span>3</span>Supporting Information</li><li><span>4</span>Review &amp; Submit</li></ol>
<div class="appeals-wizard-grid">
  <section class="appeals-panel appeals-wizard-main" aria-labelledby="appealWizardTitle">
    <h2 id="appealWizardTitle">Step 1: Appeal Details</h2><p class="appeals-muted" id="appealWizardSubtitle">Choose an eligible admission list and the reason category.</p>
    <form id="appealWizardForm" novalidate>
      <div class="appeals-stage" data-appeal-stage="1">
        <label class="appeals-field" for="appealListId"><span>Eligible Admission List <em>*</em></span><select id="appealListId" name="list_id" required><option value="">Loading eligible lists…</option></select><small>Only lists linked to one of your applications are returned by the SAMS API.</small></label>
        <label class="appeals-field" for="appealType"><span>Appeal Type <em>*</em></span><select id="appealType" name="type" required><option value="">Select appeal type</option><option value="Ranking">Ranking — review an admission-list ranking</option><option value="Information">Information — request a review of recorded information</option><option value="Other">Other — another concern about this list</option></select></label>
        <div class="appeals-subtle"><strong>Before continuing</strong><p>Check which published admission list your request concerns. The current API does not provide a separate child/application selector, appeal window, or decision type for this form.</p></div>
      </div>
      <div class="appeals-stage" data-appeal-stage="2" hidden>
        <label class="appeals-field" for="appealBody"><span>Reason / Justification <em>*</em></span><textarea id="appealBody" name="body" maxlength="5000" rows="9" required placeholder="Explain what you would like reviewed. Include relevant facts, such as the admission list, recorded information, and why you believe a review is needed."></textarea><small><span id="appealBodyCount">0</span> characters · Combined submission is limited to 5000 UTF-8 bytes.</small></label>
        <div class="appeals-subtle"><strong>Suggested structure</strong><p>State the concern, explain the facts clearly, and describe what outcome or clarification you are requesting. Do not include passwords or unrelated personal data.</p></div>
      </div>
      <div class="appeals-stage" data-appeal-stage="3" hidden>
        <div class="appeals-subtle appeals-no-uploads"><strong>Supporting documents are not supported yet</strong><p>The current SAMS <code>appeal</code> table and submission API have no document-attachment fields. No files are collected or uploaded on this screen.</p></div>
        <label class="appeals-field" for="appealExtra"><span>Additional Supporting Information <small>(optional)</small></span><textarea id="appealExtra" rows="6" maxlength="1500" placeholder="Describe any relevant documents or additional facts that reviewers should consider. This text will be included in your appeal reason."></textarea><small><span id="appealExtraCount">0</span> / 1500 characters. Combined submission must not exceed 5000 UTF-8 bytes.</small></label>
      </div>
      <div class="appeals-stage" data-appeal-stage="4" hidden>
        <div class="appeals-review"><h3>Appeal Summary</h3><dl><div><dt>Admission List</dt><dd id="appealReviewList">—</dd></div><div><dt>Appeal Type</dt><dd id="appealReviewType">—</dd></div></dl><h3>Reason / Justification</h3><p class="appeals-text-block" id="appealReviewBody">—</p><h3 id="appealReviewExtraTitle">Additional Supporting Information</h3><p class="appeals-text-block" id="appealReviewExtra">—</p></div>
        <label class="appeals-confirm"><input type="checkbox" id="appealDeclaration"><span>I confirm that the information in this appeal is accurate to the best of my knowledge and I understand that the request will be sent for review.</span></label>
      </div>
      <div class="appeals-wizard-footer"><button type="button" class="btn btn-outline" id="appealBack">Back to Appeals</button><button type="button" class="btn btn-primary" id="appealForward" disabled>Continue</button></div>
    </form>
  </section>
  <aside class="appeals-side-column">
    <section class="appeals-panel appeals-side-card"><h2><svg class="icon"><use href="<?= $icons ?>info"></use></svg> Appeal Guidelines</h2><ul><li>Choose an eligible admission list.</li><li>Select the appropriate type: Ranking, Information or Other.</li><li>Provide a clear, specific justification.</li><li>Review the entered information before submitting.</li></ul></section>
    <section class="appeals-panel appeals-side-card"><h2><svg class="icon"><use href="<?= $icons ?>check-circle"></use></svg> Submission Eligibility</h2><p>Available lists are supplied by the authenticated SAMS API. List membership is checked again when you submit.</p><p class="appeals-side-warning">Appeal period dates and publication status are not available through the current API. Contact the admission authority for applicable deadlines.</p></section>
  </aside>
</div>
