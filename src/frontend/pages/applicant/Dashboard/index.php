<?php
require_once dirname(__DIR__) . '/config.php';
$activePage = 'dashboard';
?>

<!DOCTYPE html>
<html lang="en" data-base-url="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Applicant Dashboard | SAMS</title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/layout.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/Dashboard/dashboard.css">
    <script src="<?= BASE_URL ?>/assets/js/sams.js" defer></script>
    <script src="<?= BASE_URL ?>/assets/js/layout.js" defer></script>
    <script src="<?= BASE_URL ?>/Dashboard/dashboard.js" defer></script>
</head>
<body>

    <div class="app-layout">
        <!-- Shared Applicant Sidebar -->
        <?php require ROOT_PATH . '/shared/sidebar.php'; ?>

        <!-- Main Content Wrapper -->
        <div class="main-wrapper">
            
            <!-- Top Header -->
            <header class="topbar">
                <div class="topbar-left">
                    <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle Menu">
                        <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
                    </button>
                </div>
                <div class="topbar-right">
                    <button class="icon-btn" aria-label="Notifications">
                        <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                    </button>
                    <div class="profile-menu">
                        <button class="profile-btn" id="profileBtn" aria-expanded="false">
                            <span class="profile-avatar">
                                <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2" fill="none"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            </span>
                            <span class="profile-name" id="ui-applicant-name">Applicant</span>
                            <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2" fill="none"><polyline points="6 9 12 15 18 9"></polyline></svg>
                        </button>
                        <div class="dropdown-menu" id="profileDropdown">
                            <a href="<?= BASE_URL ?>/profile/" class="dropdown-item">My Profile</a>
                            <a href="/logout" class="dropdown-item text-danger">Logout</a>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Dashboard Content -->
            <main class="content-area">
                <div class="container">
                    
                    <!-- Page Header -->
                    <div class="page-header">
                        <div>
                            <h1 id="ui-greeting">Good morning.</h1>
                            <p class="text-muted">Manage your children's admission applications from one place.</p>
                        </div>
                        <a href="<?= BASE_URL ?>/create-application/" class="btn btn-primary">
                            <svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="2" fill="none" style="margin-right: 6px;"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            Start New Application
                        </a>
                    </div>

                    <div class="dashboard-grid">
                        
                        <!-- Left Column (Primary Actions & Status) -->
                        <div class="grid-left">
                            
                            <!-- Action Required -->
                            <section class="dashboard-section" id="section-action-required">
                                <h2>Action Required</h2>
                                <div id="ui-actions-container">
                                    <div class="loading-pulse card">Loading actions...</div>
                                </div>
                            </section>

                            <!-- Your Applications -->
                            <section class="dashboard-section">
                                <h2>Your Applications</h2>
                                <div id="ui-applications-container" class="applications-list">
                                    <div class="loading-pulse card">Loading applications...</div>
                                </div>
                            </section>

                            <!-- Application Progress (Visible if a draft exists) -->
                            <section class="dashboard-section" id="section-progress" style="display: none;">
                                <h2>Application Progress</h2>
                                <div class="card progress-card" id="ui-progress-container">
                                    <!-- Dynamic Progress Steps -->
                                </div>
                            </section>

                        </div>

                        <!-- Right Column (Secondary Info) -->
                        <div class="grid-right">
                            
                            <!-- Recent Notifications -->
                            <section class="dashboard-section">
                                <h2>Recent Notifications</h2>
                                <div class="card p-0" id="ui-notifications-container">
                                    <div class="p-md text-muted">Loading notifications...</div>
                                </div>
                            </section>

                            <!-- My Children -->
                            <section class="dashboard-section">
                                <h2>My Children</h2>
                                <div class="card p-0" id="ui-children-container">
                                    <div class="p-md text-muted">Loading children...</div>
                                </div>
                            </section>

                            <!-- Quick Actions -->
                            <section class="dashboard-section">
                                <h2>Quick Actions</h2>
                                <div class="card quick-actions-card">
                                    <a href="<?= BASE_URL ?>/create-application/" class="quick-action-btn">
                                        <svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="2" fill="none"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                                        Start Application
                                    </a>
                                    <a href="<?= BASE_URL ?>/children/" class="quick-action-btn">
                                        <svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="2" fill="none"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
                                        Add Child
                                    </a>
                                    <a href="<?= BASE_URL ?>/Applications/" class="quick-action-btn">
                                        <svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="2" fill="none"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path></svg>
                                        View Applications
                                    </a>
                                </div>
                            </section>

                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

</body>
</html>