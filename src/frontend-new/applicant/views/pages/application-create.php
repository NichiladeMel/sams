<?php
declare(strict_types=1);
if (!defined('SAMS_APPLICANT_VIEW')) { http_response_code(404); exit; }
$icons = $assetBase . 'img/icons.svg#';
?>
<nav class="apps-breadcrumb" aria-label="Breadcrumb"><a href="/frontend-new/applicant/applications.php">My Applications</a><span aria-hidden="true">›</span><span>Create New Application</span></nav>
<header class="apps-heading"><div><h1>Create New Application</h1><p>Prepare and submit an admission application for your child.</p></div></header>
<div id="appsError" class="apps-error" role="alert" hidden><p id="appsErrorText"></p><button id="appsRetry" type="button" class="btn btn-outline">Retry loading</button></div>
<section id="appsWizard" hidden>
<ol id="appsSteps" class="apps-steps" aria-label="Application steps"><li>Select Child</li><li>Application Details</li><li>School Preferences</li><li>Category &amp; Documents</li><li>Review &amp; Submit</li></ol>
<div class="apps-wizard-grid"><section class="apps-card apps-wizard-main" aria-live="polite" aria-labelledby="appsStepTitle"><h2 id="appsStepTitle">Step 1 of 5: Select Child</h2><p id="appsStepDescription" class="apps-muted"></p><div id="appsWizardContent"></div><div id="appsStepError" class="apps-error" role="alert" hidden></div><div class="apps-wizard-footer"><button class="btn btn-outline" type="button" id="appsBack">← Back</button><button class="btn btn-primary" type="button" id="appsContinue">Continue →</button></div></section>
<aside class="apps-wizard-side"><div class="apps-card apps-section"><h2>Application Progress</h2><ol class="apps-side-steps" id="appsProgress"><li>Select Child</li><li>Application Details</li><li>School Preferences</li><li>Category &amp; Documents</li><li>Review &amp; Submit</li></ol></div><div class="apps-info-note"><svg class="icon"><use href="<?= $icons ?>info"></use></svg><p><strong>Before you submit</strong> Check your child's information, rank schools, complete the available form fields and upload valid documents. Draft saving is not supported yet.</p></div></aside></div>
</section>
<div id="appsWizardLoading" class="apps-card apps-loading">Loading available admission rounds…</div>
