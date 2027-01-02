<div class="settings-overlay" id="settingsOverlay">
  <div class="settings-modal" role="dialog" aria-modal="true" aria-labelledby="settingsModalTitle">
    <div class="settings-modal-head">
      <h2 id="settingsModalTitle">Settings</h2>
      <button class="settings-modal-close" id="settingsModalClose" type="button" aria-label="Close settings">&times;</button>
    </div>
    <div class="settings-tabs" role="tablist" aria-label="Settings sections">
      <button class="settings-tab-btn active" type="button" data-settings-tab="profile">Profile</button>
      <button class="settings-tab-btn" type="button" data-settings-tab="security">Security</button>
    </div>
    <div class="settings-modal-body">
      <section class="settings-tab-panel active" data-settings-panel="profile">
        <div class="settings-section">
          <div class="settings-section-head">
            <h3>Personal information</h3>
            <button class="settings-edit-btn" id="settingsEditProfile" type="button" aria-label="Edit profile">Edit</button>
          </div>
          <div id="settingsProfileView">
            <div class="settings-field"><span class="settings-field-label">Role</span><span class="settings-field-value" id="settingsRoleValue">—</span></div>
            <div class="settings-field"><span class="settings-field-label">Name</span><span class="settings-field-value" id="settingsNameValue">—</span></div>
            <div class="settings-field"><span class="settings-field-label">Email</span><span class="settings-field-value" id="settingsEmailValue">—</span></div>
            <div class="settings-field"><span class="settings-field-label">Phone</span><span class="settings-field-value" id="settingsPhoneValue">—</span></div>
          </div>
          <div id="settingsProfileForm" style="display: none">
            <div class="settings-form-row"><label for="settingsName">Name</label><input id="settingsName" type="text" autocomplete="name"></div>
            <div class="settings-form-row"><label for="settingsEmail">Email</label><input id="settingsEmail" type="email" autocomplete="email"></div>
            <div class="settings-form-row"><label for="settingsPhone">Phone</label><input id="settingsPhone" type="tel" autocomplete="tel"></div>
            <div class="settings-form-actions">
              <button class="settings-btn-primary" id="settingsSaveProfile" type="button">Save changes</button>
              <button class="settings-btn-secondary" id="settingsCancelProfile" type="button">Cancel</button>
            </div>
          </div>
          <p class="settings-form-message" id="settingsProfileMessage" role="status" aria-live="polite"></p>
        </div>
      </section>
      <section class="settings-tab-panel" data-settings-panel="security">
        <div class="settings-section">
          <h3>Change password</h3>
          <div class="settings-form-row"><label for="settingsCurrentPassword">Current password</label><input id="settingsCurrentPassword" type="password" autocomplete="current-password"></div>
          <div class="settings-form-row"><label for="settingsNewPassword">New password</label><input id="settingsNewPassword" type="password" autocomplete="new-password"></div>
          <div class="settings-form-row"><label for="settingsConfirmPassword">Confirm new password</label><input id="settingsConfirmPassword" type="password" autocomplete="new-password"></div>
          <div class="settings-form-actions"><button class="settings-btn-primary" id="settingsChangePassword" type="button">Change password</button></div>
          <p class="settings-form-message" id="settingsPasswordMessage" role="status" aria-live="polite"></p>
        </div>
      </section>
    </div>
    <div class="settings-modal-foot"><button id="settingsModalDone" type="button">Done</button></div>
  </div>
</div>
