<?php
declare(strict_types=1);
if (!defined('SAMS_APPLICANT_VIEW')) { http_response_code(404); exit; }
$iconPath = $assetBase . 'img/icons.svg#';
?>
<div class="children-heading">
  <div><h1>My Children</h1><p>View and manage your children's information.</p></div>
  <a class="btn btn-primary children-new-button" href="/frontend-new/applicant/child-add.php">
    <svg class="icon"><use href="<?= $iconPath ?>plus"></use></svg> Add Child
  </a>
</div>
<div id="childrenAlert" class="children-alert" role="alert" hidden>
  <p id="childrenAlertText"></p>
  <button class="btn btn-outline" type="button" id="retryChildren">Retry</button>
</div>
<section class="children-banner" aria-labelledby="registeredChildrenTitle">
  <span class="children-banner-icon"><svg class="icon"><use href="<?= $iconPath ?>users"></use></svg></span>
  <div class="children-banner-text">
    <h2 id="registeredChildrenTitle">Registered Children: <span id="childrenCount">—</span></h2>
    <p>You can add or update your child's information here.</p>
  </div>
  <img class="children-banner-school" src="<?= $assetBase ?>img/school-illustration.svg" alt="" width="340" height="150" aria-hidden="true">
</section>
<section class="children-list-card" aria-labelledby="childrenListTitle">
  <div class="children-list-heading">
    <div><h2 id="childrenListTitle">Registered Children</h2><p>Only children linked to your applicant account appear here.</p></div>
    <label class="children-search"><svg class="icon" aria-hidden="true"><use href="<?= $iconPath ?>user-round"></use></svg><span class="sr-only">Search children</span><input type="search" id="childSearch" placeholder="Search children by name" autocomplete="off"></label>
  </div>
  <div id="registeredChildrenList" class="registered-children-list" aria-live="polite" aria-busy="true"><div class="children-loading">Loading your children…</div></div>
</section>
<div class="children-important" role="note">
  <svg class="icon" aria-hidden="true"><use href="<?= $iconPath ?>info"></use></svg>
  <p><strong>Important</strong><span>Ensure your children's information matches their official birth certificates before submitting an admission application.</span></p>
</div>
