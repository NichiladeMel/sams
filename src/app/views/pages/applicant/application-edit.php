<?php
declare(strict_types=1);
?>
<nav class="apps-breadcrumb" aria-label="Breadcrumb"><a href="/applicant/applications">My Applications</a><span aria-hidden="true">›</span><a id="editDetailsLink" href="/applicant/applications/<?= e($applicationId) ?>">Application Details</a><span aria-hidden="true">›</span><span>Full Edit</span></nav>
<header class="apps-heading"><div><h1>Edit Application</h1><p>Update the recorded details only while the official editing window is open.</p></div></header>
<div id="editError" class="apps-error" role="alert" hidden></div>
<section class="apps-card apps-section" aria-labelledby="editTitle">
  <h2 id="editTitle">Loading application…</h2>
  <p id="editStatus" role="status" class="apps-muted">Checking applicant ownership and editing permission.</p>
  <dl id="editChild" class="apps-data-grid"></dl>
  <form id="editForm" enctype="multipart/form-data" hidden>
    <section class="edit-section" aria-labelledby="editSchoolTitle">
      <h3 id="editSchoolTitle">School Preferences</h3><p id="editSchoolLimit" class="apps-muted"></p>
      <input id="editSchoolSearch" type="search" placeholder="Search participating schools" aria-label="Search schools" class="edit-search">
      <div id="editSchools" class="edit-checklist"></div><h4>Preference order</h4><div id="editRanks" class="edit-ranks"></div>
    </section>
    <section class="edit-section"><h3>Admission Categories</h3><div id="editCategories" class="edit-checklist"></div></section>
    <section class="edit-section"><h3>Application Answers</h3><div id="editAnswers" class="edit-fields"></div></section>
    <section class="edit-section"><h3>Supporting Documents</h3><p class="apps-muted">Existing files remain unless replaced. PDF, JPEG or PNG up to 5 MB.</p><div id="editDocuments" class="edit-fields"></div></section>
    <p class="apps-muted">Child profile details are shared across applications. Edit the child using My Children if permitted.</p>
    <div class="edit-actions"><a id="editCancel" class="btn btn-outline" href="/applicant/applications/<?= e($applicationId) ?>">Cancel</a><button type="submit" class="btn btn-primary" id="editSave">Save Changes</button></div>
  </form>
</section>
