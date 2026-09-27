<?php
require_once dirname(__DIR__) . '/config.php';
$activePage = 'applications';
$pageTitle = 'Create New Application';
?>

<!DOCTYPE html>
<html lang="en" data-base-url="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Application | SAMS</title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/layout.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/create-application/create-application.css">
    <script src="<?= BASE_URL ?>/assets/js/sams.js" defer></script>
    <script src="<?= BASE_URL ?>/assets/js/layout.js" defer></script>
    <script src="<?= BASE_URL ?>/create-application/create-application.js" defer></script>
</head>
<body>

    <div class="app-layout">
        <!-- Shared Applicant Sidebar -->
        <?php require ROOT_PATH . '/shared/sidebar.php'; ?>

        <!-- Main Content -->
        <div class="main-wrapper">
            <!-- Shared Topbar -->
            <?php require ROOT_PATH . '/shared/topbar.php'; ?>

            <main class="content-area">
                <div class="container container-narrow">
                    
                    <!-- Header -->
                    <div class="page-header" id="mainHeader">
                        <h1>Create New Application</h1>
                        <p class="text-muted">Complete the steps below to submit an admission application for your child.</p>
                        <div class="round-badge" id="ui-round-name">Loading Active Round...</div>
                    </div>

                    <!-- Stepper -->
                    <div class="stepper-container" id="stepperContainer">
                        <div class="stepper">
                            <div class="step active" id="indicator-1"><div class="step-num">1</div><div class="step-text">Child</div></div>
                            <div class="step-line"></div>
                            <div class="step" id="indicator-2"><div class="step-num">2</div><div class="step-text">Schools</div></div>
                            <div class="step-line"></div>
                            <div class="step" id="indicator-3"><div class="step-num">3</div><div class="step-text">Categories</div></div>
                            <div class="step-line"></div>
                            <div class="step" id="indicator-4"><div class="step-num">4</div><div class="step-text">Details</div></div>
                            <div class="step-line"></div>
                            <div class="step" id="indicator-5"><div class="step-num">5</div><div class="step-text">Documents</div></div>
                            <div class="step-line"></div>
                            <div class="step" id="indicator-6"><div class="step-num">6</div><div class="step-text">Declaration</div></div>
                            <div class="step-line"></div>
                            <div class="step" id="indicator-7"><div class="step-num">7</div><div class="step-text">Review</div></div>
                        </div>
                    </div>

                    <!-- Global Alert Box -->
                    <div id="ui-alert" class="alert" style="display: none;"></div>

                    <!-- Form Container holding all steps -->
                    <form id="applicationForm" class="form-container" novalidate>
                        
                        <!-- STEP 1: Select Child -->
                        <div class="step-content active" id="step-1">
                            <h2>Select Child</h2>
                            <p class="text-muted mb-md">Choose the child you are applying for. Only one child can be selected per application.</p>
                            <div class="selection-grid" id="ui-children-list">
                                <div class="loading-state">Loading eligible children...</div>
                            </div>
                            <div class="step-actions">
                                <div></div> <!-- Empty div for flexbox alignment -->
                                <button type="button" class="btn btn-primary" onclick="nextStep(1)">Continue to Schools &rarr;</button>
                            </div>
                        </div>

                        <!-- STEP 2: Select Schools -->
                        <div class="step-content" id="step-2">
                            <h2>Select Schools</h2>
                            <p class="text-muted mb-md">Choose your preferred schools. You can select up to <span id="ui-max-prefs">3</span> preferences.</p>
                            <div class="selection-grid" id="ui-schools-list">
                                <div class="loading-state">Loading participating schools...</div>
                            </div>
                            <div class="step-actions">
                                <button type="button" class="btn btn-outline" onclick="prevStep(2)">&larr; Back</button>
                                <button type="button" class="btn btn-primary" onclick="nextStep(2)">Continue to Categories &rarr;</button>
                            </div>
                        </div>

                        <!-- STEP 3: Select Categories -->
                        <div class="step-content" id="step-3">
                            <h2>Select Categories</h2>
                            <p class="text-muted mb-md">Select the admission categories applicable to this application.</p>
                            <div class="selection-grid" id="ui-categories-list">
                                <div class="loading-state">Loading categories...</div>
                            </div>
                            <div class="step-actions">
                                <button type="button" class="btn btn-outline" onclick="prevStep(3)">&larr; Back</button>
                                <button type="button" class="btn btn-primary" onclick="nextStep(3)">Continue to Details &rarr;</button>
                            </div>
                        </div>

                        <!-- STEP 4: Application Details -->
                        <div class="step-content" id="step-4">
                            <h2>Application Details</h2>
                            <p class="text-muted mb-md">Provide the required information for this admission application.</p>
                            <div class="card p-lg" id="ui-details-form">
                                <div class="loading-state">Loading application form fields...</div>
                            </div>
                            <div class="step-actions">
                                <button type="button" class="btn btn-outline" onclick="prevStep(4)">&larr; Back</button>
                                <button type="button" class="btn btn-primary" onclick="nextStep(4)">Continue to Documents &rarr;</button>
                            </div>
                        </div>

                        <!-- STEP 5: Add Documents -->
                        <div class="step-content" id="step-5">
                            <h2>Add Documents</h2>
                            <p class="text-muted mb-md">Upload the required digital copies of your verification files (PDF, JPG, PNG).</p>
                            <div class="document-list" id="ui-documents-list">
                                <div class="loading-state">Loading document requirements...</div>
                            </div>
                            <div class="step-actions">
                                <button type="button" class="btn btn-outline" onclick="prevStep(5)">&larr; Back</button>
                                <button type="button" class="btn btn-primary" onclick="nextStep(5)">Continue to Declaration &rarr;</button>
                            </div>
                        </div>

                        <!-- STEP 6: Declarations -->
                        <div class="step-content" id="step-6">
                            <h2>Declaration</h2>
                            <p class="text-muted mb-md">Please read and accept the final declaration.</p>
                            <div class="card p-lg declaration-card">
                                <h3>Applicant Declaration</h3>
                                <p>I hereby declare that all the information provided in this application and the attached documents are true, accurate, and complete to the best of my knowledge.</p>
                                <p>I understand that any false or misleading information may result in the immediate cancellation of this application or enrollment.</p>
                                
                                <div class="checkbox-wrapper mt-md">
                                    <input type="checkbox" id="declarationConfirm">
                                    <label for="declarationConfirm">I confirm and agree to the above declaration.</label>
                                </div>
                            </div>
                            <div class="step-actions">
                                <button type="button" class="btn btn-outline" onclick="prevStep(6)">&larr; Back</button>
                                <button type="button" class="btn btn-primary" onclick="nextStep(6)">Review Application &rarr;</button>
                            </div>
                        </div>

                        <!-- STEP 7: Review & Submit -->
                        <div class="step-content" id="step-7">
                            <h2>Review Your Application</h2>
                            <p class="text-muted mb-md">Please review all information carefully before final submission.</p>
                            
                            <div id="ui-review-container">
                                <!-- Generated dynamically by JavaScript -->
                            </div>

                            <div class="card bg-light mt-md">
                                <h3>Ready to Submit?</h3>
                                <p class="text-muted">Once submitted, your application cannot be modified without administrative approval.</p>
                            </div>

                            <div class="step-actions submit-actions">
                                <button type="button" class="btn btn-outline" onclick="prevStep(7)">&larr; Back</button>
                                <button type="button" class="btn btn-primary btn-large" onclick="openConfirmationModal()">Submit Application</button>
                            </div>
                        </div>

                    </form>

                    <!-- SUCCESS SCREEN (Hidden until successful submission) -->
                    <div id="successScreen" class="success-screen" style="display: none;">
                        <div class="success-icon">
                            <svg viewBox="0 0 24 24" width="48" height="48" stroke="currentColor" stroke-width="2" fill="none"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                        </div>
                        <h2>Application Submitted Successfully</h2>
                        <p class="text-muted mb-lg">Your admission application has been registered and is pending verification.</p>
                        
                        <div class="card summary-card mb-lg text-left" style="max-width: 400px; margin: 0 auto 2rem auto;">
                            <div class="info-group">
                                <div class="info-label">Application ID</div>
                                <div class="info-value font-bold" id="successAppId">-</div>
                            </div>
                            <div class="info-group mt-sm">
                                <div class="info-label">Current Status</div>
                                <div class="info-value"><span class="badge badge-success">Submitted</span></div>
                            </div>
                        </div>

                        <div class="step-actions justify-center">
                            <a href="<?= BASE_URL ?>/Applications/" class="btn btn-outline">Go to Applications</a>
                            <a href="<?= BASE_URL ?>/Dashboard/" class="btn btn-primary">Return to Dashboard</a>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>

    <!-- Confirmation Modal -->
    <div class="modal-overlay" id="confirmModal" aria-hidden="true">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Submit Application?</h2>
                <button class="modal-close" onclick="closeConfirmationModal()" aria-label="Close">
                    <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to submit this application? Please make sure all information and uploaded documents are accurate.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeConfirmationModal()">Review Again</button>
                <button type="button" class="btn btn-primary" id="btnConfirmSubmit" onclick="submitApplication()">Confirm Submission</button>
            </div>
        </div>
    </div>

</body>
</html>