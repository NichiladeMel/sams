      <div class="content">
        <div class="page-head">
          <h1>Register Institution</h1>
          <p>Add a new school to the platform instance.</p>
        </div>

        <div class="panel">
          <div id="paOnboardAlert" style="display:none;"></div>

          <!-- Success view (hidden until the form submits successfully) -->
          <div id="paOnboardSuccess" style="display:none;">
            <div class="form-alert success" id="paSuccessMessage"></div>
            <div class="temp-password-box" id="paGeneratedPasswordBox" style="display:none;">
              Temporary password: <b id="paGeneratedPassword"></b>
              <span class="temp-password-note">Copy this now — it will not be shown again. Share it with the institution admin securely.</span>
            </div>
            <button type="button" id="paRegisterAnotherBtn" class="btn-primary" style="margin-top: 10px;">Register Another Institution</button>
          </div>

          <!-- Form view -->
          <div id="paOnboardFormView">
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
        </div>
      </div>
