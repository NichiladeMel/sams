      <div class="content">
        <div class="page-head"><h1>Configure Global Scoring</h1><p>Set baseline circular rules applied to all default pipelines.</p></div>
        <div class="panel">
          <div class="panel-header">
            <h2 class="panel-title">Category Admission Quotas</h2>
          </div>
          <p style="font-size:13px;color:var(--text-secondary);margin:-8px 0 18px;">
            Vacancies in Grade One are allocated among the general applicant categories according to the following percentages.
          </p>

          <div id="paGlobalRulesAlert" role="status" style="display:none;"></div>

          <form id="paGlobalRulesForm">
            <div class="quota-grid">

              <div class="quota-card">
                <div class="quota-card-label">Residents in close proximity to the school</div>
                <div class="quota-card-input-row">
                  <input type="number" class="quota-input" name="quota_proximity" min="0" max="100" step="1" required>
                  <span class="quota-unit">%</span>
                </div>
              </div>

              <div class="quota-card">
                <div class="quota-card-label">Children of Past Pupils</div>
                <div class="quota-card-input-row">
                  <input type="number" class="quota-input" name="quota_past_pupils" min="0" max="100" step="1" required>
                  <span class="quota-unit">%</span>
                </div>
              </div>

              <div class="quota-card">
                <div class="quota-card-label">Brothers/Sisters of students currently studying in the school</div>
                <div class="quota-card-input-row">
                  <input type="number" class="quota-input" name="quota_siblings" min="0" max="100" step="1" required>
                  <span class="quota-unit">%</span>
                </div>
              </div>

              <div class="quota-card">
                <div class="quota-card-label">Children of staff in institutions directly involved in school education</div>
                <div class="quota-card-input-row">
                  <input type="number" class="quota-input" name="quota_staff" min="0" max="100" step="1" required>
                  <span class="quota-unit">%</span>
                </div>
              </div>

              <div class="quota-card">
                <div class="quota-card-label">Children of transferred officers (Government/Corporations/Statutory Boards/Banks)</div>
                <div class="quota-card-input-row">
                  <input type="number" class="quota-input" name="quota_transferred" min="0" max="100" step="1" required>
                  <span class="quota-unit">%</span>
                </div>
              </div>

              <div class="quota-card">
                <div class="quota-card-label">Children of persons arriving after living abroad with the child</div>
                <div class="quota-card-input-row">
                  <input type="number" class="quota-input" name="quota_abroad_returnee" min="0" max="100" step="1" required>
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
      </div>
