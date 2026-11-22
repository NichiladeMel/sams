<?php
/** Read-only details, resolved by an institution_id from the authenticated API. */
declare(strict_types=1);
$icons = e($iconsHref);
?>
<nav class="schools-crumb" aria-label="Breadcrumb"><a href="/applicant/schools">Schools</a><span aria-hidden="true">›</span><span>School Details</span></nav>
<div class="schools-heading"><h1>School Details</h1><p>Explore verified school information, admission rounds and contact details.</p></div>
<div class="schools-error" id="schoolDetailsError" role="alert" hidden><p id="schoolDetailsErrorText"></p><button type="button" class="btn btn-outline" id="schoolDetailsRetry">Retry loading</button></div>
<div id="schoolDetailsContent" aria-busy="true"><p class="schools-empty">Loading school details…</p></div>
<a class="btn btn-outline schools-back" href="/applicant/schools"><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>arrow-left"></use></svg> Back to Schools</a>
