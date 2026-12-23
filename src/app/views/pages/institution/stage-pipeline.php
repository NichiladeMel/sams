<?php
declare(strict_types=1);

$pageTitle = 'Stage Pipeline | SAMS';
$sharedCss = '../../../frontend-new/shared/css/';

$menuItems = [
    ['Dashboard', '/institution/dashboard', 'fa-table-cells-large'],
    ['Institution Profile', '/institution/institution-profile', 'fa-building'],
    ['Intake Config', '/institution/intake-config', 'fa-sliders'],
    ['Board Member Onboarding', '/institution/board-member-onboarding', 'fa-user-plus'],
    ['Board Member Management', '/institution/board-member-management', 'fa-users'],
    ['Stage Pipeline', '/institution/stage-pipeline', 'fa-clock'],
    ['Interview Scheduling', '/institution/interview-scheduling', 'fa-calendar-days'],
    ['List Generation', '/institution/list-generation', 'fa-list'],
    ['MIS Integration', '/institution/mis', 'fa-link'],
];

// Sample pipeline states retained from the original page.
$pipelineSteps = [
    ['Intake Config', 'done'],
    ['Applications Open', 'done'],
    ['Verification', 'current'],
    ['Interviews', ''],
    ['List Generation', ''],
    ['Enrollment', ''],
];

// Sample notifications; these rows do not send messages.
$stageNotifications = [
    [
        'Applications Open',
        'Email sent to all registered parents',
        'Sent',
        'var(--green)',
    ],
    [
        'Verification',
        'Document review reminder',
        'Pending',
        'var(--text-muted)',
    ],
    [
        'Interviews',
        'Interview schedule notification',
        'Not started',
        'var(--text-muted)',
    ],
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Common CSS first -->
    <link rel="stylesheet" href="<?= $sharedCss ?>base/variables.css">
    <link rel="stylesheet" href="<?= $sharedCss ?>base/reset.css">
    <link rel="stylesheet" href="<?= $sharedCss ?>utilities/layout.css">
    <link rel="stylesheet" href="<?= $sharedCss ?>components/buttons.css">

    <!-- Institution admin CSS last -->
    <link rel="stylesheet" href="institution-admin.css">
</head>

<body data-ia-page="stage-pipeline">
    <div class="shell">

        

        <div class="main">


            <main class="content">
                <div class="page-head">
                    <h1>Stage Pipeline</h1>
                    <p>
                        Manage stage actions and notifications
                        for the current admission round.
                    </p>
                </div>

                <!-- Sample pipeline -->
                <section class="panel" aria-labelledby="pipelineTitle">
                    <div class="panel-header">
                        <h2 class="panel-title" id="pipelineTitle">
                            Admission Stage Pipeline
                        </h2>
                    </div>

                    <p id="iaStagePipelineStatus" role="status">Loading admission round…</p>

                    <form id="iaStagePipelineForm">
                        <fieldset disabled>
                            <label for="iaPipelineStage">Current pipeline stage</label>
                            <select id="iaPipelineStage" required>
                                <option value="">Select a stage</option>
                                <option value="intake_config">Intake Config</option>
                                <option value="applications_open">Applications Open</option>
                                <option value="verification">Verification</option>
                                <option value="interviews">Interviews</option>
                                <option value="list_generation">List Generation</option>
                                <option value="enrollment">Enrollment</option>
                            </select>
                            <button type="submit" class="btn btn-primary">Save Stage</button>
                            <button type="button" id="iaClearPipelineStage" class="btn btn-primary" disabled>
                                Clear Stage
                            </button>
                        </fieldset>
                    </form>


                    <div class="ia-pipeline-track" id="iaStagePipelineTrack" hidden>
                        <?php foreach ($pipelineSteps as $index => [$label, $state]): ?>
                            <?php if ($index > 0): ?>
                                <div
                                    class="ia-pipeline-connector<?= $pipelineSteps[$index - 1][1] === 'done' ? ' done' : '' ?>"
                                    aria-hidden="true">
                                </div>
                            <?php endif; ?>

                            <div class="ia-pipeline-step <?= htmlspecialchars($state, ENT_QUOTES, 'UTF-8') ?>">
                                <div class="ia-pipeline-dot">
                                    <?= $state === 'done' ? '✓' : $index + 1 ?>
                                </div>

                                <div class="ia-pipeline-label">
                                    <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- Verification controls: UI only -->
                <section class="panel" aria-labelledby="verificationTitle">
                    <div class="panel-header">
                        <h2 class="panel-title" id="verificationTitle">
                            Verification Stage
                        </h2>
                    </div>

                    <p id="iaVerificationStatus"
                    style="color: var(--text-secondary); margin-top: 0;"
                    role="status">
                        Loading verification stage status...
                    </p>

                    <p class="stat-subtext" id="recalculateScoresNote" role="status"></p>
                    <button type="button" class="btn btn-primary" id="iaRecalculateScores"
                            aria-describedby="recalculateScoresNote" disabled>
                        Recalculate Scores
                    </button>

                
                </section>

                <!-- Sample notification rows -->
                <section class="panel" aria-labelledby="notificationsTitle">
                    <div class="panel-header">
                        <h2 class="panel-title" id="notificationsTitle">Stage Notifications</h2>
                    </div>

                    <p id="iaStageNotificationsStatus" role="status">Loading stage notifications…</p>

                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Stage</th>
                                <th scope="col">Notification</th>
                                <th scope="col">Created</th>
                                <th scope="col">In-app records</th>
                            </tr>
                        </thead>
                        <tbody id="iaStageNotificationRows"></tbody>
                    </table>
                </section>
            </main>
        </div>
    </div>

    <!-- Settings modal -->
    <div class="settings-overlay" id="settingsOverlay">
        <div class="settings-modal" role="dialog" aria-modal="true"
             aria-labelledby="settingsModalTitle">

            <div class="settings-modal-head">
                <h2 id="settingsModalTitle">Settings</h2>

                <button class="settings-modal-close" id="settingsModalClose"
                        type="button" aria-label="Close">
                    <svg class="icon" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="m18 6-12 12M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <div class="settings-tabs">
                <button class="settings-tab-btn active"
                        data-settings-tab="profile" type="button">Profile</button>
                <button class="settings-tab-btn"
                        data-settings-tab="security" type="button">Security</button>
                <button class="settings-tab-btn"
                        data-settings-tab="notifications" type="button">Notifications</button>
            </div>

            <div class="settings-modal-body">
                <div class="settings-tab-panel active" data-settings-panel="profile">
                    <div class="settings-section">
                        <div class="settings-section-head">
                            <h3>Profile details</h3>

                            <button class="settings-edit-btn" id="settingsEditProfile"
                                    type="button" aria-label="Edit profile">
                                <svg class="icon" viewBox="0 0 24 24" fill="none"
                                     stroke="currentColor" stroke-width="2"
                                     stroke-linecap="round" stroke-linejoin="round"
                                     aria-hidden="true">
                                    <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path>
                                </svg>
                            </button>
                        </div>

                        <div id="settingsProfileView">
                            <?php foreach ([
                                ['Role', 'settingsRoleValue'],
                                ['Name', 'settingsNameValue'],
                                ['Email', 'settingsEmailValue'],
                                ['Phone', 'settingsPhoneValue'],
                            ] as [$label, $id]): ?>
                                <div class="settings-field">
                                    <span class="settings-field-label">
                                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <span class="settings-field-value"
                                          id="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>">&mdash;</span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div id="settingsProfileForm" style="display: none;">
                            <div class="settings-form-row">
                                <label for="settingsName">Name</label>
                                <input type="text" id="settingsName" placeholder="Your full name">
                            </div>
                            <div class="settings-form-row">
                                <label for="settingsEmail">Email</label>
                                <input type="email" id="settingsEmail" placeholder="you@example.com">
                            </div>
                            <div class="settings-form-row">
                                <label for="settingsPhone">Phone</label>
                                <input type="text" id="settingsPhone" placeholder="07XXXXXXXX">
                            </div>
                            <div class="settings-form-actions">
                                <button class="settings-btn-primary"
                                        id="settingsSaveProfile" type="button">Save changes</button>
                                <button class="settings-btn-secondary"
                                        id="settingsCancelProfile" type="button">Cancel</button>
                                <span class="settings-form-message" id="settingsProfileMessage"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="settings-tab-panel" data-settings-panel="security">
                    <div class="settings-section">
                        <h3>Change password</h3>

                        <div class="settings-form-row">
                            <label for="settingsCurrentPassword">Current password</label>
                            <input type="password" id="settingsCurrentPassword"
                                   autocomplete="current-password">
                        </div>
                        <div class="settings-form-row">
                            <label for="settingsNewPassword">New password</label>
                            <input type="password" id="settingsNewPassword"
                                   autocomplete="new-password">
                        </div>
                        <div class="settings-form-row">
                            <label for="settingsConfirmPassword">Confirm new password</label>
                            <input type="password" id="settingsConfirmPassword"
                                   autocomplete="new-password">
                        </div>
                        <div class="settings-form-actions">
                            <button class="settings-btn-primary"
                                    id="settingsChangePassword" type="button">Change password</button>
                            <span class="settings-form-message" id="settingsPasswordMessage"></span>
                        </div>
                    </div>
                </div>

                <div class="settings-tab-panel" data-settings-panel="notifications">
                    <div class="settings-section">
                        <h3>Notifications</h3>

                        <div class="settings-field">
                            <span class="settings-field-label">Email notifications</span>
                            <button class="settings-toggle on" data-settings-toggle="email"
                                    type="button" aria-label="Email notifications"
                                    aria-pressed="true"></button>
                        </div>
                        <div class="settings-field">
                            <span class="settings-field-label">Desktop notifications</span>
                            <button class="settings-toggle" data-settings-toggle="desktop"
                                    type="button" aria-label="Desktop notifications"
                                    aria-pressed="false"></button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="settings-modal-foot">
                <button id="settingsModalDone" type="button">Close</button>
            </div>
        </div>
    </div>

    <script src="institution-admin.js" defer></script>
</body>
</html>