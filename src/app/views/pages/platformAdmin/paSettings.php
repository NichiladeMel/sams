<div class="content">
  <div class="page-head">
    <h1>Settings</h1>
    <p>Manage your profile and change your password.</p>
  </div>
  <?php if ($profile === null): ?>
    <div class="panel pa-settings-page">
      <p>Account not found.</p>
    </div>
  <?php else: ?>
    <div class="pa-settings-page" id="paSettings">
      <section class="panel settings-section">
        <div class="settings-section-head">
          <h3>Personal information</h3>
          <button class="settings-edit-btn" id="settingsEditProfile" type="button" aria-label="Edit profile">Edit</button>
        </div>
        <div id="settingsProfileView">
          <div class="settings-field"><span class="settings-field-label">Role</span><span class="settings-field-value">Platform Admin</span></div>
          <div class="settings-field"><span class="settings-field-label">Name</span><span class="settings-field-value" id="settingsNameValue"><?= e($profile['name'] ?: '-') ?></span></div>
          <div class="settings-field"><span class="settings-field-label">Email</span><span class="settings-field-value" id="settingsEmailValue"><?= e($profile['email'] ?: '-') ?></span></div>
          <div class="settings-field"><span class="settings-field-label">Phone</span><span class="settings-field-value" id="settingsPhoneValue"><?= e($profile['phone'] ?: '-') ?></span></div>
        </div>
        <form id="settingsProfileForm" method="post" hidden>
          <div class="settings-form-row"><label for="settingsName">Name</label><input id="settingsName" type="text" autocomplete="name"></div>
          <div class="settings-form-row"><label for="settingsEmail">Email</label><input id="settingsEmail" type="email" autocomplete="email"></div>
          <div class="settings-form-row"><label for="settingsPhone">Phone</label><input id="settingsPhone" type="tel" autocomplete="tel"></div>
          <div class="settings-form-actions">
            <button class="settings-btn-primary" id="settingsSaveProfile" type="submit">Save changes</button>
            <button class="settings-btn-secondary" id="settingsCancelProfile" type="button">Cancel</button>
          </div>
        </form>
        <p class="settings-form-message" id="settingsProfileMessage" role="status" aria-live="polite"></p>
      </section>
      <section class="panel settings-section">
        <h3>Change password</h3>
        <form id="settingsPasswordForm" method="post">
          <div class="settings-form-row"><label for="settingsCurrentPassword">Current password</label><input id="settingsCurrentPassword" type="password" autocomplete="current-password"></div>
          <div class="settings-form-row"><label for="settingsNewPassword">New password</label><input id="settingsNewPassword" type="password" autocomplete="new-password"></div>
          <div class="settings-form-row"><label for="settingsConfirmPassword">Confirm new password</label><input id="settingsConfirmPassword" type="password" autocomplete="new-password"></div>
          <div class="settings-form-actions"><button class="settings-btn-primary" id="settingsChangePassword" type="submit">Change password</button></div>
        </form>
        <p class="settings-form-message" id="settingsPasswordMessage" role="status" aria-live="polite"></p>
      </section>
    </div>
  <?php endif; ?>
</div>
