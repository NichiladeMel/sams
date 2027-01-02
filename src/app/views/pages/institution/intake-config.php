<?php
declare(strict_types=1);

$pageTitle = 'Intake Config | SAMS';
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

      

        <div class="main">


            <!-- Page content -->
                    <main class="content">
                        <div class="page-head">
                            <h1>Intake Configuration</h1>
                            <p>Configure your institution’s seat capacity.</p>
                        </div>

                        <form class="panel" id="iaSeatsForm">
                            <div class="panel-header">
                                <h2 class="panel-title">Seat Capacity</h2>
                            </div>

                            <p
                                id="iaSeatsAlert"
                                role="status"
                                aria-live="polite"
                            >Loading seat capacity…</p>

                            <fieldset
                                id="iaSeatsFields"
                                disabled
                                style="border: 0; padding: 0; margin: 0; min-width: 0;"
                            >
                                <div class="quota-grid">
                                    <div class="quota-card">
                                        <label
                                            class="quota-card-label"
                                            for="iaTotalSeats"
                                        >
                                            Total Seats
                                        </label>

                                        <div class="quota-card-input-row">
                                            <input
                                                type="number"
                                                name="total_seats"
                                                id="iaTotalSeats"
                                                class="quota-input"
                                                min="0"
                                                max="2147483647"
                                                step="1"
                                                required
                                            >

                                            <span class="quota-unit">seats</span>
                                        </div>

                                        <p>Includes Armed Forces seats.</p>
                                    </div>

                                    <div class="quota-card">
                                        <span class="quota-card-label">
                                            Armed Forces Seats
                                        </span>

                                        <p id="iaIntakeArmedForcesSeats">—</p>
                                        <p>Managed in Institution Profile.</p>
                                    </div>
                                </div>

                                <button
                                    type="submit"
                                    class="btn btn-primary mt-4"
                                    id="iaSeatsSaveBtn"
                                >
                                    Update Seats
                                </button>
                            </fieldset>
                        </form>

                        <form class="panel" id="iaQuotasForm" style="margin-top: 24px;">
                                        <div class="panel-header">
                                            <h2 class="panel-title">Religious Quotas</h2>
                                        </div>

                                        <p id="iaQuotasAlert" role="status">Loading religious quotas…</p>

                                        <fieldset id="iaQuotaFields" disabled
                                                style="border: 0; padding: 0; margin: 0; min-width: 0;">
                                            <div class="quota-grid">
                                                <?php foreach ([
                                                    'B' => 'Buddhist',
                                                    'C' => 'Christian / Roman Catholic',
                                                    'M' => 'Islam',
                                                    'H' => 'Hinduism',
                                                    'O' => 'Others',
                                                ] as $code => $label): ?>
                                                    <div class="quota-card">
                                                        <label class="quota-card-label" for="iaQuota<?= $code ?>">
                                                            <?= $label ?>
                                                        </label>
                                                        <div class="quota-card-input-row">
                                                            <input class="quota-input"
                                                                id="iaQuota<?= $code ?>"
                                                                name="<?= $code ?>"
                                                                type="number" min="0" max="100"
                                                                step="0.01" required>
                                                            <span class="quota-unit">%</span>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>

                                            <p class="mt-4">Total: <output id="iaQuotaTotal">0.00%</output></p>
                                            <button type="submit" class="btn btn-primary mt-4">
                                                Update Quotas
                                            </button>

                                            <button type="button" class="btn btn-primary mt-4"
                                               id="iaClearQuotasBtn" disabled>
                                               Clear Quotas
                                            </button>
                                        </fieldset>
                                    </form>

                        <div class="panel" id="iaDistanceFieldsPanel" style="margin-top: 24px;">
                            <div class="panel-header">
                                <h2 class="panel-title">Distance Field Settings</h2>
                            </div>

                            <p id="iaDistanceFieldsAlert" role="status">Loading distance fields…</p>

                            <p>
                                For each distance field on this round's application form, choose whether
                                boards may only use the map as an optional aid (writer still types the
                                final value), or whether the map is the only way to set the value
                                (read-only once pinned).
                            </p>

                            <div id="iaDistanceFieldsList"></div>
                        </div>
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