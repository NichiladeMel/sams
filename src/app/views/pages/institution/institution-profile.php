<?php
declare(strict_types=1);

$institutionFields = [
    ['Institution Name', 'iaViewInstName', null],
    ['Email', 'iaViewInstEmail', 'iaErrIconEmail'],
    ['Address', 'iaViewInstAddress', 'iaErrIconAddress'],
    ['Phone', 'iaViewInstPhone', 'iaErrIconPhone'],
    ['Total Seats', 'iaViewInstSeats', null],
    [
        'Armed Forces Seats',
        'iaViewInstArmedForces',
        'iaErrIconArmedForces',
    ],
];

$adminFields = [
    ['Full Name', 'iaViewAdminName', null],
    ['NIC / Passport No.', 'iaViewAdminNic', 'iaErrIconAdminNic'],
    ['Email', 'iaViewAdminEmail', 'iaErrIconAdminEmail'],
    ['Phone', 'iaViewAdminPhone', 'iaErrIconAdminPhone'],
];
?>

<main class="content">
    <div class="page-head">
        <h1>Institution Profile</h1>
        <p>
            View your institution's details and your admin account information.
        </p>
    </div>

    <div
        id="iaProfileAlertWrap"
        role="status"
        aria-live="polite">
    </div>

    <div class="panel">
        <!-- Profile tabs -->
        <div class="ia-tab-bar" id="iaProfileTabBar">
            <button
                type="button"
                class="ia-tab-btn active"
                data-tab="institution"
                id="iaTabBtnInstitution">
                Institution Information
                <span
                    class="ia-tab-warn-dot"
                    id="iaInstWarnDot">
                </span>
            </button>

            <button
                type="button"
                class="ia-tab-btn"
                data-tab="admin"
                id="iaTabBtnAdmin">
                Institution Admin Details
                <span
                    class="ia-tab-warn-dot"
                    id="iaAdminWarnDot">
                </span>
            </button>
        </div>

        <!-- Institution information -->
        <div
            class="ia-tab-panel active"
            id="iaTabPanelInstitution">

            <div id="iaInstViewMode">
                <div class="ia-section-title">
                    Institution Details
                </div>

                <div class="ia-view-grid" id="iaInstViewGrid">
                    <?php foreach (
                        $institutionFields as [$label, $valueId, $errorId]
                    ): ?>
                        <div class="ia-view-field">
                            <span class="ia-view-label">
                                <?= e($label) ?>

                                <?php if ($errorId !== null): ?>
                                    <svg
                                        class="ia-field-error-icon"
                                        id="<?= e($errorId) ?>"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        role="img"
                                        aria-label="Missing information">
                                        <circle
                                            cx="12"
                                            cy="12"
                                            r="10">
                                        </circle>
                                        <path d="M12 8v4M12 16h.01"></path>
                                    </svg>
                                <?php endif; ?>
                            </span>

                            <span
                                class="ia-view-value"
                                id="<?= e($valueId) ?>">
                                <?= $valueId === 'iaViewInstName'
                                    ? 'Loading…'
                                    : '—' ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <button
                    type="button"
                    class="btn btn-primary mt-4"
                    id="iaEditInstBtn"
                    >
                    Edit Institution Details
                </button>
            </div>

            <!-- Enabled when the institution update API is connected. -->
            <form
                class="onboard-form"
                id="iaInstEditForm"
                method="post"
                action="/api/institution/profile"
                style="display: none; max-width: 520px;">

                <div class="form-group">
                    <label for="iaEditInstName">
                        Institution Name
                    </label>
                    <input
                        type="text"
                        id="iaEditInstName"
                        name="name"
                        maxlength="150"
                        required>
                </div>

                <div class="form-group">
                    <label for="iaEditInstEmail">Email</label>
                    <input
                        type="email"
                        id="iaEditInstEmail"
                        name="email"
                        maxlength="150">
                </div>

                <div class="form-group">
                    <label for="iaEditInstAddress">Address</label>
                    <textarea
                        id="iaEditInstAddress"
                        name="address"
                        rows="3"
                        maxlength="255"></textarea>
                </div>

                <div class="form-group">
                    <label for="iaEditInstPhone">Phone</label>
                    <input
                        type="tel"
                        id="iaEditInstPhone"
                        name="phone"
                        maxlength="10">
                </div>

                <div class="form-group">
                    <label for="iaEditInstSeats">
                        Total Seats
                    </label>
                    <input
                        type="number"
                        id="iaEditInstSeats"
                        name="total_seats"
                        min="0"
                        step="1">
                </div>

                <div class="form-group">
                    <label for="iaEditInstArmedForces">
                        Armed Forces Seats
                    </label>
                    <input
                        type="number"
                        id="iaEditInstArmedForces"
                        name="armed_forces_seats"
                        min="0"
                        step="1">
                </div>

                <div class="action-buttons">
                    <button
                        type="submit"
                        class="btn btn-primary"
                        >
                        Save Changes
                    </button>

                    <button
                        type="button"
                        class="btn-reset"
                        id="iaCancelInstBtn">
                        Cancel
                    </button>
                </div>
            </form>
        </div>

        <!-- Admin account information -->
        <div
            class="ia-tab-panel"
            id="iaTabPanelAdmin">

            <div id="iaAdminViewMode">
                <div class="ia-section-title">
                    Institution Admin Account
                </div>

                <div class="ia-view-grid" id="iaAdminViewGrid">
                    <?php foreach (
                        $adminFields as [$label, $valueId, $errorId]
                    ): ?>
                        <div class="ia-view-field">
                            <span class="ia-view-label">
                                <?= e($label) ?>

                                <?php if ($errorId !== null): ?>
                                    <svg
                                        class="ia-field-error-icon"
                                        id="<?= e($errorId) ?>"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        role="img"
                                        aria-label="Missing information">
                                        <circle
                                            cx="12"
                                            cy="12"
                                            r="10">
                                        </circle>
                                        <path d="M12 8v4M12 16h.01"></path>
                                    </svg>
                                <?php endif; ?>
                            </span>

                            <span
                                class="ia-view-value"
                                id="<?= e($valueId) ?>">
                                <?= $valueId === 'iaViewAdminName'
                                    ? 'Loading…'
                                    : '—' ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <button
                    type="button"
                    class="btn btn-primary mt-4"
                    id="iaEditAdminBtn"
                    >
                    Edit Admin Details
                </button>
            </div>

            <!-- Enabled when admin editing is connected. -->
            <form
                class="onboard-form"
                id="iaAdminEditForm"
                method="post"
                action="/api/auth/update-profile"
                style="display: none;">

                <div class="form-group">
                    <label for="iaEditAdminNameDisabled">
                        Full Name
                    </label>
                    <input
                        type="text"
                        id="iaEditAdminNameDisabled"
                        disabled>
                    <div class="readonly-note">
                        Name cannot be changed here.
                    </div>
                </div>

                <div class="form-group">
                    <label for="iaEditAdminNicDisabled">
                        NIC / Passport No.
                    </label>
                    <input
                        type="text"
                        id="iaEditAdminNicDisabled"
                        disabled>
                    <div class="readonly-note">
                        NIC cannot be changed here.
                    </div>
                </div>

                <div class="form-group">
                    <label for="iaEditAdminEmail">Email</label>
                    <input
                        type="email"
                        id="iaEditAdminEmail"
                        name="email"
                        maxlength="150"
                        required>
                </div>

                <div class="form-group">
                    <label for="iaEditAdminPhone">Phone</label>
                    <input
                        type="tel"
                        id="iaEditAdminPhone"
                        name="phone"
                        maxlength="10">
                </div>

                <div class="action-buttons">
                    <button
                        type="submit"
                        class="btn btn-primary"
                        >
                        Save Changes
                    </button>

                    <button
                        type="button"
                        class="btn-reset"
                        id="iaCancelAdminBtn">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>