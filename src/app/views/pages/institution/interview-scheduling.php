<?php
declare(strict_types=1);

$pageTitle = 'Interview Scheduling | SAMS';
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

// Placeholder options retained from the original page.
$interviewPanels = [
    ['panel_a', 'Panel A — Board President'],
    ['panel_b', 'Panel B — Board Members'],
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <!-- Common CSS first -->
    <link rel="stylesheet" href="<?= $sharedCss ?>base/variables.css">
    <link rel="stylesheet" href="<?= $sharedCss ?>base/reset.css">
    <link rel="stylesheet" href="<?= $sharedCss ?>utilities/layout.css">
    <link rel="stylesheet" href="<?= $sharedCss ?>components/buttons.css">

    <!-- Institution admin CSS last -->
    <link rel="stylesheet" href="institution-admin.css">
</head>

<body data-ia-page="interview-scheduling">
    <div class="shell">

        <div class="main">


            <!-- Page content -->
            <main class="content">
                <div class="page-head">
                    <h1>Interview Scheduling</h1>

                    <p>
                        Plan interview slots and assign shortlisted applicants
                        for the current admission round.
                    </p>
                </div>

                <!-- Summary cards: UI placeholders -->
                <div class="ia-dash-grid">
                    <div class="stat-card">
                        <div class="stat-card-left">
                            <span class="stat-label">
                                Interviews Scheduled
                            </span>
                            <span class="stat-number" id="iaInterviewSlotCount">—</span>
                            <span class="stat-subtext">Slots in the active admission round</span>
                        </div>

                        <div class="stat-icon-wrap blue">
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <rect
                                    x="3"
                                    y="4"
                                    width="18"
                                    height="18"
                                    rx="2"
                                ></rect>
                                <path d="M16 2v4M8 2v4M3 10h18"></path>
                            </svg>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-card-left">
                            <span class="stat-label">
                                Applicants Awaiting a Slot
                            </span>
                            <span class="stat-number" id="iaApplicantsAwaitingSlot">—</span>
                            <span class="stat-subtext">
                                From the Verification stage
                            </span>
                        </div>

                        <div class="stat-icon-wrap green">
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Create slot: UI only -->
                <section class="panel" aria-labelledby="createSlotTitle">
                    <div class="panel-header">
                        <h2 class="panel-title" id="createSlotTitle">
                            Create Interview Slot
                        </h2>
                    </div>

                    <form class="onboard-form" id="iaInterviewSlotForm">
                        <div class="form-group">
                            <label for="interview_date">Date</label>

                            <input
                                type="date"
                                id="interview_date"
                                name="interview_date"
                            >
                        </div>

                        <div class="form-group">
                            <label for="interview_time">Time</label>

                            <input
                                type="time"
                                id="interview_time"
                                name="interview_time"
                            >
                        </div>

                        <div class="form-group">
                            <label for="interview_panel">Interview Panel</label>

                            <select
                                id="interview_panel"
                                name="interview_panel"
                            >
                                <option value="">Select a panel</option>

                                <?php foreach ($interviewPanels as [$value, $label]): ?>
                                    <option
                                        value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="interview_capacity">
                                Applicants per Slot
                            </label>

                            <input
                                type="number"
                                id="interview_capacity"
                                name="interview_capacity"
                                min="1"
                                step="1"
                                placeholder="e.g. 1"
                            >
                        </div>

                    

                        <p id="iaInterviewSlotMessage" role="status"></p>
                         <button id="iaCreateInterviewSlot" type="submit" class="btn btn-primary" disabled>
                          Create Slot
                        </button>
                    </form>
                </section>

                <section class="panel">
                    <h2 class="panel-title">Assign Applicant to Slot</h2>

                    <form class="onboard-form" id="iaInterviewAssignmentForm">

                        <div class="form-group">
                            <label for="iaWaitingApplicant">Shortlisted Applicant</label>

                            <select id="iaWaitingApplicant" required disabled>
                                <option value="">Select an applicant</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="iaAssignmentSlot">Interview Slot</label>

                            <select id="iaAssignmentSlot" required disabled>
                                <option value="">Select a slot</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary" disabled>
                            Assign Applicant
                        </button>

                        <p id="iaAssignmentMessage" role="status"></p>

                    </form>
                </section>

                <!-- Scheduled interviews: UI only -->
                <section class="panel" aria-labelledby="scheduledTitle">
                    <div class="panel-header">
                        <h2 class="panel-title" id="scheduledTitle">
                            Scheduled Interviews
                        </h2>
                    </div>

                    <table class="data-table">
                            <thead>
                                <tr>
                                    <th scope="col">Date</th>
                                    <th scope="col">Time</th>
                                    <th scope="col">Panel</th>
                                    <th scope="col">Capacity</th>
                                    <th scope="col">Assigned</th>
                                    <th scope="col">Available</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Actions</th>
                                    <div id="iaAssignedApplicantsDetails"></div>
                                </tr>
                            </thead>
                            <tbody id="iaInterviewSlotRows">
                                <tr><td colspan="4">Loading interview slots…</td></tr>
                            </tbody>
                        </table>
                        <p id="iaInterviewSlotTableMessage" role="status"></p>
                </section>
            </main>
        </div>
    </div>

    <!-- Settings modal -->
    <div class="settings-overlay" id="settingsOverlay">
        <div
            class="settings-modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="settingsModalTitle"
        >
            <div class="settings-modal-head">
                <h2 id="settingsModalTitle">Settings</h2>

                <button
                    class="settings-modal-close"
                    id="settingsModalClose"
                    type="button"
                    aria-label="Close"
                >
                    <svg
                        class="icon"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="m18 6-12 12M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <div class="settings-tabs">
                <button
                    class="settings-tab-btn active"
                    data-settings-tab="profile"
                    type="button"
                >
                    Profile
                </button>

                <button
                    class="settings-tab-btn"
                    data-settings-tab="security"
                    type="button"
                >
                    Security
                </button>

                <button
                    class="settings-tab-btn"
                    data-settings-tab="notifications"
                    type="button"
                >
                    Notifications
                </button>
            </div>

            <div class="settings-modal-body">

                <!-- Profile settings -->
                <div
                    class="settings-tab-panel active"
                    data-settings-panel="profile"
                >
                    <div class="settings-section">
                        <div class="settings-section-head">
                            <h3>Profile details</h3>

                            <button
                                class="settings-edit-btn"
                                id="settingsEditProfile"
                                type="button"
                                aria-label="Edit profile"
                            >
                                <svg
                                    class="icon"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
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

                                    <span
                                        class="settings-field-value"
                                        id="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"
                                    >&mdash;</span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div id="settingsProfileForm" style="display: none;">
                            <div class="settings-form-row">
                                <label for="settingsName">Name</label>
                                <input
                                    type="text"
                                    id="settingsName"
                                    placeholder="Your full name"
                                >
                            </div>

                            <div class="settings-form-row">
                                <label for="settingsEmail">Email</label>
                                <input
                                    type="email"
                                    id="settingsEmail"
                                    placeholder="you@example.com"
                                >
                            </div>

                            <div class="settings-form-row">
                                <label for="settingsPhone">Phone</label>
                                <input
                                    type="text"
                                    id="settingsPhone"
                                    placeholder="07XXXXXXXX"
                                >
                            </div>

                            <div class="settings-form-actions">
                                <button
                                    class="settings-btn-primary"
                                    id="settingsSaveProfile"
                                    type="button"
                                >
                                    Save changes
                                </button>

                                <button
                                    class="settings-btn-secondary"
                                    id="settingsCancelProfile"
                                    type="button"
                                >
                                    Cancel
                                </button>

                                <span
                                    class="settings-form-message"
                                    id="settingsProfileMessage"
                                ></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Security settings -->
                <div
                    class="settings-tab-panel"
                    data-settings-panel="security"
                >
                    <div class="settings-section">
                        <h3>Change password</h3>

                        <div class="settings-form-row">
                            <label for="settingsCurrentPassword">
                                Current password
                            </label>
                            <input
                                type="password"
                                id="settingsCurrentPassword"
                                autocomplete="current-password"
                            >
                        </div>

                        <div class="settings-form-row">
                            <label for="settingsNewPassword">
                                New password
                            </label>
                            <input
                                type="password"
                                id="settingsNewPassword"
                                autocomplete="new-password"
                            >
                        </div>

                        <div class="settings-form-row">
                            <label for="settingsConfirmPassword">
                                Confirm new password
                            </label>
                            <input
                                type="password"
                                id="settingsConfirmPassword"
                                autocomplete="new-password"
                            >
                        </div>

                        <div class="settings-form-actions">
                            <button
                                class="settings-btn-primary"
                                id="settingsChangePassword"
                                type="button"
                            >
                                Change password
                            </button>

                            <span
                                class="settings-form-message"
                                id="settingsPasswordMessage"
                            ></span>
                        </div>
                    </div>
                </div>

                <!-- Notification settings -->
                <div
                    class="settings-tab-panel"
                    data-settings-panel="notifications"
                >
                    <div class="settings-section">
                        <h3>Notifications</h3>

                        <div class="settings-field">
                            <span class="settings-field-label">
                                Email notifications
                            </span>

                            <button
                                class="settings-toggle on"
                                data-settings-toggle="email"
                                type="button"
                                aria-label="Email notifications"
                                aria-pressed="true"
                            ></button>
                        </div>

                        <div class="settings-field">
                            <span class="settings-field-label">
                                Desktop notifications
                            </span>

                            <button
                                class="settings-toggle"
                                data-settings-toggle="desktop"
                                type="button"
                                aria-label="Desktop notifications"
                                aria-pressed="false"
                            ></button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="settings-modal-foot">
                <button id="settingsModalDone" type="button">
                    Close
                </button>
            </div>
        </div>
    </div>

</body>
</html>