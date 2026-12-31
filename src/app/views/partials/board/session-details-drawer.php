<script id="session-board-data" type="application/json"><?= json_encode($sessionDrawerBoards, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) ?></script>
<dialog id="session-review-drawer" aria-labelledby="session-review-title">
  <div class="session-drawer-header"><span>Session details</span><button type="button" class="session-filter-button" data-close aria-label="Close session details" autofocus>×</button></div>
  <h2 id="session-review-title"></h2>
  <div data-details></div>
  <div class="session-drawer-actions"></div>
  <div data-form></div>
</dialog>
<dialog id="session-action-dialog" aria-labelledby="session-action-title">
  <h2 id="session-action-title">Session action</h2>
  <p class="session-action-error" role="alert" hidden></p>
  <div data-action-form></div>
</dialog>
