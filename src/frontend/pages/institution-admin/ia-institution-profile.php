<?php
declare(strict_types=1);

$pageTitle = 'Institution Profile | SAMS';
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

$institutionFields = [
    ['Institution Name', 'iaViewInstName', null],
    ['Email', 'iaViewInstEmail', 'iaErrIconEmail'],
    ['Address', 'iaViewInstAddress', 'iaErrIconAddress'],
    ['Phone', 'iaViewInstPhone', 'iaErrIconPhone'],
    ['Total Seats', 'iaViewInstSeats', null],
    ['Armed Forces Seats', 'iaViewInstArmedForces', 'iaErrIconArmedForces'],
];

$adminFields = [
    ['Full Name', 'iaViewAdminName', null],
    ['NIC / Passport No.', 'iaViewAdminNic', 'iaErrIconAdminNic'],
    ['Email', 'iaViewAdminEmail', 'iaErrIconAdminEmail'],
    ['Phone', 'iaViewAdminPhone', 'iaErrIconAdminPhone'],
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

<body data-ia-page="institution-profile">
    <div class="shell">

        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="brand">
                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                SAMS
            </div>

            <div class="nav-label">MAIN MENU</div>

            <?php foreach ($menuItems as [$label, $url, $icon]): ?>
                <?php $active = $url === 'ia-institution-profile.php'; ?>
                <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>"
                   class="nav-item<?= $active ? ' active' : '' ?>"
                   <?= $active ? 'aria-current="page"' : '' ?>>
                    <i class="icon fa-solid <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>"
                       aria-hidden="true"></i>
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
                    <i class="icon fa-solid fa-right-from-bracket"
                       aria-hidden="true"></i>
                    Sign out
                </a>
            </div>
        </aside>

        <div class="main">

            <!-- Top bar -->
            <header class="topbar">
                <div class="topbar-left">
                    <button class="hamburger-btn" id="sidebarToggle"
                            type="button" aria-label="Toggle menu">
                        <svg viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="2"
                             stroke-linecap="round" stroke-linejoin="round"
                             aria-hidden="true">
                            <path d="M3 6h18M3 12h18M3 18h18"></path>
                        </svg>
                    </button>

                    <div class="breadcrumb">
                        SAMS &gt; <b>Institution Profile</b>
                    </div>
                </div>

                <div class="topbar-right">
                    <div class="bell">
                        <svg class="icon" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="2"
                             stroke-linecap="round" stroke-linejoin="round"
                             aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                        </svg>
                    </div>
                </div>
            </header>

            <main class="content">
                <div class="page-head">
                    <h1>Institution Profile</h1>
                    <p>
                        View and update your institution's details
                        and your admin account information.
                    </p>
                </div>

                <div id="iaProfileAlertWrap" role="status" aria-live="polite"></div>

                <div class="panel">

                    <!-- Tabs -->
                    <div class="ia-tab-bar" id="iaProfileTabBar">
                        <button type="button" class="ia-tab-btn active"
                                data-tab="institution" id="iaTabBtnInstitution">
                            Institution Information
                            <span class="ia-tab-warn-dot" id="iaInstWarnDot"></span>
                        </button>

                        <button type="button" class="ia-tab-btn"
                                data-tab="admin" id="iaTabBtnAdmin">
                            Institution Admin Details
                            <span class="ia-tab-warn-dot" id="iaAdminWarnDot"></span>
                        </button>
                    </div>

                    <!-- Institution tab -->
                    <div class="ia-tab-panel active" id="iaTabPanelInstitution">

                        <div id="iaInstViewMode">
                            <div class="ia-section-title">Institution Details</div>

                            <div class="ia-view-grid" id="iaInstViewGrid">
                                <?php foreach ($institutionFields as [$label, $valueId, $errorId]): ?>
                                    <div class="ia-view-field">
                                        <span class="ia-view-label">
                                            <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>

                                            <?php if ($errorId !== null): ?>
                                                <svg class="ia-field-error-icon"
                                                     id="<?= htmlspecialchars($errorId, ENT_QUOTES, 'UTF-8') ?>"
                                                     viewBox="0 0 24 24" fill="none"
                                                     stroke="currentColor" stroke-width="2"
                                                     stroke-linecap="round" stroke-linejoin="round"
                                                     aria-label="Missing information">
                                                    <circle cx="12" cy="12" r="10"></circle>
                                                    <path d="M12 8v4M12 16h.01"></path>
                                                </svg>
                                            <?php endif; ?>
                                        </span>

                                        <span class="ia-view-value"
                                              id="<?= htmlspecialchars($valueId, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= $valueId === 'iaViewInstName' ? 'Loading…' : '—' ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <button type="button" class="btn btn-primary mt-4"
                                    id="iaEditInstBtn">Edit Institution Details</button>
                        </div>

                        <!-- Institution edit form -->
                        <form class="onboard-form" id="iaInstEditForm"
                              method="post" action="institution-admin-controller.php"
                              style="display: none; max-width: 520px;">

                            <input type="hidden" name="action" value="institution_update">

                            <div class="form-group">
                                <label for="iaEditInstName">Institution Name</label>
                                <input type="text" id="iaEditInstName" name="name" required>
                            </div>

                            <div class="form-group">
                                <label for="iaEditInstEmail">Email</label>
                                <input type="email" id="iaEditInstEmail" name="email">
                            </div>

                            <div class="form-group">
                                <label for="iaEditInstAddress">Address</label>
                                <textarea id="iaEditInstAddress" name="address" rows="3"></textarea>
                            </div>

                            <div class="form-group">
                                <label for="iaEditInstPhone">Phone</label>
                                <input type="text" id="iaEditInstPhone"
                                       name="phone" maxlength="10">
                            </div>

                            <div class="form-group">
                                <label for="iaEditInstSeats">Total Seats</label>
                                <input type="number" id="iaEditInstSeats"
                                       name="total_seats" min="0" step="1">
                            </div>

                            <div class="form-group">
                                <label for="iaEditInstArmedForces">Armed Forces Seats</label>
                                <input type="number" id="iaEditInstArmedForces"
                                       name="armed_forces_seats" min="0" step="1">
                            </div>

                            <div class="action-buttons">
                                <button type="submit" class="btn btn-primary">Save</button>
                                <button type="button" class="btn-reset"
                                        id="iaCancelInstBtn">Cancel</button>
                            </div>
                        </form>
                    </div>

                    <!-- Admin tab -->
                    <div class="ia-tab-panel" id="iaTabPanelAdmin">

                        <div id="iaAdminViewMode">
                            <div class="ia-section-title">Institution Admin Account</div>

                            <div class="ia-view-grid" id="iaAdminViewGrid">
                                <?php foreach ($adminFields as [$label, $valueId, $errorId]): ?>
                                    <div class="ia-view-field">
                                        <span class="ia-view-label">
                                            <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>

                                            <?php if ($errorId !== null): ?>
                                                <svg class="ia-field-error-icon"
                                                     id="<?= htmlspecialchars($errorId, ENT_QUOTES, 'UTF-8') ?>"
                                                     viewBox="0 0 24 24" fill="none"
                                                     stroke="currentColor" stroke-width="2"
                                                     stroke-linecap="round" stroke-linejoin="round"
                                                     aria-label="Missing information">
                                                    <circle cx="12" cy="12" r="10"></circle>
                                                    <path d="M12 8v4M12 16h.01"></path>
                                                </svg>
                                            <?php endif; ?>
                                        </span>

                                        <span class="ia-view-value"
                                              id="<?= htmlspecialchars($valueId, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= $valueId === 'iaViewAdminName' ? 'Loading…' : '—' ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <button type="button" class="btn btn-primary mt-4"
                                    id="iaEditAdminBtn">Edit Admin Details</button>
                        </div>

                        <!-- Admin edit form -->
                        <form class="onboard-form" id="iaAdminEditForm"
                              method="post" action="institution-admin-controller.php"
                              style="display: none;">

                            <input type="hidden" name="action" value="admin_update">

                            <div class="form-group">
                                <label for="iaEditAdminNameDisabled">Full Name</label>
                                <input type="text" id="iaEditAdminNameDisabled" disabled>
                                <div class="readonly-note">Name cannot be changed here.</div>
                            </div>

                            <div class="form-group">
                                <label for="iaEditAdminNicDisabled">NIC / Passport No.</label>
                                <input type="text" id="iaEditAdminNicDisabled" disabled>
                                <div class="readonly-note">NIC cannot be changed here.</div>
                            </div>

                            <div class="form-group">
                                <label for="iaEditAdminEmail">Email</label>
                                <input type="email" id="iaEditAdminEmail" name="email" required>
                            </div>

                            <div class="form-group">
                                <label for="iaEditAdminPhone">Phone</label>
                                <input type="text" id="iaEditAdminPhone"
                                       name="phone" maxlength="10">
                            </div>

                            <div class="action-buttons">
                                <button type="submit" class="btn btn-primary">Save</button>
                                <button type="button" class="btn-reset"
                                        id="iaCancelAdminBtn">Cancel</button>
                            </div>
                        </form>
                    </div>
                </div>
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
                                <span class="settings-form-message"
                                      id="settingsProfileMessage"></span>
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