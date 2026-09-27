<?php
require_once dirname(__DIR__) . '/config.php';
$activePage = 'children';
$pageTitle = 'My Children';
?>

<!DOCTYPE html>
<html lang="en" data-base-url="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Children | SAMS</title>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/layout.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/children/children.css">
    <script src="<?= BASE_URL ?>/assets/js/sams.js" defer></script>
    <script src="<?= BASE_URL ?>/assets/js/layout.js" defer></script>
    <script src="<?= BASE_URL ?>/children/children.js" defer></script>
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
                <div class="container">
                    
                    <!-- Page Header -->
                    <div class="page-header">
                        <div>
                            <h1>My Children</h1>
                            <p class="text-muted">Manage the children associated with your admission account.</p>
                        </div>
                        <button class="btn btn-primary" onclick="openChildModal('add')">
                            <svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="2" fill="none" style="margin-right: 6px;"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            Add Child
                        </button>
                    </div>

                    <!-- Summary Cards -->
                    <div class="summary-grid">
                        <div class="summary-card">
                            <div class="summary-title">Total Children</div>
                            <div class="summary-value" id="count-total">0</div>
                        </div>
                        <div class="summary-card">
                            <div class="summary-title">With Applications</div>
                            <div class="summary-value" id="count-with-app">0</div>
                        </div>
                        <div class="summary-card">
                            <div class="summary-title">Without Applications</div>
                            <div class="summary-value" id="count-without-app">0</div>
                        </div>
                    </div>

                    <!-- Children List Container -->
                    <div id="childrenList" class="children-grid">
                        <div class="loading-state">Loading children data...</div>
                    </div>

                </div>
            </main>
        </div>
    </div>

    <!-- Add / Edit Child Modal -->
    <div class="modal-overlay" id="childModal" aria-hidden="true">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add Child</h2>
                <button class="modal-close" onclick="closeChildModal()" aria-label="Close Modal">
                    <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>
            
            <form id="childForm" onsubmit="handleChildSubmit(event)">
                <div class="modal-body">
                    <!-- Hidden fields for backend processing -->
                    <input type="hidden" id="formAction" name="action" value="add">
                    <input type="hidden" id="childId" name="child_id" value="">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="firstName">First Name <span class="required">*</span></label>
                            <input type="text" id="firstName" name="first_name" required>
                        </div>
                        <div class="form-group">
                            <label for="lastName">Last Name <span class="required">*</span></label>
                            <input type="text" id="lastName" name="last_name" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="dob">Date of Birth <span class="required">*</span></label>
                            <input type="date" id="dob" name="dob" required>
                        </div>
                        <div class="form-group">
                            <label for="gender">Gender <span class="required">*</span></label>
                            <select id="gender" name="gender" required>
                                <option value="">Select Gender...</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="religion">Religion <span class="required">*</span></label>
                            <select id="religion" name="religion" required>
                                <option value="">Select Religion...</option>
                                <option value="B">Buddhist</option>
                                <option value="C">Christian</option>
                                <option value="M">Muslim</option>
                                <option value="H">Hindu</option>
                                <option value="O">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="birthCertificate">Birth Certificate Number <span class="required">*</span></label>
                            <input type="text" id="birthCertificate" name="birth_certificate_no" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="relationship">Relationship to Child <span class="required">*</span></label>
                            <select id="relationship" name="relationship" required>
                                <option value="">Select Relationship...</option>
                                <option value="Mother">Mother</option>
                                <option value="Father">Father</option>
                                <option value="Guardian">Guardian</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group checkbox-group">
                        <input type="checkbox" id="isPrimary" name="is_primary_guardian" value="1">
                        <label for="isPrimary">I am the primary guardian for this child</label>
                    </div>

                    <div id="formError" class="form-error-msg" style="display: none;"></div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeChildModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveBtn">Save Child</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Confirmation Modal for Deletion -->
    <div class="modal-overlay" id="deleteModal" aria-hidden="true">
        <div class="modal-content modal-small">
            <div class="modal-header">
                <h2>Remove Child?</h2>
                <button class="modal-close" onclick="closeDeleteModal()"><svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to remove <strong id="deleteChildName">this child</strong>? This action will hide the child from your portal.</p>
                <input type="hidden" id="deleteChildId">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeDeleteModal()">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="executeDelete()">Remove</button>
            </div>
        </div>
    </div>

</body>
</html>