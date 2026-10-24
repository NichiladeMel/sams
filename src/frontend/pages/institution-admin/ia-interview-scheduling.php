<?php
declare(strict_types=1);

$pageTitle = 'Interview Scheduling | SAMS';
$sharedCss = '../../../frontend-new/shared/css/';

$menuItems = [
    ['Dashboard', 'ia-dashboard.php', 'fa-table-cells-large'],
    ['Institution Profile', 'ia-institution-profile.php', 'fa-building'],
    ['Intake Config', 'ia-intake-config.php', 'fa-sliders'],
    ['Board Member Onboarding', 'ia-board-member-onboarding.php', 'fa-user-plus'],
    ['Board Member Management', 'ia-board-member-management.php', 'fa-users'],
    ['Stage Pipeline', 'ia-stage-pipeline.php', 'fa-clock'],
    ['Interview Scheduling', 'ia-interview-scheduling.php', 'fa-calendar-days'],
    ['List Generation', 'ia-list-generation.php', 'fa-list'],
    ['MIS Integration', 'mis.php', 'fa-link'],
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

        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="brand">
                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                SAMS
            </div>

            <div class="nav-label">MAIN MENU</div>

            <?php foreach ($menuItems as [$label, $url, $icon]): ?>
                <?php $active = $url === 'ia-interview-scheduling.php'; ?>

                <a
                    href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>"
                    class="nav-item<?= $active ? ' active' : '' ?>"
                    <?= $active ? 'aria-current="page"' : '' ?>
                >
                    <i
                        class="icon fa-solid <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>"
                        aria-hidden="true"
                    ></i>

                    <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>

            <div class="nav-label">ACCOUNT</div>

            <a href="#" class="nav-item" id="settingsNavBtn">
                <i class="icon fa-solid fa-gear" aria-hidden="true"></i>
                Settings
            </a>

            <a href="#" class="nav-item">
                <i class="icon fa-solid fa-circle-question" aria-hidden="true"></i>
                Help &amp; support
            </a>

            <div class="sidebar-spacer"></div>

            <div class="sidebar-footer">
                <a href="#" class="footer-user" id="profileFooterBtn">
                    <div class="footer-avatar js-admin-avatar">IA</div>

                    <div>
                        <div class="name js-admin-name">&nbsp;</div>
                        <div class="role js-admin-role">&nbsp;</div>
                    </div>
                </a>

                <a href="../../login.html" class="signout">
                    <i
                        class="icon fa-solid fa-right-from-bracket"
                        aria-hidden="true"
                    ></i>
                    Sign out
                </a>
            </div>
        </aside>

        <div class="main">

            <!-- Top bar -->
            <header class="topbar">
                <div class="topbar-left">
                    <button
                        class="hamburger-btn"
                        id="sidebarToggle"
                        type="button"
                        aria-label="Toggle menu"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M3 6h18M3 12h18M3 18h18"></path>
                        </svg>
                    </button>

                    <div class="breadcrumb">
                        SAMS &gt; <b>Interview Scheduling</b>
                    </div>
                </div>

                <div class="topbar-right">
                    <div class="bell">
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
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                        </svg>
                    </div>
                </div>
            </header>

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
                            <span class="stat-number">—</span>
                            <span class="stat-subtext">
                                Scheduling data not connected yet
                            </span>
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
                            <span class="stat-number">—</span>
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

                        <div
                            class="auto-generated-note"
                            id="interviewSchedulingNote"
                        >
                            Interview scheduling is a preview.
                            Creating slots will be available after
                            the scheduling backend is connected.
                        </div>

                        <button
                            type="button"
                            class="btn btn-primary"
                            aria-describedby="interviewSchedulingNote"
                            disabled
                        >
                            Create Slot
                        </button>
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
                                <th scope="col">Applicant</th>
                                <th scope="col">Date</th>
                                <th scope="col">Time</th>
                                <th scope="col">Panel</th>
                                <th scope="col" style="text-align: right;">
                                    Status
                                </th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr>
                                <td
                                    colspan="5"
                                    style="text-align: center; color: var(--text-muted);"
                                >
                                    Interview records are not connected yet.
                                </td>
                            </tr>
                        </tbody>
                    </table>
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

    <script src="institution-admin.js" defer></script>
</body>
</html>