<header class="ap09-heading"><h1>Account Settings</h1><p>Manage your Applicant password and review session limitations.</p></header>
<section class="ap09-box" aria-labelledby="ap09PasswordTitle"><h2 id="ap09PasswordTitle">Change password</h2>
<p class="ap09-warning">After a successful password change, this browser signs out. Existing sessions on other devices may stay authenticated until their tokens expire. Contact the team administrator if all-session revocation is required.</p>
<div id="ap09PasswordError" class="ap09-error" role="alert" hidden></div>
<form id="ap09PasswordForm" class="ap09-form" autocomplete="off">
  <label>Current password <input id="ap09Current" name="current_password" type="password" required autocomplete="current-password"></label>
  <label>New password <input id="ap09Next" name="new_password" type="password" required minlength="8" maxlength="72" autocomplete="new-password"></label>
  <label>Confirm new password <input id="ap09Confirm" name="confirm_password" type="password" required minlength="8" maxlength="72" autocomplete="new-password"></label>
  <p class="ap09-info">Use 8–72 bytes, including letters and numbers. Passwords are not stored in the browser.</p>
  <div class="ap09-actions"><a href="/applicant/profile" class="btn btn-outline">Back to profile</a><button type="submit" class="btn btn-primary" id="ap09PasswordSave" disabled>Change password</button></div>
</form><p id="ap09PasswordStatus" class="ap09-status" role="status"></p></section>
