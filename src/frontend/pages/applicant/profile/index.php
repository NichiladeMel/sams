<?php
require_once dirname(__DIR__) . '/config.php';
$activePage = 'profile';
$pageTitle = 'My Profile';
?>

<!DOCTYPE html>
<html lang="en" data-base-url="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | SAMS</title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/layout.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/profile/profile.css">
    <script src="<?= BASE_URL ?>/assets/js/sams.js" defer></script>
    <script src="<?= BASE_URL ?>/assets/js/layout.js" defer></script>
    <script src="<?= BASE_URL ?>/profile/profile.js" defer></script>
</head>
<body>

    <div class="app-layout">
        <!-- Shared Applicant Sidebar -->
        <?php require ROOT_PATH . '/shared/sidebar.php'; ?>

        <!-- Main Content Area -->
        <div class="main-wrapper">
            <!-- Shared Topbar -->
            <?php require ROOT_PATH . '/shared/topbar.php'; ?>

            <main class="content-area">
                <div class="container container-medium gap-sm">
                    
                    <!-- Page Header -->
                    <div class="page-header">
                        <div>
                            <h1>My Profile</h1>
                            <p class="text-muted">Manage your personal information and account settings.</p>
                        </div>
                    </div>

                    <!-- Profile Summary Card -->
                    <div class="card summary-card">
                        <div class="summary-avatar" id="ui-avatar">A</div>
                        <div class="summary-details">
                            <h2 id="ui-summary-name">Loading...</h2>
                            <p class="text-muted" id="ui-summary-email">Please wait</p>
                            <div class="status-indicator">
                                <span class="status-dot" id="ui-status-dot"></span>
                                <span id="ui-summary-status">Loading Status</span>
                            </div>
                        </div>
                        <div class="summary-actions">
                            <button class="btn btn-outline" onclick="enableEditMode()">Edit Profile</button>
                        </div>
                    </div>

                    <div class="profile-grid">
                        
                        <!-- Left Column: Personal Information -->
                        <div class="grid-left">
                            <div class="card">
                                <h3>Personal Information</h3>
                                
                                <!-- Success/Error Alert Box -->
                                <div id="profileAlert" class="alert" style="display: none;"></div>

                                <!-- VIEW MODE -->
                                <div id="profileView">
                                    <div class="info-group">
                                        <div class="info-label">Full Name</div>
                                        <div class="info-value" id="ui-view-name">-</div>
                                    </div>
                                    <div class="info-group">
                                        <div class="info-label">NIC (National Identity Card)</div>
                                        <div class="info-value" id="ui-view-nic">-</div>
                                    </div>
                                    <div class="info-group">
                                        <div class="info-label">Phone Number</div>
                                        <div class="info-value" id="ui-view-phone">-</div>
                                    </div>
                                    <div class="info-group">
                                        <div class="info-label">Email Address</div>
                                        <div class="info-value" id="ui-view-email">-</div>
                                    </div>
                                    <div class="info-group">
                                        <div class="info-label">Address</div>
                                        <div class="info-value" id="ui-view-address">-</div>
                                    </div>
                                </div>

                                <!-- EDIT MODE (Hidden by default) -->
                                <form id="profileForm" style="display: none;" onsubmit="handleProfileUpdate(event)">
                                    <div class="form-group">
                                        <label for="inputName">Full Name</label>
                                        <input type="text" id="inputName" name="full_name" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="inputNic">NIC <span class="text-muted">(Identity information cannot be changed)</span></label>
                                        <input type="text" id="inputNic" name="nic" readonly class="input-readonly">
                                    </div>
                                    <div class="form-group">
                                        <label for="inputPhone">Phone Number</label>
                                        <input type="text" id="inputPhone" name="phone" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="inputEmail">Email Address</label>
                                        <input type="email" id="inputEmail" name="email" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="inputAddress">Address</label>
                                        <textarea id="inputAddress" name="address" rows="3" required></textarea>
                                    </div>
                                    <div class="form-actions">
                                        <button type="button" class="btn btn-outline" onclick="cancelEditMode()">Cancel</button>
                                        <button type="submit" class="btn btn-primary" id="btnSaveProfile">Save Changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Right Column: Account Info & Security -->
                        <div class="grid-right">
                            
                            <!-- Account Information -->
                            <div class="card">
                                <h3>Account Information</h3>
                                <div class="info-group">
                                    <div class="info-label">Account Status</div>
                                    <div class="info-value" id="ui-view-status">-</div>
                                </div>
                                <div class="info-group">
                                    <div class="info-label">Account Created</div>
                                    <div class="info-value" id="ui-view-created">-</div>
                                </div>
                                <div class="info-group">
                                    <div class="info-label">Last Updated</div>
                                    <div class="info-value" id="ui-view-updated">-</div>
                                </div>
                            </div>

                            <!-- Security / Password -->
                            <div class="card">
                                <h3>Security</h3>
                                
                                <div id="passwordView">
                                    <div class="info-group">
                                        <div class="info-label">Password</div>
                                        <div class="info-value">••••••••••••</div>
                                    </div>
                                    <button class="btn btn-outline" onclick="enablePasswordMode()">Change Password</button>
                                </div>

                                <form id="passwordForm" style="display: none;" onsubmit="handlePasswordChange(event)">
                                    <div id="passwordAlert" class="alert" style="display: none;"></div>
                                    
                                    <div class="form-group">
                                        <label for="currentPassword">Current Password</label>
                                        <input type="password" id="currentPassword" name="current_password" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="newPassword">New Password</label>
                                        <input type="password" id="newPassword" name="new_password" required minlength="8">
                                    </div>
                                    <div class="form-group">
                                        <label for="confirmPassword">Confirm New Password</label>
                                        <input type="password" id="confirmPassword" name="confirm_password" required minlength="8">
                                    </div>
                                    <div class="form-actions">
                                        <button type="button" class="btn btn-outline" onclick="cancelPasswordMode()">Cancel</button>
                                        <button type="submit" class="btn btn-primary" id="btnSavePassword">Change Password</button>
                                    </div>
                                </form>
                            </div>
                        </div>

                    </div>
                </div>
            </main>
        </div>
    </div>

</body>
</html>