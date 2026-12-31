<header class="ap09-heading"><div><h1>My Profile</h1><p>Review and update your applicant account details.</p></div></header>
<div id="ap09ProfileError" role="alert" class="ap09-error" hidden></div><p id="ap09ProfileLoading" role="status">Loading account information…</p>
<section id="ap09ProfileContent" class="ap09-profile-grid" hidden>
  <article class="ap09-box"><h2>Applicant information</h2><dl id="ap09ProfileFields" class="ap09-profile-details"></dl><button class="btn btn-outline" type="button" id="ap09EditToggle">Edit profile</button></article>
  <article class="ap09-box"><h2>Verification status</h2><p class="ap09-info">Verification values shown here are recorded in SAMS, not calculated by this page.</p><dl id="ap09VerificationFields" class="ap09-profile-details"></dl><a href="/applicant/settings" class="btn btn-outline">Account settings</a></article>
  <section class="ap09-box ap09-profile-edit" id="ap09EditPanel" hidden><h2>Edit contact details</h2><p>NIC and verification flags cannot be changed here.</p><form id="ap09EditForm" class="ap09-form">
    <label>Full name <input id="ap09Name" name="full_name" maxlength="150" required autocomplete="name"></label>
    <label>Mobile number <input id="ap09Phone" name="phone" type="tel" pattern="07[0-9]{8}" maxlength="10" autocomplete="tel"></label>
    <label>Email address <input id="ap09Email" name="email" type="email" maxlength="150" required autocomplete="email"></label>
    <label>Address <textarea id="ap09Address" name="address" maxlength="255" rows="3" required autocomplete="street-address"></textarea></label>
    <p class="ap09-info">Email is required. Changing it sends a confirmation code to the new address; your account keeps the old, verified email until you confirm.</p>
    <div class="ap09-actions"><button type="button" id="ap09EditCancel" class="btn btn-outline">Cancel</button><button id="ap09Save" type="submit" class="btn btn-primary">Save changes</button></div>
  </form><p id="ap09EditStatus" role="status"></p></section>
  <section class="ap09-box ap09-profile-edit" id="ap09EmailConfirmPanel" hidden>
    <h2>Confirm your new email</h2>
    <p id="ap09EmailConfirmInfo"></p>
    <form id="ap09EmailConfirmForm" class="ap09-form">
      <label>Confirmation code <input id="ap09EmailConfirmCode" name="code" maxlength="6" inputmode="numeric" autocomplete="one-time-code" required></label>
      <div class="ap09-actions">
        <button type="button" id="ap09EmailConfirmResend" class="btn btn-outline">Resend code</button>
        <button type="submit" class="btn btn-primary">Confirm email</button>
      </div>
    </form>
    <p id="ap09EmailConfirmStatus" role="status"></p>
  </section>
</section>
