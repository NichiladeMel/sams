<script id="session-board-data" type="application/json"><?= json_encode(['board' => $board, 'session' => $sessionName, 'sessionId' => $sessionId], JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) ?></script>
<main class="board-page-content review-workspace">
  <div class="review-heading">
    <h1 id="review-session-name"></h1>
    <input id="review-search" type="search" aria-label="Search by applicant name" placeholder="Search by applicant name">
  </div>
  <p id="review-results" class="visually-hidden" role="status"></p>
  <div class="review-kanban" role="region" aria-label="Applications by review status" tabindex="0">
    <section class="review-lane" aria-labelledby="review-not-reviewed">
      <header><h2 id="review-not-reviewed">Not reviewed <span></span></h2></header>
      <ul></ul>
    </section>
    <section class="review-lane" aria-labelledby="review-pending">
      <header><h2 id="review-pending">Pending Signoff <span></span></h2></header>
      <ul></ul>
    </section>
    <section class="review-lane" aria-labelledby="review-verified">
      <header><h2 id="review-verified">Verified <span></span></h2></header>
      <ul></ul>
    </section>
    <section class="review-lane" aria-labelledby="review-rejected">
      <header><h2 id="review-rejected">Rejected <span></span></h2></header>
      <ul></ul>
    </section>
  </div>
</main>
<main class="reviewer" hidden>
  <header class="reviewer-header">
    <span class="reviewer-title">Application Reviewer</span>
    <div><a id="review-leave">Leave session</a> <button id="review-end" type="button">End session</button></div>
  </header>
  <div class="reviewer-layout">
    <aside id="reviewer-queue" aria-label="Application queue">
      <div id="reviewer-queue-list"></div>
    </aside>
    <div class="reviewer-content">
      <article class="reviewer-form" aria-labelledby="reviewer-applicant"></article>
      <aside class="reviewer-remarks" aria-labelledby="reviewer-remarks-heading">
        <h2 id="reviewer-remarks-heading">Review remarks</h2>
        <section id="reviewer-flag-reasons" aria-labelledby="reviewer-flag-reasons-heading" hidden>
          <h3 id="reviewer-flag-reasons-heading">Reasons for flagged values</h3>
          <div id="reviewer-flag-reason-fields"></div>
        </section>
        <label for="reviewer-remarks">Additional remarks</label>
        <textarea id="reviewer-remarks" rows="5" placeholder="Add any notes about this application"></textarea>
        <div class="reviewer-remarks-actions">
          <button class="board-secondary-button" type="button" data-review-action="Review complete">Review complete</button>
          <button class="board-primary-button" type="button" data-review-action="Signoff">Signoff</button>
        </div>
        <p class="reviewer-action-status" role="status"></p>
      </aside>
    </div>
  </div>
</main>
