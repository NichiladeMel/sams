<?php
/*
  Same approach as partials/institution/pipeline-progress.php: PHP renders the
  first paint from the controller's mock arrays, a JSON island carries the same
  data to institution-profile.js for the edit/add/toggle interactions, which
  have no real backend yet.
*/

$statusLabels = [
    'open' => 'Accepting Applications',
    'closed' => 'Applications Closed',
    'opening_soon' => 'Applications Will Open Soon',
];
$statusClass = $institution['applicationStatus'] === 'open'
    ? 'profile-status'
    : 'profile-status profile-status--' . $institution['applicationStatus'];
?>

<section class="panel profile-cover">
    <div class="profile-cover-info">
        <h1><?= e($institution['name']) ?></h1>
        <p><?= e($institution['address']) ?></p>
        <div class="profile-status-row">
            <span class="<?= e($statusClass) ?>"><?= e($statusLabels[$institution['applicationStatus']] ?? '') ?></span>
            <button type="button" class="profile-status-edit-btn" id="editStatusBtn" aria-label="Edit application status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path></svg>
            </button>
        </div>
    </div>
    <button type="button" class="profile-edit-btn" id="editCoverBtn" aria-label="Edit institution name and address">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path></svg>
    </button>
</section>

<div class="profile-grid">
    <section class="panel profile-card" aria-labelledby="admissionsTitle">
        <div class="panel-header">
            <h2 class="panel-title" id="admissionsTitle">Admissions at a Glance</h2>
        </div>
        <button type="button" class="profile-card-edit-btn" id="editAdmissionsBtn" aria-label="Edit admissions details">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path></svg>
        </button>
        <dl class="profile-facts-grid">
            <div><dt>Application Deadline</dt><dd><?= e($admissions['deadline']) ?></dd></div>
            <div><dt>Admission Round</dt><dd><?= e($admissions['round']) ?></dd></div>
            <div><dt>Applications Open</dt><dd><?= e($admissions['opensOn']) ?></dd></div>
            <div><dt>Total Seats</dt><dd><?= e((string) $admissions['totalSeats']) ?></dd></div>
            <div><dt>Armed Forces Seats</dt><dd><?= e((string) $admissions['armedForcesSeats']) ?></dd></div>
            <div><dt>Application Categories</dt><dd><?= e($admissions['categories']) ?></dd></div>
        </dl>
    </section>

    <section class="panel profile-card" aria-labelledby="contactTitle">
        <div class="panel-header">
            <h2 class="panel-title" id="contactTitle">School Contact</h2>
        </div>
        <button type="button" class="profile-card-edit-btn" id="editContactBtn" aria-label="Edit school contact">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path></svg>
        </button>
        <dl class="profile-facts-grid">
            <div><dt>Address</dt><dd><?= e($contact['address']) ?></dd></div>
            <div><dt>Email</dt><dd><?= e($contact['email']) ?></dd></div>
            <div><dt>Phone</dt><dd><?= e($contact['phone']) ?></dd></div>
        </dl>
    </section>

    <section class="panel profile-card profile-wide" aria-labelledby="noticesTitle">
        <div class="panel-header">
            <h2 class="panel-title" id="noticesTitle">School Notices</h2>
            <button type="button" class="btn-primary" id="addNoticeBtn">+ Add Notice</button>
        </div>
        <div id="noticesList">
            <?php if (!$notices): ?>
                <p class="profile-empty-note">No notices published yet.</p>
            <?php else: ?>
                <?php foreach ($notices as $notice): ?>
                    <article class="profile-entry">
                        <div class="profile-entry-body">
                            <h3><?= e($notice['title']) ?></h3>
                            <p><?= e($notice['description']) ?></p>
                            <time><?= e($notice['date']) ?></time>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <section class="panel profile-card profile-wide" aria-labelledby="listsTitle">
        <div class="panel-header">
            <h2 class="panel-title" id="listsTitle">Published Lists</h2>
            <button type="button" class="btn-secondary" id="editListsBtn">Edit Visible Lists</button>
        </div>
        <div id="listsList">
            <?php
            $visibleLists = array_values(array_filter($publishedLists, static fn(array $list): bool => $list['visible']));
            ?>
            <?php if (!$visibleLists): ?>
                <p class="profile-empty-note">No lists are currently visible to applicants.</p>
            <?php else: ?>
                <?php foreach ($visibleLists as $list): ?>
                    <article class="profile-entry">
                        <div class="profile-entry-body">
                            <h3><?= e($list['title']) ?></h3>
                            <p><?= e($list['round']) ?></p>
                            <time>Published <?= e($list['publishedDate']) ?></time>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</div>

<script type="application/json" id="profileData">
<?= json_encode([
    'institution' => $institution,
    'admissions' => $admissions,
    'contact' => $contact,
    'notices' => $notices,
    'publishedLists' => $publishedLists,
    'statusOptions' => [
        ['value' => 'open', 'label' => 'Accepting Applications'],
        ['value' => 'closed', 'label' => 'Applications Closed'],
        ['value' => 'opening_soon', 'label' => 'Applications Will Open Soon'],
    ],
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>
</script>

<div class="profile-modal-overlay" id="editModalOverlay">
    <div class="profile-modal" role="dialog" aria-modal="true" aria-labelledby="editModalTitle">
        <form id="editForm">
            <div class="profile-modal-head">
                <h2 id="editModalTitle">Edit</h2>
                <button type="button" class="profile-modal-close" id="closeEditModal" aria-label="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"></path></svg>
                </button>
            </div>
            <div class="profile-modal-body" id="editModalFields"></div>
            <div class="profile-modal-foot">
                <button type="button" class="btn-secondary" id="cancelEdit">Cancel</button>
                <button type="submit" class="btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>
