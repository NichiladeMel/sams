<?php
/** Read-only, API-backed school directory. No fictional location/type/grade data. */
declare(strict_types=1);
if (!defined('SAMS_APPLICANT_VIEW')) { http_response_code(404); exit; }
$icons = $assetBase . 'img/icons.svg#';
?>
<div class="schools-heading"><h1>Schools</h1><p>Search and explore schools participating in the SAMS admission process.</p></div>
<section class="schools-hero" aria-label="Find schools">
  <div class="schools-hero-icon"><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>search"></use></svg></div>
  <div class="schools-hero-copy"><h2>Find Schools</h2><p>Search using a school name or address, and explore its admission rounds and contact information.</p></div>
  <img src="<?= $assetBase ?>img/school-illustration.svg" width="270" height="110" alt="" aria-hidden="true">
</section>
<div class="schools-error" id="schoolsError" role="alert" hidden><p id="schoolsErrorText"></p><button type="button" class="btn btn-outline" id="schoolsRetry">Retry loading</button></div>
<form class="schools-filters" id="schoolsFilters" role="search">
  <label class="schools-input"><span class="sr-only">Search by school name or address</span><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>search"></use></svg><input type="search" id="schoolsSearch" placeholder="Search school name or address…" autocomplete="off"></label>
  <label class="schools-filter"><span class="sr-only">Admission round</span><select id="schoolsRound"><option value="">All Admission Rounds</option></select></label>
  <label class="schools-filter"><span class="sr-only">Admission availability</span><select id="schoolsStatus"><option value="">All Admission Statuses</option><option value="open">Applications Open</option><option value="upcoming">Upcoming</option><option value="closed">Closed / Completed</option><option value="unknown">Not Announced</option></select></label>
  <button type="submit" class="btn btn-primary schools-search-btn"><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>search"></use></svg>Search</button>
  <button class="btn btn-outline" type="button" id="schoolsReset">Reset</button>
</form>
<section aria-label="School search results">
  <div class="schools-toolbar"><p id="schoolsCount" role="status" aria-live="polite">Loading schools…</p><div class="schools-switcher" role="group" aria-label="Display schools as"><span>View:</span><button type="button" class="schools-mode is-active" id="schoolsCardsButton" aria-pressed="true"><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>layout-dashboard"></use></svg> Cards</button><button type="button" class="schools-mode" id="schoolsListButton" aria-pressed="false"><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>list"></use></svg> List</button></div></div>
  <div class="schools-results" id="schoolsResults" aria-busy="true"><p class="schools-empty">Loading school directory…</p></div>
  <nav class="schools-pagination" id="schoolsPagination" aria-label="School results pages" hidden><button type="button" class="btn btn-outline" id="schoolsPrev">Previous</button><span id="schoolsPageLabel" aria-live="polite"></span><button type="button" class="btn btn-outline" id="schoolsNext">Next</button></nav>
</section>
<p class="schools-note"><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>info"></use></svg> School type, grade range, admission zone and teaching medium are not currently recorded in the SAMS database. Admission status is calculated from each round's published dates.</p>
