<?php
declare(strict_types=1);

$pageTitle = 'Intake Config | SAMS';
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

$religiousQuotas = [
    ['quota_b', 'Buddhist'],
    ['quota_c', 'Christian / Roman Catholic'],
    ['quota_i', 'Islam'],
    ['quota_h', 'Hinduism'],
    ['quota_o', 'Others'],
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

<body data-ia-page="intake-config">
    <div class="shell">

        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="brand">
                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                SAMS
            </div>

            <div class="nav-label">MAIN MENU</div>

            <?php foreach ($menuItems as [$label, $url, $icon]): ?>
                <?php $active = $url === 'ia-intake-config.php'; ?>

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
                        SAMS &gt; <b>Intake Config</b>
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
                    <h1>Intake Configuration</h1>

                    <p>
                        Define classroom capacity and religious quota rules
                        for the upcoming admission round.
                    </p>
                </div>

                <!-- Seat capacity form -->
                <form
                    class="panel"
                    id="iaSeatsForm"
                    method="post"
                    action="institution-admin-controller.php"
                >
                    <input type="hidden" name="action" value="seats_update">

                    <div class="panel-header">
                        <h2 class="panel-title">Seat Capacity</h2>
                    </div>

                    <div
                        id="iaSeatsAlert"
                        role="status"
                        aria-live="polite"
                        style="display: none;"
                    ></div>

                    <div class="quota-grid">
                        <div class="quota-card">
                            <label
                                class="quota-card-label"
                                for="iaTotalClasses"
                            >
                                Total Classes
                            </label>

                            <div class="quota-card-input-row">
                                <input
                                    type="number"
                                    name="total_classes"
                                    id="iaTotalClasses"
                                    class="quota-input"
                                    min="0"
                                    step="1"
                                    required
                                >

                                <span class="quota-unit">classes</span>
                            </div>
                        </div>

                        <div class="quota-card">
                            <label
                                class="quota-card-label"
                                for="iaTotalSeats"
                            >
                                Calculated Total Seats
                                <br>

                                <span
                                    style="font-weight: 400; font-size: 12px; color: var(--text-muted);"
                                >
                                    (Excluding Armed Forces Quota)
                                </span>
                            </label>

                            <div class="quota-card-input-row">
                                <input
                                    type="number"
                                    class="quota-input"
                                    id="iaTotalSeats"
                                    readonly
                                    style="background: var(--page-bg); cursor: not-allowed;"
                                >

                                <span class="quota-unit">seats</span>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary mt-4">
                        Update Seats
                    </button>
                </form>

                <!-- Religious quotas form -->
                <form
                    class="panel"
                    id="iaQuotasForm"
                    method="post"
                    action="institution-admin-controller.php"
                >
                    <input type="hidden" name="action" value="quotas_update">

                    <div class="panel-header">
                        <h2 class="panel-title">Religious Quotas</h2>
                    </div>

                    <div
                        id="iaQuotasAlert"
                        role="status"
                        aria-live="polite"
                        style="display: none;"
                    ></div>

                    <div class="quota-grid">
                        <?php foreach ($religiousQuotas as [$id, $label]): ?>
                            <div class="quota-card">
                                <label
                                    class="quota-card-label"
                                    for="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"
                                >
                                    <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                </label>

                                <div class="quota-card-input-row">
                                    <input
                                        type="number"
                                        id="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"
                                        name="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"
                                        class="quota-input"
                                        min="0"
                                        max="100"
                                        step="any"
                                        required
                                    >

                                    <span class="quota-unit">%</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="quota-total-row">
                        <span>Total Quota Calculated:</span>

                        <span
                            class="quota-total-value"
                            id="quotaTotalDisplay"
                            aria-live="polite"
                        >0.00%</span>
                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary mt-4"
                        id="quotaSubmitBtn"
                        disabled
                    >
                        Update Quotas
                    </button>
                </form>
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

    <!-- Handles loading, saving, and quota totals -->
    <script src="institution-admin.js" defer></script>
</body>
</html>