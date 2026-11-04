<?php
declare(strict_types=1);
if (!defined('SAMS_APPLICANT_VIEW')) { http_response_code(404); exit; }
?>
<nav class="apps-breadcrumb" aria-label="Breadcrumb">
  <a href="/frontend-new/applicant/applications.php">My Applications</a>
  <span aria-hidden="true">›</span>
  <a id="fullEditDetailsLink" href="/frontend-new/applicant/applications.php">Application Details</a>
  <span aria-hidden="true">›</span><span>Edit Application</span>
</nav>
<header class="apps-heading"><div>
  <h1>Edit Application</h1>
  <p>Update your school preferences, categories, answers and supporting documents within the permitted editing window.</p>
</div></header>
<div id="fullEditError" class="apps-error" role="alert" hidden></div>
<section class="apps-card apps-section" aria-labelledby="fullEditTitle">
  <h2 id="fullEditTitle">Loading application…</h2>
  <p id="fullEditStatus" class="apps-muted" role="status">Checking eligibility and loading recorded details.</p>
  <div id="fullEditNotice" class="apps-inline-status" hidden></div>
  <form id="fullEditForm" enctype="multipart/form-data" hidden>
    <section class="full-edit-section">
      <h3>Child and Admission Round</h3>
      <p class="apps-muted">Child profile information is shared between applications and cannot be edited here. Use My Children for child-specific updates where permitted.</p>
      <dl id="fullEditChild" class="apps-data-grid"></dl>
    </section>
    <section class="full-edit-section" aria-labelledby="fullEditSchoolsTitle">
      <h3 id="fullEditSchoolsTitle">School Preferences</h3>
      <p id="fullEditSchoolsHelp" class="apps-muted"></p>
      <input type="search" id="fullEditSchoolSearch" placeholder="Find a participating school" aria-label="Search participating schools" class="full-edit-search">
      <div id="fullEditSchools" class="full-edit-checklist"></div>
      <h4>Preferred order</h4>
      <div id="fullEditSchoolOrder" class="full-edit-ranks"></div>
    </section>
    <section class="full-edit-section" aria-labelledby="fullEditCategoriesTitle">
      <h3 id="fullEditCategoriesTitle">Admission Categories</h3>
      <div id="fullEditCategories" class="full-edit-checklist"></div>
    </section>
    <section class="full-edit-section" aria-labelledby="fullEditAnswersTitle">
      <h3 id="fullEditAnswersTitle">Application Answers</h3>
      <div id="fullEditAnswers" class="full-edit-fields"></div>
    </section>
    <section class="full-edit-section" aria-labelledby="fullEditDocumentsTitle">
      <h3 id="fullEditDocumentsTitle">Supporting Documents</h3>
      <p class="apps-muted">Existing documents stay unchanged unless you select a replacement. PDF, JPG and PNG; maximum 5 MB each.</p>
      <div id="fullEditDocuments" class="full-edit-fields"></div>
    </section>
    <div class="full-edit-footer">
      <a id="fullEditCancel" class="btn btn-outline" href="/frontend-new/applicant/applications.php">Cancel</a>
      <button type="submit" class="btn btn-primary" id="fullEditSave" disabled>Save Changes</button>
    </div>
  </form>
</section>
