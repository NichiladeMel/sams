<?php
/** Applicant appeal overview — all displayed records are loaded from the authenticated API. */
declare(strict_types=1);
if (!defined('SAMS_APPLICANT_VIEW')) { http_response_code(404); exit; }
$icons = $assetBase . 'img/icons.svg#';
?>
<header class="appeals-heading">
  <div><h1>Appeals / Objections</h1><p>Review your submitted appeals and their recorded outcomes.</p></div>
  <a class="btn btn-primary appeals-primary-action" href="/frontend-new/applicant/appeal-create.php"><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>plus"></use></svg> Submit New Appeal</a>
</header>
<section class="appeals-notice" aria-label="Appeal information"><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>info"></use></svg><div><strong>About Appeals &amp; Objections</strong><p>Appeals are associated with an admission list that you are eligible to appeal. Eligibility depends on your application's inclusion in the list. The current system does not publish appeal deadlines or decisions with a separate verification timeline.</p></div></section>
<section class="appeals-stats" aria-label="Appeal statistics">
  <article class="appeals-stat"><span class="appeals-stat-icon blue"><svg class="icon"><use href="<?= $icons ?>file-text"></use></svg></span><div><strong id="appealsTotal">—</strong><span>Total Appeals</span></div></article>
  <article class="appeals-stat"><span class="appeals-stat-icon amber"><svg class="icon"><use href="<?= $icons ?>clock"></use></svg></span><div><strong id="appealsPending">—</strong><span>Pending / Under Review</span></div></article>
  <article class="appeals-stat"><span class="appeals-stat-icon green"><svg class="icon"><use href="<?= $icons ?>check-circle"></use></svg></span><div><strong id="appealsResolved">—</strong><span>Resolved / Approved</span></div></article>
  <article class="appeals-stat"><span class="appeals-stat-icon red"><svg class="icon"><use href="<?= $icons ?>x"></use></svg></span><div><strong id="appealsRejected">—</strong><span>Rejected</span></div></article>
</section>
<div class="appeals-error" id="appealsError" role="alert" hidden><span id="appealsErrorText"></span><button class="btn btn-outline" type="button" id="appealsRetry">Try again</button></div>
<section class="appeals-panel" aria-labelledby="appealsListTitle">
  <div class="appeals-panel-title"><h2 id="appealsListTitle">My Appeals / Objections</h2><p>Search, filter and open the full details of an appeal.</p></div>
  <form class="appeals-filter-grid" id="appealsFilters" role="search">
    <label class="appeals-search"><span class="sr-only">Search by appeal number, list or reason</span><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>search"></use></svg><input type="search" id="appealsSearch" placeholder="Search appeal number, list or reason…" autocomplete="off"></label>
    <label><span class="sr-only">Filter by type</span><select id="appealsType"><option value="">All Appeal Types</option><option value="ranking">Ranking</option><option value="information">Information</option><option value="other">Other</option></select></label>
    <label><span class="sr-only">Filter by status</span><select id="appealsStatus"><option value="">All Statuses</option></select></label>
    <button class="btn btn-outline" id="appealsClear" type="button">Reset</button>
  </form>
  <div class="appeals-table-wrap"><table class="appeals-table"><thead><tr><th>Appeal No.</th><th>Admission List</th><th>Type</th><th>Reason</th><th>Status</th><th>Action</th></tr></thead><tbody id="appealsRows"><tr><td colspan="6" class="appeals-empty-cell">Loading appeals…</td></tr></tbody></table></div>
  <footer class="appeals-pagination"><span id="appealsCount" aria-live="polite">Loading…</span><div><button type="button" class="btn btn-outline" id="appealsPrev">Previous</button><span class="appeals-page" id="appealsPage">1</span><button type="button" class="btn btn-outline" id="appealsNext">Next</button></div></footer>
</section>
<aside class="appeals-footer-note"><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>info"></use></svg><p>The application currently stores appeal type, linked list, reason and status. Submitted dates, attachments, withdrawal and downloadable appeal PDFs are not available in the current database/API.</p></aside>
