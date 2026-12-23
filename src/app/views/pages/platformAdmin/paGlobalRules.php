      <div class="content">
        <div class="page-head"><h1>Global Rules</h1><p>Manage the date of birth cutoff, schedule and category quotas for the current admission round.</p></div>
        <section class="panel pa-admission-panel">
          <div class="panel-header">
            <h2 class="panel-title">Admission Round<?= $admission ? ' ' . e($admission['admission_year']) : '' ?></h2>
          </div>

          <?php if ($admission === null): ?>
            <p class="form-alert pa-cycle-notice" role="status">The admission round is unavailable.</p>
          <?php else: ?>
            <?php $locked = $admission['rules_locked']; ?>
            <?php $scheduleReadOnly = !$admission['schedule_ready'] || $admission['can_roll_over']; ?>
            <?php if (!$admission['schedule_ready']): ?>
              <p class="form-alert pa-cycle-notice">The admission round database needs an update. Dates and quotas are read-only.</p>
            <?php elseif ($locked): ?>
              <p class="form-alert pa-cycle-notice">The DOB cutoff, school limit and quotas are locked. The eligibility cutoff was <?= e($admission['eligibility_cutoff_date']) ?>.</p>
            <?php endif; ?>
            <form id="paDobCutoffForm" method="post">
              <input type="hidden" name="admission_round_id" value="<?= e($admission['admission_round_id']) ?>">
              <div class="pa-admission-dates">
                <label>Date of birth (DOB) cutoff
                  <input type="date" name="dob_cutoff" value="<?= e($admission['dob_cutoff'] ?? '') ?>" required <?= $locked ? 'readonly' : '' ?>>
                </label>
                <label>Max school preferences
                  <input type="number" name="max_school_preferences" min="1" max="20" step="1" required
                    value="<?= e($admission['max_school_preferences'] ?? '') ?>" <?= $locked ? 'readonly' : '' ?>>
                </label>
              </div>
              <?php if (!$locked): ?>
                <button class="btn-change" type="submit">Save changes</button>
              <?php endif; ?>
              <div id="paDobCutoffAlert" class="pa-cycle-alert" role="status"></div>
            </form>
            <h3>Admission schedule</h3>
            <?php if ($admission['can_roll_over']): ?>
              <p class="form-alert pa-cycle-notice">The final list date has passed. Start the next round from the dashboard.</p>
            <?php endif; ?>
            <form id="paAdmissionDatesForm" method="post" novalidate>
              <input type="hidden" name="admission_round_id" value="<?= e($admission['admission_round_id']) ?>">
              <div class="pa-admission-dates">
                <?php foreach (PaAdmissionRound::DATES as $field => $label): ?>
                  <?php $date = $admission[$field] ?? null; ?>
                  <label>
                    <?= e($label) ?>
                    <input type="date" name="<?= e($field) ?>" value="<?= e($date ?? '') ?>" required
                      <?= $scheduleReadOnly || ($date !== null && $date < $admission['today'])
                        ? 'readonly' : 'min="' . e($admission['today']) . '"' ?>>
                  </label>
                <?php endforeach; ?>
              </div>
              <div id="paAdmissionDatesAlert" class="pa-cycle-alert" role="status"></div>
              <?php if (!$scheduleReadOnly): ?>
                <button type="submit" class="btn-change">Change dates</button>
              <?php endif; ?>
            </form>
          <?php endif; ?>
        </section>
        <?php if ($admission): ?>
        <section class="panel">
          <div class="panel-header">
            <h2 class="panel-title">Category Admission Quotas</h2>
            <button type="button" id="paAddCategory" form="paGlobalRulesForm" class="settings-btn-secondary" disabled>Add category</button>
          </div>
          <p class="quota-hint">Allocate 100% of seats across these categories.</p>
          <div id="paGlobalRulesAlert" class="pa-cycle-alert" role="status"></div>
          <form id="paGlobalRulesForm" method="post" data-locked="<?= $locked ? 'yes' : 'no' ?>">
            <input type="hidden" name="admission_round_id" value="<?= e($admission['admission_round_id']) ?>">
            <div class="quota-grid" id="paQuotaGrid"></div>
            <template id="paQuotaCard">
              <div class="quota-card">
                <label class="quota-card-label"></label>
                <div class="quota-card-input-row">
                  <input type="number" class="quota-input" min="0" max="100" step="0.01" required>
                  <span class="quota-unit">%</span>
                </div>
              </div>
            </template>
            <template id="paNewCategory">
              <input class="quota-name" name="new_name" maxlength="100" placeholder="Category name" aria-label="Category name" required>
              <button class="settings-btn-secondary" type="button">Cancel new category</button>
            </template>
            <div class="quota-total-row">
              <span>Total allocation</span>
              <span class="quota-total-value" id="paQuotaTotal" aria-live="polite">Loading…</span>
            </div>
            <button type="submit" class="btn-change" id="paQuotaSubmit" disabled>Save quotas</button>
          </form>
        </section>
        <?php endif; ?>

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
