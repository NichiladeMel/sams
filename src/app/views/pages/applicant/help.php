<?php
/**
 * SAMS Applicant Help & Support.
 *
 * !! This milestone provides static guidance, not a support-ticket service.
 * !! FAQ answers are based on currently implemented Applicant endpoints and
 *    workflows. They are not a replacement for official admission notices.
 * !! All links below are fixed local Applicant routes; no user HTML is rendered.
 */
declare(strict_types=1);
// Loaded only by the authenticated Applicant MVC controller and View renderer.

$helpIcons = e($iconsHref);
// FAQ destinations are fixed, implemented MVC paths; no user-controlled URLs.
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$helpTopics = [
    'all' => 'All topics',
    'children' => 'Children',
    'applications' => 'Applications',
    'schools' => 'Schools',
    'appeals' => 'Appeals',
    'account' => 'Account & Security',
    'technical' => 'Troubleshooting',
];

// !! Answers refer only to the SAMS functionality already implemented.
$helpQuestions = [
    [
        'id' => 'register-child', 'topic' => 'children',
        'question' => 'How do I register a child?',
        'answer' => 'Open My Children and choose Add Child. Enter the child’s name, date of birth, gender, religion, birth certificate number, and your relationship. Save to register the child before starting an application.',
        'link' => '/applicant/children', 'link_label' => 'Open My Children',
    ],
    [
        'id' => 'update-child', 'topic' => 'children',
        'question' => 'Can I correct a child’s information?',
        'answer' => 'Yes. Open My Children, select the child, and use Edit Child. Check the birth certificate details carefully before saving. Deleting a child that is linked to another guardian may be restricted.',
        'link' => '/applicant/children', 'link_label' => 'Manage children',
    ],
    [
        'id' => 'apply', 'topic' => 'applications',
        'question' => 'How do I submit a new admission application?',
        'answer' => 'Start from My Applications. Select a registered child, enter the requested details, rank your school preferences, choose the applicable categories, upload required documents, then review and submit. Submission depends on an available admission round and server-side eligibility checks.',
        'link' => '/applicant/applications/create', 'link_label' => 'Create an application',
    ],
    [
        'id' => 'round-closed', 'topic' => 'applications',
        'question' => 'Why am I unable to submit an application?',
        'answer' => 'A submission can be blocked when the admission round is not open, the child’s date of birth is outside the round’s eligibility limits, a required item is missing, or an application already exists for that child and round. Check the error shown on the form and the configured round dates.',
        'link' => '/applicant/applications', 'link_label' => 'View My Applications',
    ],
    [
        'id' => 'save-draft', 'topic' => 'applications',
        'question' => 'Can I save an unfinished application and continue later?',
        'answer' => 'The current Create Application wizard does not provide a working Save Draft or Resume Draft action. Prepare your required details and documents before submitting; do not assume unsent answers are saved.',
        'link' => null, 'link_label' => null,
    ],
    [
        'id' => 'documents', 'topic' => 'applications',
        'question' => 'Which document formats can I upload?',
        'answer' => 'The current application submission backend accepts PDF, JPG/JPEG, and PNG files, up to 5 MB per file. The application template determines which documents are required. Use clear scans, and avoid uploading unrelated personal information.',
        'link' => '/applicant/applications/create', 'link_label' => 'Open application form',
    ],
    [
        'id' => 'track-application', 'topic' => 'applications',
        'question' => 'Where can I see an application’s status and submitted documents?',
        'answer' => 'Open My Applications and select View Details. You can review recorded child details, school preferences, application answers, documents, and the status provided by SAMS. More detailed review stages appear only when supporting records are available.',
        'link' => '/applicant/applications', 'link_label' => 'Track applications',
    ],
    [
        'id' => 'school-preferences', 'topic' => 'schools',
        'question' => 'How many schools can I select?',
        'answer' => 'The maximum number of school preferences is set by the active admission round. Select participating schools in priority order in the Create Application wizard. The limit can differ between rounds.',
        'link' => '/applicant/schools', 'link_label' => 'Browse schools',
    ],
    [
        'id' => 'school-info', 'topic' => 'schools',
        'question' => 'Where can I find school contact information?',
        'answer' => 'Open Schools, choose a school, and look in the Contact tab. SAMS displays contact details recorded for that institution; it does not guarantee that every school has supplied every contact field.',
        'link' => '/applicant/schools', 'link_label' => 'Find a school',
    ],
    [
        'id' => 'appeal-eligibility', 'topic' => 'appeals',
        'question' => 'When can I submit an appeal or objection?',
        'answer' => 'Open Appeals / Objections and choose New Appeal. You can select only the admission lists your account is eligible to appeal. If no eligible list appears, SAMS cannot accept an appeal for an arbitrary list.',
        'link' => '/applicant/appeals', 'link_label' => 'Open Appeals',
    ],
    [
        'id' => 'appeal-attachments', 'topic' => 'appeals',
        'question' => 'Can I attach files to an appeal?',
        'answer' => 'The currently implemented Appeals submission endpoint accepts a written reason but does not support appeal document uploads or withdrawing an appeal. Do not expect files attached elsewhere to be submitted with an appeal.',
        'link' => '/applicant/appeals', 'link_label' => 'View appeal options',
    ],
    [
        'id' => 'notifications', 'topic' => 'account',
        'question' => 'Where are my admission notifications?',
        'answer' => 'Use Notifications in the sidebar or the bell icon to see messages recorded for your applications. The current database does not store a read/unread state, so the portal does not provide a persistent Mark as Read feature.',
        'link' => '/applicant/notifications', 'link_label' => 'View notifications',
    ],
    [
        'id' => 'profile', 'topic' => 'account',
        'question' => 'How do I update my contact details?',
        'answer' => 'Open My Profile to update your name, phone number, email, and postal address. NIC is read-only in the current Applicant interface.',
        'link' => '/applicant/profile', 'link_label' => 'Open My Profile',
    ],
    [
        'id' => 'password', 'topic' => 'account',
        'question' => 'How do I change my account password?',
        'answer' => 'Open Settings and enter your current password and a new password of 8–72 bytes containing letters and numbers. After a successful change, this browser signs out; other already-issued sessions may remain active. Never share passwords or verification codes.',
        'link' => '/applicant/settings', 'link_label' => 'Open Security Settings',
    ],
    [
        'id' => 'loading-error', 'topic' => 'technical',
        'question' => 'What should I do if a page shows an error or will not load?',
        'answer' => 'Check your network connection, refresh once, and sign in again if your session has expired. If the error continues, record the page, approximate time, and visible error message to report through your institution’s or project team’s official support channel. Do not share passwords, authentication tokens, or private documents in screenshots.',
        'link' => null, 'link_label' => null,
    ],
    [
        'id' => 'get-support', 'topic' => 'technical',
        'question' => 'How do I contact SAMS support?',
        'answer' => 'A central helpdesk email, hotline, and support-ticket API are not configured in the current Applicant module. For institution-specific questions, use the contact details shown in Schools. For technical problems, use a support channel officially provided by your SAMS administrator or project team; do not trust unverified contact details.',
        'link' => '/applicant/schools', 'link_label' => 'Browse school contacts',
    ],
];
?>
<nav class="help-breadcrumb" aria-label="Breadcrumb">
  <a href="<?= '/applicant/dashboard' ?>">Dashboard</a>
  <span aria-hidden="true">›</span>
  <span aria-current="page">Help &amp; Support</span>
</nav>

<section class="help-hero" aria-labelledby="helpPageHeading">
  <div class="help-hero-copy">
    <p class="help-hero-eyebrow">SAMS APPLICANT PORTAL</p>
    <h1 id="helpPageHeading">How can we help you?</h1>
    <p>Find answers, follow admission steps, and get to the right page in your account.</p>
    <a class="help-hero-link" href="#helpFaqHeading">Explore frequently asked questions <span aria-hidden="true">→</span></a>
  </div>
  <img src="<?= e('/assets/images/applicant/school-illustration.svg') ?>" width="244" height="175" alt="" class="help-hero-art">
</section>

<section class="help-quick-section" aria-labelledby="helpQuickHeading">
  <div class="help-section-intro">
    <div><h2 id="helpQuickHeading">What would you like to do?</h2><p>Shortcuts to the most useful Applicant Portal tasks.</p></div>
  </div>
  <div class="help-quick-grid">
    <a class="help-quick-card" href="/applicant/children">
      <span class="help-icon-wrap help-icon-blue"><svg class="icon" aria-hidden="true"><use href="<?= $helpIcons ?>users"></use></svg></span>
      <span class="help-quick-copy"><strong>Manage children</strong><small>Register or correct a child's details</small></span>
      <svg class="icon help-card-arrow" aria-hidden="true"><use href="<?= $helpIcons ?>arrow-right"></use></svg>
    </a>
    <a class="help-quick-card" href="/applicant/applications">
      <span class="help-icon-wrap help-icon-sky"><svg class="icon" aria-hidden="true"><use href="<?= $helpIcons ?>file-text"></use></svg></span>
      <span class="help-quick-copy"><strong>My Applications</strong><small>Create, review and track applications</small></span>
      <svg class="icon help-card-arrow" aria-hidden="true"><use href="<?= $helpIcons ?>arrow-right"></use></svg>
    </a>
    <a class="help-quick-card" href="/applicant/appeals">
      <span class="help-icon-wrap help-icon-purple"><svg class="icon" aria-hidden="true"><use href="<?= $helpIcons ?>gavel"></use></svg></span>
      <span class="help-quick-copy"><strong>Appeals &amp; Objections</strong><small>Check eligibility and submit a reason</small></span>
      <svg class="icon help-card-arrow" aria-hidden="true"><use href="<?= $helpIcons ?>arrow-right"></use></svg>
    </a>
    <a class="help-quick-card" href="/applicant/settings">
      <span class="help-icon-wrap help-icon-teal"><svg class="icon" aria-hidden="true"><use href="<?= $helpIcons ?>settings"></use></svg></span>
      <span class="help-quick-copy"><strong>Account &amp; Security</strong><small>Update details and change password</small></span>
      <svg class="icon help-card-arrow" aria-hidden="true"><use href="<?= $helpIcons ?>arrow-right"></use></svg>
    </a>
  </div>
</section>

<div class="help-body-grid">
  <section class="help-faq-card" aria-labelledby="helpFaqHeading">
    <div class="help-faq-heading">
      <div><h2 id="helpFaqHeading">Frequently Asked Questions</h2><p>Answers about using the current SAMS Applicant Portal.</p></div>
      <span class="help-question-total"><?= count($helpQuestions) ?> answers</span>
    </div>
    <div id="helpSearchControls" class="help-search-area" hidden>
      <label class="help-search-label" for="helpSearch">Search help articles</label>
      <div class="help-search-field">
        <svg class="icon" aria-hidden="true"><use href="<?= $helpIcons ?>search"></use></svg>
        <input id="helpSearch" type="search" autocomplete="off" maxlength="120" placeholder="Search questions or keywords…">
        <button type="button" id="helpClear" class="help-clear" aria-label="Clear search" hidden>Clear</button>
      </div>
      <div id="helpTopicFilters" class="help-topic-filters" role="group" aria-label="Filter questions by topic">
        <?php foreach ($helpTopics as $key => $label): ?>
          <button type="button" class="help-topic-button<?= $key === 'all' ? ' is-active' : '' ?>" data-help-topic="<?= $h($key) ?>" aria-pressed="<?= $key === 'all' ? 'true' : 'false' ?>"><?= $h($label) ?></button>
        <?php endforeach; ?>
      </div>
      <p class="help-result-count" id="helpResultCount" role="status" aria-live="polite"></p>
    </div>
    <div class="help-question-list" id="helpQuestionList">
      <?php foreach ($helpQuestions as $question): ?>
      <details class="help-question" id="faq-<?= $h($question['id']) ?>" data-help-category="<?= $h($question['topic']) ?>">
        <summary>
          <span><?= $h($question['question']) ?></span>
          <svg class="icon" aria-hidden="true"><use href="<?= $helpIcons ?>chevron-down"></use></svg>
        </summary>
        <div class="help-answer">
          <p><?= $h($question['answer']) ?></p>
          <?php if ($question['link'] !== null): ?>
            <a href="<?= $h($question['link']) ?>"><?= $h($question['link_label']) ?> <span aria-hidden="true">→</span></a>
          <?php endif; ?>
        </div>
      </details>
      <?php endforeach; ?>
    </div>
    <div id="helpNoResults" class="help-no-results" hidden>
      <strong>No matching questions found</strong>
      <p>Try another keyword or select All topics.</p>
      <button type="button" id="helpResetSearch" class="help-outline-button">Show all questions</button>
    </div>
  </section>

  <aside class="help-side-column" aria-label="Additional support and guidance">
    <section class="help-side-card" aria-labelledby="helpStepsHeading">
      <div class="help-card-title"><span class="help-side-icon"><svg class="icon" aria-hidden="true"><use href="<?= $helpIcons ?>check-circle"></use></svg></span><h2 id="helpStepsHeading">Application guide</h2></div>
      <p class="help-side-intro">A quick overview of the normal applicant journey.</p>
      <ol class="help-steps">
        <li><span class="help-step-no">1</span><div><strong>Register your child</strong><span>Add accurate child and guardian details.</span></div></li>
        <li><span class="help-step-no">2</span><div><strong>Review schools and round</strong><span>Check participating schools and eligibility dates.</span></div></li>
        <li><span class="help-step-no">3</span><div><strong>Complete the application</strong><span>Choose preferences and categories; attach required documents.</span></div></li>
        <li><span class="help-step-no">4</span><div><strong>Submit and track</strong><span>Review your answers, submit, and monitor application status.</span></div></li>
        <li><span class="help-step-no">5</span><div><strong>Follow official updates</strong><span>Read notifications and check appeal eligibility when relevant.</span></div></li>
      </ol>
      <a class="help-outline-button help-block-link" href="/applicant/applications/create">Go to application form <span aria-hidden="true">→</span></a>
    </section>

    <section class="help-side-card" aria-labelledby="helpContactHeading">
      <div class="help-card-title"><span class="help-side-icon"><svg class="icon" aria-hidden="true"><use href="<?= $helpIcons ?>help-circle"></use></svg></span><h2 id="helpContactHeading">Need more help?</h2></div>
      <p>For a question about a particular school, view that institution's recorded contact information.</p>
      <a href="/applicant/schools" class="help-outline-button help-block-link">Find school contacts <span aria-hidden="true">→</span></a>
      <div class="help-contact-note">
        <strong>Technical support</strong>
        <p>No central SAMS hotline, email, or help-ticket service is configured in this module. Use only an officially provided support channel.</p>
      </div>
    </section>

    <section class="help-privacy-note" aria-labelledby="helpPrivacyHeading">
      <svg class="icon" aria-hidden="true"><use href="<?= $helpIcons ?>info"></use></svg>
      <div><h2 id="helpPrivacyHeading">Protect your information</h2><p>Never share passwords, sign-in codes, or private application documents when asking for assistance.</p></div>
    </section>
  </aside>
</div>
