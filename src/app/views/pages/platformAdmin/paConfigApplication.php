<main class="content pa-config-page" id="paConfig">
  <header class="cfg-head page-head">
    <div>
      <div class="cfg-line">
        <h1>Configure Application</h1>
        <span class="cfg-badge" id="cfgStatus">Draft</span>
      </div>
      <p id="cfgSaveState" role="status">Changes stay in this browser. Live applications are unaffected.</p>
    </div>
    <div class="cfg-line">
      <button data-action="preview"><span data-icon="eye"></span>Preview</button>
      <button class="cfg-primary" data-action="save"><span data-icon="save"></span>Save draft</button>
    </div>
  </header>

  <nav class="cfg-nav" aria-label="Application configuration">
    <button data-tab="general" aria-current="page"><span data-icon="settings"></span>General</button>
    <button data-tab="categories"><span data-icon="grid"></span>Categories</button>
    <button data-tab="builder"><span data-icon="form"></span>Form builder</button>
    <button data-tab="documents"><span data-icon="file"></span>Documents</button>
    <button data-tab="scoring"><span data-icon="score"></span>Scoring</button>
    <button data-tab="review"><span data-icon="check"></span>Review &amp; publish</button>
  </nav>

  <div id="paConfigAlert" role="alert" hidden></div>
  <div class="cfg-layout">
    <div>
      <form id="paConfigApplicationForm" class="cfg-card" autocomplete="off">
        <section class="cfg-block">
          <h2><span data-icon="form"></span>Application details</h2>
          <div class="cfg-grid">
            <label class="cfg-wide">Application title
              <input name="title" maxlength="50" placeholder="Grade One Admission Application" required>
            </label>
            <label class="cfg-wide">Description
              <textarea name="description" rows="3" placeholder="Add instructions for parents and guardians"></textarea>
            </label>
            <label>Maximum school preferences
              <input name="max_school_preferences" type="number" min="1" max="20" required>
            </label>
            <p class="cfg-hint">Applicants can rank up to this many schools in order of preference.</p>
          </div>
        </section>
        <section class="cfg-block">
          <h2><span data-icon="calendar"></span>Dates &amp; eligibility</h2>
          <div class="cfg-grid">
            <p>Eligibility cutoff <strong id="cfgEligibility"><?= e($admission['eligibility_cutoff_date'] ?? 'Unset') ?></strong></p>
            <p>Applications close <strong id="cfgClose"><?= e($admission['applications_close_date'] ?? 'Unset') ?></strong></p>
            <p>DOB cutoff <strong id="cfgDobCutoff"><?= e($admission['dob_cutoff'] ?? 'Unset') ?></strong></p>
            <p><a href="/platform/global-rules">View Global Rules</a></p>
          </div>
        </section>
      </form>
      <div id="cfgPanel" hidden></div>
    </div>
    <aside class="cfg-aside">
      <section class="cfg-card">
        <div class="cfg-cover">
          <div>
            <span class="cfg-kicker">Template overview</span>
            <h2 id="cfgTitle"></h2>
          </div>
          <svg viewBox="0 0 82 84" width="82" height="84" fill="none" aria-hidden="true">
            <circle cx="42" cy="42" r="38" fill="#d6e8ff"/>
            <rect x="8" y="17" width="45" height="56" rx="5" transform="rotate(-11 8 17)" fill="#99c4ff"/>
            <rect x="24" y="10" width="45" height="60" rx="5" transform="rotate(7 24 10)" fill="white" stroke="#498de1" stroke-width="1.6"/>
            <path d="m33 24 20 2.5M31 34l26 3M30 42l25 3M29 50l14 2" stroke="#85b8f2" stroke-width="3" stroke-linecap="round"/>
            <circle cx="60" cy="61" r="14" fill="#0260c3" stroke="#e9f3ff" stroke-width="3"/>
            <path d="m54 61 4 4 8-8" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </div>
        <div id="cfgSummary"></div>
      </section>
      <section class="cfg-card cfg-tools">
        <h3>Template actions</h3>
        <label id="cfgSwitch" hidden>Local templates<select id="cfgTemplates"></select></label>
        <button data-action="duplicate"><span data-icon="copy"></span>Duplicate template</button>
        <button data-action="clear"><span data-icon="trash"></span>Clear draft</button>
      </section>
    </aside>
  </div>
  <dialog id="cfgDialog" aria-labelledby="cfgDialogTitle"></dialog>
</main>
