<?php
declare(strict_types=1);
?>
<header class="apps-heading">
  <div><h1>New Application</h1><p>Prepare an application for the available Grade 1 admission round.</p></div>
  <a class="btn btn-outline" href="/applicant/applications">My Applications</a>
</header>
<div id="createAlert" class="apps-error" role="alert" hidden><p id="createAlertText"></p><button id="createRetry" type="button" class="btn btn-outline">Try again</button></div>
<section id="createLoading" class="apps-card apps-section" role="status">Loading application form…</section>
<div id="createWizard" class="create-shell" hidden>
  <section class="create-intro" aria-labelledby="createRoundName">
    <div><h2 id="createRoundName">Admission round</h2><p id="createRoundDates">Loading dates…</p></div>
    <span class="create-chip" id="createRoundState">Checking status…</span>
  </section>
  <p class="create-note" id="createWindowNotice" role="status" hidden></p>
  <ol class="create-progress" id="createProgress" aria-label="Application steps"></ol>
  <section class="create-panel" aria-live="polite"><div id="createStep"></div>
    <div class="create-controls">
      <button type="button" id="createBack" class="btn btn-outline">Back</button>
      <button type="button" id="createContinue" class="btn btn-primary">Continue</button>
    </div>
  </section>
</div>
