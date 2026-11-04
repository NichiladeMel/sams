<?php
/**
 * SAMS Applicant Portal — My Profile.
 * !! Never interpolate API values into server-rendered HTML: JS uses textContent.
 * !! Current schema stores a single address field, not structured address parts.
 */
declare(strict_types=1);
if (!defined('SAMS_APPLICANT_VIEW')) { http_response_code(404); exit; }
$icons = $assetBase . 'img/icons.svg#';
?>
<nav class="profile-breadcrumb" aria-label="Breadcrumb">
  <a href="<?= sams_url_html('page.applicant.dashboard') ?>">Dashboard</a>
  <span aria-hidden="true">›</span>
  <span aria-current="page">My Profile</span>
</nav>
<header class="profile-page-heading">
  <h1>My Profile</h1>
  <p>View and manage your applicant account information.</p>
</header>

<div id="profileLoading" class="profile-notice" role="status">Loading your account information…</div>
<div id="profileLoadError" class="profile-notice profile-notice-error" role="alert" hidden>
  <span id="profileLoadErrorText">Unable to load account information.</span>
  <button type="button" id="profileRetry" class="btn btn-outline">Retry</button>
</div>

<div id="profileContent" hidden>
  <section class="profile-hero" aria-label="Account overview">
    <div class="profile-identity">
      <span class="profile-avatar" id="profileAvatar" aria-hidden="true">PG</span>
      <div class="profile-hero-text">
        <h2 id="profileDisplayName">—</h2>
        <div class="profile-hero-meta">
          <span>Applicant (Parent / Guardian)</span>
          <span class="profile-status" id="profileStatus">Checking account status…</span>
        </div>
      </div>
    </div>
    <button type="button" class="btn btn-outline profile-edit-trigger" id="profileEditToggle">
      <svg class="icon" aria-hidden="true"><use href="<?= $icons ?>user-round"></use></svg>
      Edit Profile
    </button>
  </section>

  <section id="profileEditPanel" class="profile-panel profile-edit-panel" aria-labelledby="profileEditTitle" hidden>
    <div class="profile-section-heading">
      <div><h2 id="profileEditTitle">Edit Profile</h2><p>Update your contact details. Your NIC is not editable here.</p></div>
    </div>
    <form id="profileEditForm" novalidate>
      <div class="profile-form-grid">
        <label class="profile-field"><span>Full Name <span class="profile-required">*</span></span><input id="profileEditName" name="full_name" type="text" maxlength="150" required autocomplete="name"></label>
        <label class="profile-field"><span>NIC (read-only)</span><input id="profileEditNic" type="text" disabled aria-describedby="profileNicNote"><small id="profileNicNote">Contact an administrator if your NIC is incorrect.</small></label>
        <label class="profile-field"><span>Email Address <span class="profile-required">*</span></span><input id="profileEditEmail" name="email" type="email" maxlength="150" required autocomplete="email"></label>
        <label class="profile-field"><span>Mobile Number <span class="profile-required">*</span></span><input id="profileEditPhone" name="phone" type="tel" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" required autocomplete="tel-national" placeholder="0771234567"><small>Use 10 digits, e.g. 0771234567.</small></label>
        <label class="profile-field profile-field-wide"><span>Postal Address <span class="profile-required">*</span></span><textarea id="profileEditAddress" name="address" rows="3" maxlength="255" required autocomplete="street-address"></textarea></label>
      </div>
      <p id="profileEditMessage" class="profile-form-message" role="status" aria-live="polite" hidden></p>
      <div class="profile-form-actions"><button type="button" class="btn btn-outline" id="profileEditCancel">Cancel</button><button type="submit" class="btn btn-primary" id="profileSaveButton">Save Changes</button></div>
    </form>
  </section>

  <div class="profile-grid">
    <div class="profile-main-column">
      <section class="profile-panel" aria-labelledby="profilePersonalTitle">
        <div class="profile-section-heading"><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>user-round"></use></svg><h2 id="profilePersonalTitle">Personal Information</h2></div>
        <dl class="profile-details">
          <div><dt>Full Name</dt><dd id="profileFullName">—</dd></div>
          <div><dt>NIC Number</dt><dd id="profileNic">—</dd></div>
          <div><dt>Mobile Number</dt><dd id="profilePhone">—</dd></div>
          <div><dt>Email Address</dt><dd id="profileEmail">—</dd></div>
        </dl>
      </section>
      <section class="profile-panel" aria-labelledby="profileAddressTitle">
        <div class="profile-section-heading"><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>school"></use></svg><h2 id="profileAddressTitle">Address Information</h2></div>
        <dl class="profile-details"><div><dt>Postal Address</dt><dd id="profileAddress">—</dd></div></dl>
        <p class="profile-footnote">Your full address is stored as one field in SAMS.</p>
      </section>
      <section class="profile-panel" aria-labelledby="profileSecurityTitle" id="profileSecurity">
        <div class="profile-section-heading"><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>settings"></use></svg><div><h2 id="profileSecurityTitle">Change Password</h2><p>Protect your Applicant Portal account.</p></div></div>
        <form id="profilePasswordForm" novalidate autocomplete="on">
          <div class="profile-password-grid">
            <label class="profile-field"><span>Current Password <span class="profile-required">*</span></span><input type="password" id="profileCurrentPassword" name="current_password" required autocomplete="current-password"></label>
            <label class="profile-field"><span>New Password <span class="profile-required">*</span></span><input type="password" id="profileNewPassword" name="new_password" minlength="8" required autocomplete="new-password"></label>
            <label class="profile-field"><span>Confirm New Password <span class="profile-required">*</span></span><input type="password" id="profileConfirmPassword" name="confirm_password" minlength="8" required autocomplete="new-password"></label>
          </div>
          <p class="profile-footnote">The server requires at least 8 characters. Use a unique, hard-to-guess password.</p>
          <p id="profilePasswordMessage" class="profile-form-message" role="status" aria-live="polite" hidden></p>
          <div class="profile-form-actions"><button type="submit" class="btn btn-primary" id="profilePasswordButton">Update Password</button></div>
        </form>
      </section>
    </div>

    <aside class="profile-side-column" aria-label="Additional account information">
      <section class="profile-panel" aria-labelledby="profileAccountStatusTitle">
        <div class="profile-section-heading"><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>check-circle"></use></svg><h2 id="profileAccountStatusTitle">Account Status</h2></div>
        <div class="profile-account-state" id="profileStatusBox"><strong id="profileStatusHeadline">—</strong><span id="profileStatusDescription">Checking…</span></div>
        <dl class="profile-details profile-compact"><div><dt>Email verification</dt><dd id="profileEmailVerification">—</dd></div><div><dt>Phone verification</dt><dd id="profilePhoneVerification">—</dd></div></dl>
      </section>
      <section class="profile-panel" aria-labelledby="profileLinkedTitle">
        <div class="profile-section-heading"><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>users"></use></svg><h2 id="profileLinkedTitle">Linked Children</h2></div>
        <p class="profile-footnote" id="profileChildrenCount">Loading children…</p>
        <div id="profileChildrenList" class="profile-children-list" aria-live="polite"></div>
        <a href="/frontend-new/applicant/children.php" class="profile-inline-link">Manage My Children <span aria-hidden="true">→</span></a>
      </section>
      <section class="profile-panel" aria-labelledby="profileAccountInfoTitle">
        <div class="profile-section-heading"><svg class="icon" aria-hidden="true"><use href="<?= $icons ?>file-text"></use></svg><h2 id="profileAccountInfoTitle">Account Information</h2></div>
        <dl class="profile-details profile-compact"><div><dt>Registered On</dt><dd id="profileRegistered">—</dd></div><div><dt>Last Profile Update</dt><dd id="profileUpdated">—</dd></div></dl>
      </section>
    </aside>
  </div>
</div>
