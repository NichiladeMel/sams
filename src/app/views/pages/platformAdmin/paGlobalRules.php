      <div class="content">
        <div class="page-head"><h1>Configure Global Scoring</h1><p>Set baseline circular rules applied to all default pipelines.</p></div>
        <section class="panel pa-admission-panel">
          <div class="panel-header">
            <h2 class="panel-title">Admission Cycle<?= $admission ? ' ' . e($admission['admission_cycle']) : '' ?></h2>
          </div>

          <?php if ($admission === null): ?>
            <p class="form-alert pa-cycle-notice" role="status">The admission cycle is unavailable.</p>
          <?php else: ?>
            <?php if ($admission['can_roll_over']): ?>
              <p class="form-alert pa-cycle-notice">This cycle has ended. Start the next cycle from the dashboard.</p>
            <?php endif; ?>
            <form id="paAdmissionDatesForm" method="post" novalidate>
              <input type="hidden" name="admission_cycle" value="<?= e($admission['admission_cycle']) ?>">
              <div class="pa-admission-dates">
                <?php foreach (PaAdmissionCycle::DATES as $field => $label): ?>
                  <?php $date = $admission[$field]; ?>
                  <label>
                    <?= e($label) ?>
                    <input type="date" name="<?= e($field) ?>" value="<?= e($date ?? '') ?>" required
                      <?= $admission['can_roll_over'] || ($date !== null && $date < $admission['today'])
                        ? 'readonly' : 'min="' . e($admission['today']) . '"' ?>>
                  </label>
                <?php endforeach; ?>
              </div>
              <div id="paAdmissionDatesAlert" class="pa-cycle-alert" role="status"></div>
              <?php if (!$admission['can_roll_over']): ?>
                <button type="submit" class="btn-change">Change dates</button>
              <?php endif; ?>
            </form>
          <?php endif; ?>
        </section>
        <div class="panel">
          <div class="panel-header">
            <h2 class="panel-title">Category Admission Quotas</h2>
          </div>
          <p style="font-size:13px;color:var(--text-secondary);margin:-8px 0 18px;">
            Vacancies in Grade One are allocated among the general applicant categories according to the following percentages.
          </p>

          <?php if ($admission && $admission['quota_locked']): ?>
            <p class="form-alert pa-cycle-notice">Quotas are locked because the eligibility cut-off (<?= e(str_replace('-', '.', $admission['eligibility_cutoff_date'])) ?>) has passed.</p>
          <?php endif; ?>
          <div id="paGlobalRulesAlert" class="pa-cycle-alert" role="status" style="display:none;"></div>

          <form id="paGlobalRulesForm" method="post" data-locked="<?= !$admission || $admission['quota_locked'] ? 'yes' : 'no' ?>">
            <input type="hidden" name="admission_cycle" value="<?= e($admission['admission_cycle'] ?? '') ?>">
            <div class="quota-grid">

              <div class="quota-card">
                <div class="quota-card-label">Residents in close proximity to the school</div>
                <div class="quota-card-input-row">
                  <input type="number" class="quota-input" name="quota_proximity" min="0" max="100" step="1" required disabled>
                  <span class="quota-unit">%</span>
                </div>
              </div>

              <div class="quota-card">
                <div class="quota-card-label">Children of Past Pupils</div>
                <div class="quota-card-input-row">
                  <input type="number" class="quota-input" name="quota_past_pupils" min="0" max="100" step="1" required disabled>
                  <span class="quota-unit">%</span>
                </div>
              </div>

              <div class="quota-card">
                <div class="quota-card-label">Brothers/Sisters of students currently studying in the school</div>
                <div class="quota-card-input-row">
                  <input type="number" class="quota-input" name="quota_siblings" min="0" max="100" step="1" required disabled>
                  <span class="quota-unit">%</span>
                </div>
              </div>

              <div class="quota-card">
                <div class="quota-card-label">Children of staff in institutions directly involved in school education</div>
                <div class="quota-card-input-row">
                  <input type="number" class="quota-input" name="quota_staff" min="0" max="100" step="1" required disabled>
                  <span class="quota-unit">%</span>
                </div>
              </div>

              <div class="quota-card">
                <div class="quota-card-label">Children of transferred officers (Government/Corporations/Statutory Boards/Banks)</div>
                <div class="quota-card-input-row">
                  <input type="number" class="quota-input" name="quota_transferred" min="0" max="100" step="1" required disabled>
                  <span class="quota-unit">%</span>
                </div>
              </div>

              <div class="quota-card">
                <div class="quota-card-label">Children of persons arriving after living abroad with the child</div>
                <div class="quota-card-input-row">
                  <input type="number" class="quota-input" name="quota_abroad_returnee" min="0" max="100" step="1" required disabled>
                  <span class="quota-unit">%</span>
                </div>
              </div>

            </div>

            <div class="quota-total-row">
              <span>Total allocation</span>
              <span class="quota-total-value" id="paQuotaTotal">Loading…</span>
            </div>

            <div style="margin-top:20px;">
              <button type="submit" class="btn-change" id="paQuotaSubmit" disabled>Change</button>
            </div>
          </form>
        </div>

        <dialog class="pa-confirm-dialog" id="paMinistryConfirm" aria-labelledby="paMinistryConfirmTitle">
          <form method="dialog">
            <h2 id="paMinistryConfirmTitle">Confirm change</h2>
            <p class="form-alert pa-cycle-notice">You need approval from the Ministry of Education. Save this change only after you receive approval.</p>
            <label class="pa-ministry-check">
              <input type="checkbox" id="paMinistryApproved" required>
              I have received Ministry of Education approval.
            </label>
            <div class="pa-confirm-actions">
              <button class="settings-btn-secondary" type="submit" value="cancel" formnovalidate autofocus>Cancel</button>
              <button class="settings-btn-primary" type="submit" value="save">Confirm and save</button>
            </div>
          </form>
        </dialog>
      </div>
