<div class="content pa-activity">
  <div class="page-head">
    <h1>Cross-School Deduplication</h1>
    <p>Keep each applicant’s highest preferred school and pass open seats to the next eligible applicants.</p>
  </div>

  <section class="panel" aria-labelledby="paDedupSummary">
    <div class="panel-header">
      <div>
        <h2 class="panel-title" id="paDedupSummary">Offer summary</h2>
        <p class="pa-activity-meta" id="paDedupStatus" role="status">Loading offers…</p>
      </div>
      <div class="search-form">
        <select class="search-input" id="paDedupRound" aria-label="Admission round" disabled></select>
        <button type="button" class="btn-primary" id="paRunDedup" disabled>Run deduplication</button>
      </div>
    </div>

    <dl class="pa-run-metrics">
      <div><dt>Resolved applicants</dt><dd id="paDedupResolved">—</dd></div>
      <div><dt>Applicants with offers</dt><dd id="paDedupChecked">—</dd></div>
      <div><dt>Multiple offers</dt><dd id="paDedupMultiple">—</dd></div>
      <div><dt>In review</dt><dd id="paDedupReview">—</dd></div>
    </dl>

    <details class="pa-activity-details">
      <summary>How to read these results</summary>
      <p>Each child counts once per round. The totals include offers awaiting confirmation. A resolved applicant has one confirmed offer and no outstanding review.</p>
      <p>Run deduplication to confirm offers, including single offers. The lowest preference number wins. Released seats go to the next eligible applicant in the same school and category.</p>
    </details>
  </section>

  <section class="panel" aria-labelledby="paDedupReviewTitle">
    <div class="panel-header">
      <h2 class="panel-title" id="paDedupReviewTitle">Offers in review</h2>
    </div>
    <div class="pa-table-scroll" role="region" aria-labelledby="paDedupReviewTitle" tabindex="0">
      <table class="data-table pa-dedup-table">
        <thead>
          <tr>
            <th scope="col">Application ID</th>
            <th scope="col">Schools</th>
            <th scope="col">Reason for review</th>
          </tr>
        </thead>
        <tbody id="paDedupReviews"></tbody>
      </table>
    </div>
  </section>
</div>
