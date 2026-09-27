<?php
require_once dirname(__DIR__) . '/config.php';
$activePage = 'applications';
$pageTitle = 'My Applications';
?>

<!DOCTYPE html>
<html lang="en" data-base-url="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Applications | SAMS</title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/layout.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/Applications/application.css">
    <script src="<?= BASE_URL ?>/assets/js/sams.js" defer></script>
    <script src="<?= BASE_URL ?>/assets/js/layout.js" defer></script>
    <script src="<?= BASE_URL ?>/Applications/application.js" defer></script>
</head>
<body>

    <div class="app-layout">
        <!-- Shared Applicant Sidebar -->
        <?php require ROOT_PATH . '/shared/sidebar.php'; ?>

        <!-- Main Content Wrapper -->
        <div class="main-wrapper">
            <!-- Shared Topbar -->
            <?php require ROOT_PATH . '/shared/topbar.php'; ?>

            <main class="content-area">
                <div class="container">
                    
                    <!-- Page Header -->
                    <div class="page-header">
                        <div>
                            <h1>My Applications</h1>
                            <p class="text-muted">View, track, and manage your child admission applications.</p>
                        </div>
                        <a href="<?= BASE_URL ?>/create-application/" class="btn btn-primary">
                            <svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="2" fill="none" style="margin-right: 6px;"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            New Application
                        </a>
                    </div>

                    <!-- Summary Cards -->
                    <div class="summary-grid">
                        <div class="summary-card">
                            <div class="summary-title">Total Applications</div>
                            <div class="summary-value" id="count-total">0</div>
                        </div>
                        <div class="summary-card">
                            <div class="summary-title">Draft</div>
                            <div class="summary-value" id="count-draft">0</div>
                        </div>
                        <div class="summary-card">
                            <div class="summary-title">Submitted</div>
                            <div class="summary-value" id="count-submitted">0</div>
                        </div>
                        <div class="summary-card">
                            <div class="summary-title">Under Review</div>
                            <div class="summary-value" id="count-review">0</div>
                        </div>
                        <div class="summary-card">
                            <div class="summary-title">Completed</div>
                            <div class="summary-value" id="count-completed">0</div>
                        </div>
                    </div>

                    <!-- Filter Tabs -->
                    <div class="filter-tabs" id="filterTabs">
                        <button class="filter-tab active" data-filter="All">All Applications</button>
                        <button class="filter-tab" data-filter="Draft">Drafts</button>
                        <button class="filter-tab" data-filter="Active">Active Processing</button>
                        <button class="filter-tab" data-filter="Completed">Completed</button>
                    </div>

                    <!-- Application List Container -->
                    <div id="applicationList" class="application-list">
                        <!-- Content injected via JavaScript -->
                        <div class="loading-state">Loading your applications...</div>
                    </div>

                </div>
            </main>
        </div>
    </div>

</body>
</html>