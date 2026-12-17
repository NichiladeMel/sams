      <div class="content">
        <div class="page-head">
          <h1>Manage Institutions</h1>
          <p>Search and modify existing institution records and admin assignments.</p>
        </div>

        <div class="panel">
          <div role="status">
            <div id="paManageAlert" style="display:none;"></div>
          </div>

          <div id="paManageSearchView">
            <form id="paManageSearchForm" class="onboard-form">
              <div class="form-group">
                <label for="search_inst_name">Institution Name</label>
                <input
                  type="text"
                  id="search_inst_name"
                  name="search_inst_name"
                  placeholder="Enter Institution Name"
                  required
                >
              </div>

              <div class="form-group">
                <label for="search_admin_nic">Institution Admin NIC / Passport No.</label>
                <input
                  type="text"
                  id="search_admin_nic"
                  name="search_admin_nic"
                  placeholder="Enter NIC or passport number"
                  required
                >
              </div>

              <button type="submit" class="btn-primary">Search</button>
            </form>
          </div>

          <div id="paManageEditView" hidden>
            <form id="paManageEditForm" class="onboard-form">
              <input type="hidden" name="inst_id">
              <input type="hidden" name="admin_id">

              <div class="form-group">
                <label for="paInstName">Institution Name</label>
                <input type="text" id="paInstName" name="inst_name" maxlength="150" required>
              </div>

              <div class="form-group">
                <label for="paAdminNameEdit">Institution Admin Name</label>
                <input type="text" id="paAdminNameEdit" name="admin_name" maxlength="100" required>
              </div>

              <div class="form-group">
                <label for="paAdminNicEdit">Institution Admin NIC / Passport No.</label>
                <input type="text" id="paAdminNicEdit" name="admin_nic" maxlength="15" required>
              </div>

              <div class="form-group">
                <label for="paAdminEmailEdit">Institution Admin Email</label>
                <input type="email" id="paAdminEmailEdit" name="admin_email" maxlength="150" required>
              </div>

              <hr class="pa-form-divider">

              <div class="form-group">
                <label for="paManageAddress">Institution Address</label>
                <input type="text" id="paManageAddress" disabled>
                <div class="readonly-note">Only the institution admin can change this from their dashboard.</div>
              </div>

              <div class="form-group">
                <label for="paManagePhone">Institution Phone</label>
                <input type="text" id="paManagePhone" disabled>
              </div>

              <div class="form-group">
                <label for="paManageSeats">Total Seats Available</label>
                <input type="text" id="paManageSeats" disabled>
              </div>

              <div class="action-buttons">
                <button type="submit" value="update" class="btn-primary">Save Changes</button>
                <button type="submit" value="delete" class="btn-danger" formnovalidate>Delete Institution</button>
                <button type="button" id="paManageBack" class="btn-reset pa-manage-back">Cancel / Back</button>
              </div>
            </form>
          </div>
        </div>

        <dialog id="paManageConfirm" class="pa-confirm-dialog"
                aria-labelledby="paManageConfirmTitle" aria-describedby="paManageConfirmDetails">
          <h2 id="paManageConfirmTitle"></h2>
          <p id="paManageConfirmDetails"></p>
          <form method="dialog" class="pa-confirm-actions">
            <button type="submit" class="settings-btn-secondary" value="cancel" autofocus>Cancel</button>
            <button type="submit" id="paManageConfirmButton" class="settings-btn-primary" value="confirm"></button>
          </form>
        </dialog>
      </div>
