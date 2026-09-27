<?php
require_once dirname(__DIR__) . '/config.php';
$activePage = 'notifications';
$pageTitle = 'Notifications';
?>

<!DOCTYPE html>
<html lang="en" data-base-url="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | SAMS</title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/layout.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/notifications/notifications.css">
    <script src="<?= BASE_URL ?>/assets/js/sams.js" defer></script>
    <script src="<?= BASE_URL ?>/assets/js/layout.js" defer></script>
    <script src="<?= BASE_URL ?>/notifications/notifications.js" defer></script>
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
                <div class="container container-narrow">
                    
                    <!-- Page Header -->
                    <div class="page-header">
                        <div>
                            <h1>Notifications</h1>
                            <p class="text-muted">Stay updated about your admission applications and important changes.</p>
                        </div>
                        <button class="btn btn-outline" id="btnMarkAllRead" onclick="markAllAsRead()">
                            <svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="2" fill="none" style="margin-right: 6px;"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            Mark all as read
                        </button>
                    </div>

                    <!-- Summary Cards -->
                    <div class="summary-grid">
                        <div class="summary-card">
                            <div class="summary-title">Total Notifications</div>
                            <div class="summary-value" id="count-total">0</div>
                        </div>
                        <div class="summary-card">
                            <div class="summary-title">Unread</div>
                            <div class="summary-value text-primary" id="count-unread">0</div>
                        </div>
                        <div class="summary-card">
                            <div class="summary-title">Application Updates</div>
                            <div class="summary-value" id="count-updates">0</div>
                        </div>
                    </div>

                    <!-- Filters -->
                    <div class="filter-bar">
                        <div class="filter-group">
                            <label for="filterStatus">Status:</label>
                            <select id="filterStatus" onchange="applyFilters()">
                                <option value="All">All</option>
                                <option value="Unread">Unread</option>
                                <option value="Read">Read</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="filterType">Type:</label>
                            <select id="filterType" onchange="applyFilters()">
                                <option value="All">All Types</option>
                                <option value="Application">Application</option>
                                <option value="Document Verification">Document Verification</option>
                                <option value="Interview">Interview</option>
                                <option value="Result">Result</option>
                                <option value="Enrollment">Enrollment</option>
                                <option value="Appeal">Appeal</option>
                                <option value="General">General</option>
                            </select>
                        </div>
                    </div>

                    <!-- Notifications List -->
                    <div id="notificationList" class="notification-list">
                        <div class="loading-state">Loading your notifications...</div>
                    </div>

                </div>
            </main>
        </div>
    </div>

</body>
</html>