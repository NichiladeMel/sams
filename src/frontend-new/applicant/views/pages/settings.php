<?php
/**
 * Settings & Security — approved Applicant Portal design system.
 * !! Actual account data comes from /api/applicant/profile, never hardcoded.
 * !! No login-session table exists; do not display invented device activity.
 */
declare(strict_types=1);
if (!defined('SAMS_APPLICANT_VIEW')) { http_response_code(404); exit; }
$settingsIcons = $assetBase . 'img/icons.svg#';
?>
<nav class="settings-breadcrumb" aria-label="Breadcrumb">
  <a href="<?= sams_url_html('page.applicant.dashboard') ?>">Dashboard</a>
  <span aria-hidden="true">›</span>
  <span aria-current="page">Settings &amp; Security</span>
</nav>
<header class="settings-heading">
  <h1>Settings &amp; Security</h1>
  <p>Manage your applicant account and protect your sign-in information.</p>
</header>

<div id="settingsLoading" class="settings-notice" role="status">Loading your account settings…</div>
<div id="settingsLoadError" class="settings-notice settings-notice-error" role="alert" hidden>
  <span id="settingsLoadErrorText">Unable to load account settings.</span>
  <button type="button" class="settings-btn settings-btn-outline" id="settingsRetry">Retry</button>
</div>

<div id="settingsContent" hidden>
  <div class="settings-tabs" role="tablist" aria-label="Settings sections">
    <button id="settingsAccountTab" class="settings-tab is-active" type="button" role="tab" aria-selected="true" aria-controls="settingsAccountPanel" tabindex="0">
      <svg class="icon" aria-hidden="true"><use href="<?= $settingsIcons ?>settings"></use></svg>
      Account Settings
    </button>
    <button id="settingsSecurityTab" class="settings-tab" type="button" role="tab" aria-selected="false" aria-controls="settingsSecurityPanel" tabindex="-1">
      <svg class="icon" aria-hidden="true"><use href="<?= $settingsIcons ?>check-circle"></use></svg>
      Security
    </button>
  </div>

  <section id="settingsAccountPanel" role="tabpanel" aria-labelledby="settingsAccountTab" tabindex="0">
    <div class="settings-grid">
      <div class="settings-stack">
        <section class="settings-card" aria-labelledby="settingsAccountInfoHeading">
          <div class="settings-card-header">
            <svg class="icon" aria-hidden="true"><use href="<?= $settingsIcons ?>user-round"></use></svg>
            <div><h2 id="settingsAccountInfoHeading">Account Information</h2><p>Update your basic account and contact details.</p></div>
          </div>
          <form id="settingsAccountForm" novalidate>
            <div class="settings-fields">
              <label class="settings-field"><span>Full Name <em>*</em></span><input id="settingsFullName" name="full_name" type="text" autocomplete="name" maxlength="150" required></label>
              <label class="settings-field"><span>NIC Number (read-only)</span><input id="settingsNic" type="text" disabled aria-describedby="settingsNicHelp"><small id="settingsNicHelp">NIC changes require administrator assistance.</small></label>
              <label class="settings-field"><span>Email Address <em>*</em></span><input id="settingsEmail" name="email" type="email" autocomplete="email" maxlength="150" required></label>
              <label class="settings-field"><span>Mobile Number <em>*</em></span><input id="settingsPhone" name="phone" type="tel" autocomplete="tel-national" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" required placeholder="0771234567"><small>10 digits, e.g. 0771234567.</small></label>
              <label class="settings-field settings-field-full"><span>Postal Address <em>*</em></span><textarea id="settingsAddress" name="address" autocomplete="street-address" rows="3" maxlength="255" required></textarea></label>
            </div>
            <p class="settings-message" id="settingsAccountMessage" aria-live="polite" role="status" hidden></p>
            <div class="settings-actions">
              <button type="button" id="settingsResetAccount" class="settings-btn settings-btn-outline">Cancel</button>
              <button type="submit" id="settingsSaveAccount" class="settings-btn settings-btn-primary">Save Changes</button>
            </div>
          </form>
        </section>
        <section class="settings-card settings-security-callout" aria-labelledby="settingsSecurityShortcutHeading">
          <div class="settings-card-header">
            <svg class="icon" aria-hidden="true"><use href="<?= $settingsIcons ?>check-circle"></use></svg>
            <div><h2 id="settingsSecurityShortcutHeading">Account Security</h2><p>Review verification and change your password.</p></div>
          </div>
          <p>This page does not save passwords in localStorage or sessionStorage. Use the Security section to update your password.</p>
          <button type="button" id="settingsOpenSecurity" class="settings-btn settings-btn-outline">Open Security Settings <span aria-hidden="true">→</span></button>
        </section>
      </div>
      <div class="settings-stack">
        <section class="settings-card" aria-labelledby="settingsAccountStatusHeading">
          <div class="settings-card-header">
            <svg class="icon" aria-hidden="true"><use href="<?= $settingsIcons ?>check-circle"></use></svg>
            <div><h2 id="settingsAccountStatusHeading">Account Status</h2><p>Status reported by your SAMS account.</p></div>
          </div>
          <div class="settings-status" id="settingsAccountStatusBox" role="status">
            <strong id="settingsAccountStatus">Checking account status…</strong>
            <span id="settingsAccountStatusDetail">Awaiting server response.</span>
          </div>
          <dl class="settings-facts">
            <div><dt>Applicant verification</dt><dd id="settingsVerifiedStatus">—</dd></div>
            <div><dt>Email verification</dt><dd id="settingsEmailVerified">—</dd></div>
            <div><dt>Phone verification</dt><dd id="settingsPhoneVerified">—</dd></div>
          </dl>
        </section>
        <section class="settings-card" aria-labelledby="settingsAccountOverviewHeading">
          <div class="settings-card-header">
            <svg class="icon" aria-hidden="true"><use href="<?= $settingsIcons ?>info"></use></svg>
            <div><h2 id="settingsAccountOverviewHeading">Account Overview</h2><p>Registration and update information.</p></div>
          </div>
          <dl class="settings-facts">
            <div><dt>Registered on</dt><dd id="settingsRegistered">—</dd></div>
            <div><dt>Last profile update</dt><dd id="settingsUpdated">—</dd></div>
          </dl>
          <a class="settings-text-link" href="/frontend-new/applicant/profile.php">View My Profile <span aria-hidden="true">→</span></a>
        </section>
      </div>
    </div>
  </section>

  <section id="settingsSecurityPanel" role="tabpanel" aria-labelledby="settingsSecurityTab" tabindex="0" hidden>
    <div class="settings-grid">
      <div class="settings-stack">
        <section class="settings-card" aria-labelledby="settingsPasswordHeading">
          <div class="settings-card-header">
            <svg class="icon" aria-hidden="true"><use href="<?= $settingsIcons ?>settings"></use></svg>
            <div><h2 id="settingsPasswordHeading">Change Password</h2><p>Update your account's login password.</p></div>
          </div>
          <form id="settingsPasswordForm" novalidate autocomplete="on">
            <div class="settings-password-fields">
              <label class="settings-field"><span>Current Password <em>*</em></span><input id="settingsCurrentPassword" name="current_password" type="password" autocomplete="current-password" required></label>
              <label class="settings-field"><span>New Password <em>*</em></span><input id="settingsNewPassword" name="new_password" type="password" autocomplete="new-password" minlength="8" required></label>
              <label class="settings-field"><span>Confirm New Password <em>*</em></span><input id="settingsConfirmPassword" name="confirm_password" type="password" autocomplete="new-password" minlength="8" required></label>
            </div>
            <div class="settings-password-guidance"><strong>Password guidance</strong><p>The current server rule is at least 8 characters. For a stronger password, choose a long, unique passphrase with a mix of characters.</p></div>
            <p id="settingsPasswordMessage" class="settings-message" aria-live="polite" role="status" hidden></p>
            <div class="settings-actions"><button type="submit" id="settingsUpdatePassword" class="settings-btn settings-btn-primary">Update Password</button></div>
          </form>
        </section>
        <section class="settings-card" aria-labelledby="settingsSafetyHeading">
          <div class="settings-card-header">
            <svg class="icon" aria-hidden="true"><use href="<?= $settingsIcons ?>info"></use></svg>
            <div><h2 id="settingsSafetyHeading">Security Recommendations</h2><p>Practical steps to protect your applicant account.</p></div>
          </div>
          <ul class="settings-tips">
            <li>Use a unique password that you do not reuse elsewhere.</li>
            <li>Never share passwords, verification codes, or application documents with strangers.</li>
            <li>Sign out when you finish on a shared computer.</li>
          </ul>
        </section>
      </div>
      <div class="settings-stack">
        <section class="settings-card" aria-labelledby="settingsVerificationHeading">
          <div class="settings-card-header">
            <svg class="icon" aria-hidden="true"><use href="<?= $settingsIcons ?>check-circle"></use></svg>
            <div><h2 id="settingsVerificationHeading">Verification &amp; Access</h2><p>Live account state from the Profile API.</p></div>
          </div>
          <div class="settings-status" id="settingsSecurityStatusBox">
            <strong id="settingsSecurityStatus">Checking…</strong>
            <span id="settingsSecurityStatusDetail">Awaiting server response.</span>
          </div>
          <dl class="settings-facts">
            <div><dt>Email verification</dt><dd id="settingsSecurityEmailVerified">—</dd></div>
            <div><dt>Phone verification</dt><dd id="settingsSecurityPhoneVerified">—</dd></div>
          </dl>
        </section>
        <section class="settings-card" aria-labelledby="settingsSessionsHeading">
          <div class="settings-card-header">
            <svg class="icon" aria-hidden="true"><use href="<?= $settingsIcons ?>log-out"></use></svg>
            <div><h2 id="settingsSessionsHeading">Login Sessions</h2><p>Manage access to this browser session.</p></div>
          </div>
          <div class="settings-session-message">
            <strong>Current browser</strong>
            <p>You can sign out of the current session. A list of other devices and remote session revocation are not supported by the current SAMS backend.</p>
          </div>
          <button id="settingsSignOut" type="button" class="settings-btn settings-btn-outline settings-sign-out">Sign Out of This Browser</button>
        </section>
      </div>
    </div>
  </section>
</div>
