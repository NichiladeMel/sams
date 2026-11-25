<div class="content pa-config-page">
  <div class="page-head">
    <h1>Configure Application</h1>
    <p>Prepare the Grade One application template and admission dates.</p>
  </div>

  <div class="panel">
    <div class="panel-header">
      <h2 class="panel-title">Application setup</h2>
    </div>
    <p class="pa-config-note">This is a local draft. Saving it keeps the values in this browser only; it does not publish an application or change the SAMS database.</p>
    <div id="paConfigAlert" class="form-alert" role="status" hidden></div>

    <form id="paConfigApplicationForm" class="onboard-form">
      <div class="pa-config-grid">
        <div class="form-group pa-config-wide">
          <label for="paConfigTitle">Application title</label>
          <input id="paConfigTitle" name="title" type="text" maxlength="50" placeholder="Grade One Admission Application" required>
        </div>
        <div class="form-group pa-config-wide">
          <label for="paConfigDescription">Description</label>
          <textarea id="paConfigDescription" name="description" rows="3" placeholder="Instructions shown with the application"></textarea>
        </div>
        <div class="form-group">
          <label for="paConfigMaxPreferences">Maximum school preferences</label>
          <input id="paConfigMaxPreferences" name="max_school_preferences" type="number" min="1" max="20" step="1" required>
        </div>
        <div class="form-group">
          <label for="paConfigOpenDate">Applications open</label>
          <input id="paConfigOpenDate" name="applications_open_date" type="date" required>
        </div>
        <div class="form-group">
          <label for="paConfigCloseDate">Applications close</label>
          <input id="paConfigCloseDate" name="applications_close_date" type="date" required>
        </div>
        <div class="form-group">
          <label for="paConfigDobLower">Earliest eligible birth date</label>
          <input id="paConfigDobLower" name="cutoff_dob_lower" type="date" required>
        </div>
        <div class="form-group">
          <label for="paConfigDobUpper">Latest eligible birth date</label>
          <input id="paConfigDobUpper" name="cutoff_dob_upper" type="date" required>
        </div>
      </div>
      <div class="action-buttons">
        <button class="btn-primary" type="submit">Save local draft</button>
        <button class="btn-reset" id="paConfigClear" type="button">Clear draft</button>
      </div>
    </form>
  </div>
</div>
