      <div class="content">
        <div class="page-head">
          <h1>Dashboard Overview</h1>
          <p>System-wide metrics and institutional admissions status.</p>
        </div>

        <div class="metrics-grid">
          <div class="stat-card">
            <div class="stat-card-left">
              <span class="stat-label">Total Applicants</span>
              <span class="stat-number" id="paTotalApplicants">—</span>
              <span class="stat-subtext">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"></polyline></svg>
                Active admissions
              </span>
            </div>
            <div class="stat-icon-wrap blue">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
            </div>
          </div>

          <div class="stat-card">
            <div class="stat-card-left">
              <span class="stat-label">Total Institutions</span>
              <span class="stat-number" id="paTotalInstitutions">—</span>
              <span class="stat-subtext">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"></path><path d="M5 21V7l8-4v18"></path><path d="M19 21V11l-6-3"></path><path d="M9 9h1"></path><path d="M9 13h1"></path><path d="M9 17h1"></path></svg>
              </span>
            </div>
          </div>

          <div class="stat-card">
            <div class="stat-card-left">
              <span class="stat-label">Current Admission Round</span>
              <span class="stat-number"><?= e($admission['admission_year'] ?? 'Unavailable') ?></span>
            </div>
          </div>

          <div class="stat-card">
            <div class="stat-card-left">
              <span class="stat-label">Next Deadline</span>
              <?php if (isset($admission['next_date'])): ?>
                <time class="stat-number" datetime="<?= e($admission['next_date']) ?>">
                  <?= e(str_replace('-', '.', $admission['next_date'])) ?>
                </time>
                <span class="stat-subtext"><?= e($admission['next_label']) ?></span>
              <?php else: ?>
                <span class="stat-number"><?= $admission === null ? 'Unavailable' : 'None scheduled' ?></span>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <?php if ($admission['can_roll_over'] ?? false): ?>
          <section class="form-alert pa-cycle-notice">
            <div class="pa-cycle-notice-row">
              <div>
                <strong>The <?= e($admission['admission_year']) ?> admission round has reached its final deadline.</strong>
                <p>Final list publication was the last deadline on
                  <time datetime="<?= e($admission['final_list_date']) ?>"><?= e(str_replace('-', '.', $admission['final_list_date'])) ?></time>.
                </p>
              </div>
              <form id="paRoundRollover" method="post">
                <input type="hidden" name="admission_round_id" value="<?= e($admission['admission_round_id']) ?>">
                <button type="submit" class="btn-change">End <?= e($admission['admission_year']) ?> and start <?= e((int) $admission['admission_year'] + 1) ?></button>
              </form>
            </div>
            <div id="paRoundRolloverAlert" class="pa-cycle-alert" role="status" style="display:none;"></div>
          </section>
        <?php endif; ?>

        <div class="panel">
          <div class="panel-header">
            <div>
              <h2 class="panel-title" id="paPanelTitle">Institutions</h2>
            </div>

            <form id="paSearchForm" class="search-form" action="/platform/dashboard" method="get" style="display:none;">
              <input type="hidden" name="view" value="all">
              <input
                type="text"
                id="paSearchInput"
                name="q"
                aria-label="Search institutions"
                class="search-input"
                placeholder="Search name, address, phone..."
              >
              <button type="submit" class="btn-search">Search</button>
              <a href="/platform/dashboard?view=all" id="paClearSearchLink" class="btn-reset" style="display:none;">Clear</a>
              <a href="/platform/dashboard" class="btn-reset">Overview</a>
            </form>
          </div>

          <table class="data-table">
            <thead>
              <tr>
                <th>Institution Name</th>
                <th>Location / Address</th>
                <th>Phone</th>
                <th>Total Seats</th>
                <th style="text-align: right;">No. of Applicants</th>
              </tr>
            </thead>
            <tbody id="paInstitutionsBody">
              <tr>
                <td colspan="5" style="text-align:center;color:var(--text-muted);padding:28px;">Loading…</td>
              </tr>
            </tbody>
          </table>

          <div class="panel-footer" id="paPanelFooter"></div>
        </div>
      </div>
