<?php
declare(strict_types=1);
if (!defined('SAMS_APPLICANT_VIEW')) { http_response_code(404); exit; }
$icons = $assetBase . 'img/icons.svg#';
?>
<header class="apps-heading"><div><h1>My Applications</h1><p>View and manage your child's admission applications.</p></div><a class="btn btn-primary apps-create" href="/frontend-new/applicant/application-create.php"><svg class="icon"><use href="<?= $icons ?>plus"></use></svg> Create New Application</a></header>
<div id="appsError" class="apps-error" role="alert" hidden><p id="appsErrorText"></p><button id="appsRetry" class="btn btn-outline" type="button">Try again</button></div>
<section class="apps-overview" aria-label="Applications overview"><span class="apps-overview-icon"><svg class="icon"><use href="<?= $icons ?>file-text"></use></svg></span><div><h2>Applications Overview</h2><p>Track the status of submitted applications and take action when required.</p></div><img src="<?= $assetBase ?>img/school-illustration.svg" width="280" height="100" alt="" aria-hidden="true"></section>
<section class="apps-filter-bar" aria-label="Filter applications">
<label class="apps-search"><span class="sr-only">Search applications</span><input id="appsSearch" type="search" placeholder="Search application number, child or school" autocomplete="off"></label>
<label class="apps-filter"><span class="sr-only">Filter by child</span><select id="appsChild"><option value="">All Children</option></select></label>
<label class="apps-filter"><span class="sr-only">Filter by status</span><select id="appsStatus"><option value="">All Statuses</option></select></label>
<button class="btn btn-outline" id="appsReset" type="button">Reset</button>
</section>
<section class="apps-card" aria-labelledby="appsTableTitle"><h2 class="sr-only" id="appsTableTitle">Applications list</h2><div class="apps-table-scroll"><table class="apps-table"><thead><tr><th>Application No.</th><th>Child</th><th>Admission Round</th><th>Preferred School (1st)</th><th>Status</th><th>Last Updated</th><th>Action</th></tr></thead><tbody id="appsRows"><tr><td colspan="7">Loading applications…</td></tr></tbody></table></div><footer class="apps-table-footer"><p id="appsCount" aria-live="polite">Loading…</p><div class="apps-paging"><button type="button" class="btn btn-outline" id="appsPrevious">Previous</button><span id="appsPage" aria-live="polite">1</span><button type="button" class="btn btn-outline" id="appsNext">Next</button></div></footer></section>
<aside class="apps-info-note"><svg class="icon"><use href="<?= $icons ?>info"></use></svg><p><strong>Note</strong> Application details reflect the database records. Draft editing and resuming are not yet available through the current SAMS API.</p></aside>
