<?php
require_once dirname(__DIR__, 2) . '/config.php';
?>

<!DOCTYPE html>
<html lang="en" data-base-url="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Application | SAMS</title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/Applications/view-application/view-application.css">
    <script src="<?= BASE_URL ?>/assets/js/sams.js" defer></script>
    <script src="<?= BASE_URL ?>/Applications/view-application/view-application.js" defer></script>
</head>
<body>

    <!-- Lightweight Page Header (No Dashboard Navigation) -->
    <header class="simple-header no-print">
        <div class="header-container">
            <div class="brand">
                <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none">
                    <path d="M12 3L2 8l10 5 10-5-10-5z" />
                    <path d="M2 13l10 5 10-5" />
                    <path d="M2 18l10 5 10-5" />
                </svg>
                <span>SAMS</span>
            </div>
            <!-- Assuming your applications list is at ../applications.html or similar -->
            <a href="<?= BASE_URL ?>/Applications/" class="btn btn-outline">Back to Applications</a>
        </div>
    </header>

    <!-- Main Content Area -->
    <main class="page-content">
        
        <!-- Loading and Error States -->
        <div id="uiLoading" class="state-container">
            <p>Loading application details...</p>
        </div>
        
        <div id="uiError" class="state-container" style="display: none;">
            <h2 class="text-danger">Error</h2>
            <p id="uiErrorMessage">Application not found.</p>
            <a href="<?= BASE_URL ?>/Applications/" class="btn btn-primary" style="margin-top: 1rem;">Return to My Applications</a>
        </div>

        <!-- Official Application Document Container -->
        <div id="uiDocument" class="document-container" style="display: none;">
            
            <div class="document-header">
                <div>
                    <h1 class="document-title">Application Details</h1>
                    <p class="document-subtitle">Official Submission Record</p>
                </div>
                <button class="btn btn-outline no-print" onclick="window.print()">
                    <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2" fill="none" style="margin-right: 6px;"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                    Print Application
                </button>
            </div>

            <!-- 1. Application Summary -->
            <section class="doc-section bg-light">
                <div class="summary-grid">
                    <div class="info-group">
                        <span class="info-label">Application ID</span>
                        <span class="info-value" id="valAppId">-</span>
                    </div>
                    <div class="info-group">
                        <span class="info-label">Admission Round</span>
                        <span class="info-value" id="valRound">-</span>
                    </div>
                    <div class="info-group">
                        <span class="info-label">Submitted Date</span>
                        <span class="info-value" id="valSubmitted">-</span>
                    </div>
                    <div class="info-group">
                        <span class="info-label">Status</span>
                        <span class="badge" id="valStatus">-</span>
                    </div>
                </div>
            </section>

            <!-- 2. Child Information -->
            <section class="doc-section">
                <h2 class="section-title">Child Information</h2>
                <div class="detail-grid">
                    <div class="info-group">
                        <span class="info-label">First Name</span>
                        <span class="info-value" id="valFirstName">-</span>
                    </div>
                    <div class="info-group">
                        <span class="info-label">Last Name</span>
                        <span class="info-value" id="valLastName">-</span>
                    </div>
                    <div class="info-group">
                        <span class="info-label">Date of Birth</span>
                        <span class="info-value" id="valDob">-</span>
                    </div>
                    <div class="info-group">
                        <span class="info-label">Gender</span>
                        <span class="info-value" id="valGender">-</span>
                    </div>
                    <div class="info-group">
                        <span class="info-label">Religion</span>
                        <span class="info-value" id="valReligion">-</span>
                    </div>
                    <div class="info-group">
                        <span class="info-label">Birth Certificate Number</span>
                        <span class="info-value" id="valBcNum">-</span>
                    </div>
                </div>
            </section>

            <!-- 3. School Preferences -->
            <section class="doc-section">
                <h2 class="section-title">School Preferences</h2>
                <div id="listPreferences" class="list-container">
                    <!-- Populated by JavaScript -->
                </div>
            </section>

            <!-- 4. Application Categories -->
            <section class="doc-section">
                <h2 class="section-title">Selected Categories</h2>
                <div id="listCategories" class="tags-container">
                    <!-- Populated by JavaScript -->
                </div>
            </section>

            <!-- 5. Form Details (Data Responses) -->
            <section class="doc-section">
                <h2 class="section-title">Application Details</h2>
                <div id="listDetails" class="detail-grid">
                    <!-- Populated by JavaScript -->
                </div>
            </section>

            <!-- 6. Documents -->
            <section class="doc-section">
                <h2 class="section-title">Uploaded Documents</h2>
                <div id="listDocuments" class="document-list">
                    <!-- Populated by JavaScript -->
                </div>
            </section>

        </div>
    </main>

</body>
</html>