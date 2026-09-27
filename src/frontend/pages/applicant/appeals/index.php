<?php
require_once dirname(__DIR__) . '/config.php';
$activePage = 'appeals';
$pageTitle = 'Appeals';
?>

<!DOCTYPE html>
<html lang="en" data-base-url="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appeals | SAMS</title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/layout.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/appeals/appeal.css">
    <script src="<?= BASE_URL ?>/assets/js/sams.js" defer></script>
    <script src="<?= BASE_URL ?>/assets/js/layout.js" defer></script>
    <script src="<?= BASE_URL ?>/appeals/appeal.js" defer></script>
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
                <div class="container container-medium">
                    
                    <!-- Page Header -->
                    <div class="page-header">
                        <div>
                            <h1>Appeals</h1>
                            <p class="text-muted">Review your submitted appeals or request a reconsideration of an admission result.</p>
                        </div>
                        <button class="btn btn-primary" id="btnShowForm" onclick="showFormView()">
                            <svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="2" fill="none" style="margin-right: 6px;"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            Submit New Appeal
                        </button>
                    </div>

                    <div id="uiAlert" class="alert" style="display: none;"></div>

                    <!-- VIEW: APPEALS LIST -->
                    <div id="viewAppealsList">
                        <!-- Summary Cards -->
                        <div class="summary-grid">
                            <div class="summary-card">
                                <div class="summary-title">Total Appeals</div>
                                <div class="summary-value" id="countTotal">0</div>
                            </div>
                            <div class="summary-card">
                                <div class="summary-title">Pending</div>
                                <div class="summary-value" id="countPending">0</div>
                            </div>
                            <div class="summary-card">
                                <div class="summary-title">Under Review</div>
                                <div class="summary-value" id="countReview">0</div>
                            </div>
                            <div class="summary-card">
                                <div class="summary-title">Resolved</div>
                                <div class="summary-value" id="countResolved">0</div>
                            </div>
                        </div>

                        <!-- Appeals Container -->
                        <div id="appealsContainer" class="appeals-list">
                            <div class="loading-state">Loading your appeals...</div>
                        </div>
                    </div>

                    <!-- VIEW: SUBMIT NEW APPEAL FORM -->
                    <div id="viewNewAppeal" style="display: none;">
                        <div class="form-layout">
                            
                            <div class="card form-card">
                                <h3>Submit a New Appeal</h3>
                                
                                <form id="newAppealForm" onsubmit="openConfirmationModal(event)">
                                    
                                    <div class="form-group">
                                        <label for="inputListId">Admission List <span class="required">*</span></label>
                                        <select id="inputListId" name="list_id" required>
                                            <option value="">Loading eligible lists...</option>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="inputType">Appeal Type <span class="required">*</span></label>
                                        <select id="inputType" name="type" required>
                                            <option value="">Select type...</option>
                                            <option value="Ranking">Ranking Reconsideration</option>
                                            <option value="Information">Incorrect Information Correction</option>
                                            <option value="Other">Other</option>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="inputReason">Why are you submitting this appeal? <span class="required">*</span></label>
                                        <textarea id="inputReason" name="body" rows="6" placeholder="Explain clearly why you believe your admission result should be reconsidered." required></textarea>
                                        <div class="character-counter text-muted">Please provide sufficient detail.</div>
                                    </div>

                                    <div class="form-actions">
                                        <button type="button" class="btn btn-outline" onclick="showListView()">Cancel</button>
                                        <button type="submit" class="btn btn-primary">Review & Submit</button>
                                    </div>
                                </form>
                            </div>

                            <div class="info-panel">
                                <div class="card bg-light">
                                    <h4>Before submitting</h4>
                                    <ul class="info-list">
                                        <li>Make sure you have selected the correct admission list from your eligible results.</li>
                                        <li>Clearly explain the reason for your appeal using factual details.</li>
                                        <li>Review your information carefully before submitting.</li>
                                        <li>Once submitted, your appeal will be reviewed by the relevant admission authorities.</li>
                                    </ul>
                                </div>
                            </div>

                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>

    <!-- MODAL: CONFIRMATION -->
    <div class="modal-overlay" id="confirmModal" aria-hidden="true">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Submit Appeal?</h2>
                <button class="modal-close" onclick="closeConfirmationModal()" aria-label="Close">
                    <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <div class="modal-body">
                <p>Please confirm that the information you provided is correct. Your appeal will be locked for review once submitted.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeConfirmationModal()">Go Back</button>
                <button type="button" class="btn btn-primary" id="btnConfirmSubmit" onclick="executeAppealSubmission()">Confirm Submission</button>
            </div>
        </div>
    </div>

    <!-- MODAL: VIEW DETAILS -->
    <div class="modal-overlay" id="detailsModal" aria-hidden="true">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h2>Appeal Details</h2>
                <button class="modal-close" onclick="closeDetailsModal()" aria-label="Close">
                    <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <div class="modal-body">
                
                <div class="details-grid">
                    <div class="detail-group">
                        <span class="detail-label">Appeal ID</span>
                        <span class="detail-value" id="detailId"></span>
                    </div>
                    <div class="detail-group">
                        <span class="detail-label">Status</span>
                        <span class="detail-value" id="detailStatus"></span>
                    </div>
                    <div class="detail-group">
                        <span class="detail-label">Admission List</span>
                        <span class="detail-value" id="detailList"></span>
                    </div>
                    <div class="detail-group">
                        <span class="detail-label">Appeal Type</span>
                        <span class="detail-value" id="detailType"></span>
                    </div>
                </div>

                <div class="detail-group" style="margin-top: 1.5rem;">
                    <span class="detail-label">Reason for Appeal</span>
                    <div class="detail-box" id="detailBody"></div>
                </div>

                <!-- Simple Status Timeline -->
                <div class="timeline" id="detailTimeline">
                    <!-- Populated via JS -->
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeDetailsModal()">Close</button>
            </div>
        </div>
    </div>

</body>
</html>