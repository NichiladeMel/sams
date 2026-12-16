      <div class="content">
        <div class="page-head">
          <h1>Register Institution</h1>
          <p>Add a new school to the platform instance.</p>
        </div>

        <div class="panel">
          <div role="status">
            <div id="paOnboardAlert" style="display:none;"></div>
          </div>

          <form id="paOnboardForm" class="onboard-form">

            <div class="form-group">
              <label for="institution_name">Institution Name</label>
              <input
                type="text"
                id="institution_name"
                name="institution_name"
                required
              >
            </div>

            <div class="form-group">
              <label for="admin_name">Institution Admin Name</label>
              <input
                type="text"
                id="admin_name"
                name="admin_name"
                required
              >
            </div>

            <div class="form-group">
              <label for="admin_nic">Institution Admin NIC / Passport No.</label>
              <input
                type="text"
                id="admin_nic"
                name="admin_nic"
                required
              >
            </div>

            <div class="form-group">
              <label for="admin_email">Institution Admin Gmail</label>
              <input
                type="email"
                id="admin_email"
                name="admin_email"
                placeholder="name@gmail.com"
                required
              >
            </div>

            <div class="form-group">
              <label>Temporary Password</label>
              <div class="auto-generated-note">
                Generated automatically when you submit this form — you don't need to type one in.
              </div>
            </div>

            <button type="submit" class="btn-primary">Onboard</button>
          </form>
        </div>

        <dialog id="paOnboardConfirm" class="pa-confirm-dialog"
                aria-labelledby="paOnboardConfirmTitle" aria-describedby="paOnboardConfirmDetails">
          <h2 id="paOnboardConfirmTitle">Confirm onboarding</h2>
          <p id="paOnboardConfirmDetails">
            Create <strong id="paOnboardConfirmName"></strong> and its administrator account?
          </p>
          <form method="dialog" class="pa-confirm-actions">
            <button type="submit" class="settings-btn-secondary" value="cancel" autofocus>Cancel</button>
            <button type="submit" class="settings-btn-primary" value="create">Create institution</button>
          </form>
        </dialog>
      </div>
