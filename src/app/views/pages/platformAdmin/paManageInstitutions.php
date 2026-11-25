      <div class="content">
        <div class="page-head">
          <h1>Manage Institutions</h1>
          <p>Search and modify existing institution records and admin assignments.</p>
        </div>

        <div class="panel">
          <div id="paManageAlert" style="display:none;"></div>

          <!-- SEARCH VIEW -->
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
                <label for="search_admin_name">Institution Admin Name</label>
                <input
                  type="text"
                  id="search_admin_name"
                  name="search_admin_name"
                  placeholder="Enter Institution Admin Name"
                  minlength="3"
                  required
                >
              </div>

              <div class="form-group">
                <label for="search_admin_nic">Institution Admin NIC / Passport No.</label>
                <input
                  type="text"
                  id="search_admin_nic"
                  name="search_admin_nic"
                  placeholder="Enter Institution Admin NIC"
                  required
                >
              </div>

              <button type="submit" class="btn-primary" style="margin-top: 8px;">Search</button>
            </form>
          </div>

          <!-- EDIT / DELETE VIEW (filled in by paScripts.js after a match is found) -->
          <div id="paManageEditView" style="display:none;"></div>
        </div>
      </div>
