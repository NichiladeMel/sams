<?php
declare(strict_types=1);
if (!defined('SAMS_APPLICANT_VIEW')) { http_response_code(404); exit; }
$isEditing = $pageKind === 'child-edit';
$iconPath = $assetBase . 'img/icons.svg#';
?>
<nav class="children-breadcrumb" aria-label="Breadcrumb"><a href="<?= sams_url_html('page.applicant.dashboard') ?>">Dashboard</a><span aria-hidden="true">›</span><a href="/frontend-new/applicant/children.php">My Children</a><span aria-hidden="true">›</span><span aria-current="page"><?= $isEditing ? 'Edit Child' : 'Add Child' ?></span></nav>
<div class="children-heading compact"><div><h1><?= $isEditing ? 'Edit Child' : 'Add Child' ?></h1><p><?= $isEditing ? 'Update your child’s registered details.' : 'Register a child profile to begin the admission process.' ?></p></div></div>
<section class="children-form-banner">
  <div><h2><?= $isEditing ? 'Update Child Profile' : 'Add a Child Profile' ?></h2><p>Personal information and relationship details stored in SAMS.</p></div>
  <svg class="icon" aria-hidden="true"><use href="<?= $iconPath ?>users"></use></svg>
</section>
<div class="children-form-grid">
  <section class="children-form-card" aria-labelledby="childFormTitle">
    <h2 id="childFormTitle">Child Information</h2>
    <p class="form-description">Enter the information exactly as shown on the birth certificate.</p>
    <div id="childFormAlert" class="children-alert" role="alert" hidden><p id="childFormAlertText"></p></div>
    <form id="childForm" class="child-form" autocomplete="on">
      <fieldset>
        <legend>Personal Details</legend>
        <div class="child-field-grid">
          <label class="child-field">First name <span aria-hidden="true">*</span><input name="first_name" id="childFirstName" maxlength="25" required autocomplete="given-name" placeholder="First name"></label>
          <label class="child-field">Last name <span aria-hidden="true">*</span><input name="last_name" maxlength="30" required autocomplete="family-name" placeholder="Last name"></label>
          <label class="child-field">Date of birth <span aria-hidden="true">*</span><input name="dob" type="date" required id="childDob"></label>
          <label class="child-field">Gender <span aria-hidden="true">*</span><select name="gender" required><option value="">Select gender</option><option value="M">Male</option><option value="F">Female</option></select></label>
          <label class="child-field">Birth certificate number <span aria-hidden="true">*</span><input name="birth_certificate_no" maxlength="6" required placeholder="Maximum 6 characters" autocapitalize="characters"><small>Current database accepts up to 6 characters. The mockup’s longer format is not yet supported.</small></label>
          <label class="child-field">Religion <span aria-hidden="true">*</span><select name="religion" required><option value="">Select religion</option><option value="B">Buddhist</option><option value="C">Christian</option><option value="M">Muslim</option><option value="H">Hindu</option><option value="O">Other</option></select></label>
        </div>
      </fieldset>
      <fieldset>
        <legend>Relationship to Applicant</legend>
        <div class="child-field-grid">
          <label class="child-field">Applicant is the child’s <span aria-hidden="true">*</span><select name="relationship" required><option value="">Select relationship</option><option value="M">Mother</option><option value="F">Father</option><option value="G">Guardian</option></select></label>
          <label class="child-checkbox"><input type="checkbox" name="is_primary_guardian" value="1"><span>I am the primary guardian for this child</span></label>
        </div>
      </fieldset>
      <div class="form-footer">
        <a class="btn btn-outline" id="cancelChildForm" href="/frontend-new/applicant/children.php">Cancel</a>
        <button type="reset" class="btn btn-outline" id="resetChildForm"><?= $isEditing ? 'Reset Changes' : 'Clear Form' ?></button>
        <button type="submit" class="btn btn-primary" id="saveChildButton"><svg class="icon"><use href="<?= $iconPath ?>check-circle"></use></svg><span id="saveChildLabel"><?= $isEditing ? 'Save Changes' : 'Save Child' ?></span></button>
      </div>
    </form>
  </section>
  <aside class="children-info-column" aria-label="Registration guidance">
    <div class="children-side-card"><h2><svg class="icon"><use href="<?= $iconPath ?>info"></use></svg> Before You Begin</h2>
      <p>Check the child's name, date of birth and birth certificate number carefully before saving.</p>
      <p>These details are associated with the logged-in applicant and may be used in admission applications.</p>
    </div>
    <div class="children-side-card"><h2>Supported Fields</h2>
      <p>The current SAMS child database stores personal details and applicant relationship only. Address, district, residency and child documents require a separate database/API enhancement.</p>
      <p class="side-help">No documents are uploaded from this form.</p>
    </div>
  </aside>
</div>
