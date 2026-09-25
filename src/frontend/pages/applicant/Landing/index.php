<?php
require_once dirname(__DIR__) . '/config.php';
?>

<!DOCTYPE html>
<html lang="en" data-base-url="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SAMS | Student Admission Management System</title>
    <meta name="description" content="Apply for student admission online through the official Student Admission Management System (SAMS).">

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/global.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/layout.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/Landing/landing.css">
    <script src="<?= BASE_URL ?>/assets/js/sams.js" defer></script>
    <script src="<?= BASE_URL ?>/Landing/landing.js" defer></script>
</head>
<body>

    <!-- Header & Navigation -->
    <header class="site-header">
        <div class="container header-container">
            <a href="#" class="brand-logo" aria-label="SAMS Home">
                <svg viewBox="0 0 24 24" width="28" height="28" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                    <path d="M12 3L2 8l10 5 10-5-10-5z" />
                    <path d="M2 13l10 5 10-5" />
                    <path d="M2 18l10 5 10-5" />
                </svg>
                <span class="brand-text">SAMS</span>
            </a>

            <button class="mobile-menu-toggle" id="mobileMenuBtn" aria-expanded="false" aria-controls="mainNav" aria-label="Toggle navigation menu">
                <svg class="icon-open" viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true">
                    <path d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <svg class="icon-close" viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true" style="display:none;">
                    <path d="M18 6L6 18M6 6l12 12" />
                </svg>
            </button>

            <nav class="main-nav" id="mainNav">
                <ul class="nav-links">
                    <li><a href="#hero">Home</a></li>
                    <li><a href="#how-it-works">How It Works</a></li>
                    <li><a href="#admission-info">Admission Information</a></li>
                    <li><a href="#faq">FAQ</a></li>
                </ul>
                <div class="auth-actions">
                    <a href="<?= BASE_URL ?>/Dashboard/" class="btn btn-outline">Login</a>
                    <a href="/signup" class="btn btn-primary">Sign Up</a>
                </div>
            </nav>
        </div>
    </header>

    <main>
        <!-- Hero Section -->
        <section id="hero" class="hero-section">
            <div class="container hero-container">
                <div class="hero-content">
                    <h1>Student Admission Made Simple</h1>
                    <p>Apply for student admission online, manage your child's information, submit required documents, track your applications, and receive important admission updates from one secure portal.</p>
                    <div class="hero-buttons">
                        <a href="/signup" class="btn btn-primary btn-large">Start Application</a>
                        <a href="/login" class="btn btn-outline btn-large btn-bg-white">Login</a>
                    </div>
                </div>
                <div class="hero-visual" aria-hidden="true">
                    <!-- CSS Product UI Mockup -->
                    <div class="ui-mockup">
                        <div class="ui-header">
                            <div class="ui-brand"></div>
                            <div class="ui-avatar"></div>
                        </div>
                        <div class="ui-body">
                            <div class="ui-title">Application Overview</div>
                            <div class="ui-card">
                                <div class="ui-card-header">
                                    <span class="ui-child-name">A. Perera - Grade 1</span>
                                    <span class="ui-badge ui-badge-processing">Document Verification</span>
                                </div>
                                <div class="ui-progress">
                                    <div class="ui-progress-bar" style="width: 40%;"></div>
                                </div>
                                <div class="ui-card-row">
                                    <div class="ui-line short"></div>
                                    <div class="ui-line long"></div>
                                </div>
                            </div>
                            <div class="ui-card disabled">
                                <div class="ui-card-header">
                                    <span class="ui-child-name">N. Silva - Grade 6</span>
                                    <span class="ui-badge ui-badge-draft">Draft</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Admission Information Section -->
        <section id="admission-info" class="section bg-muted">
            <div class="container">
                <div class="section-heading">
                    <h2>Current Admission Information</h2>
                    <p>Important dates and eligibility criteria for the active admission cycle.</p>
                </div>
                <div class="info-grid" id="dynamicAdmissionInfo">
                    <!-- This area is populated by landing.js fetching from landing.php -->
                    <div class="info-card loading-skeleton">Loading admission data...</div>
                </div>
            </div>
        </section>

        <!-- How It Works Section -->
        <section id="how-it-works" class="section">
            <div class="container">
                <div class="section-heading">
                    <h2>How It Works</h2>
                    <p>The complete applicant journey from account creation to tracking your result.</p>
                </div>
                <div class="timeline-grid">
                    <div class="timeline-step">
                        <div class="step-marker">01</div>
                        <h3>Create Account</h3>
                        <p>Register as a guardian to access the secure portal.</p>
                    </div>
                    <div class="timeline-step">
                        <div class="step-marker">02</div>
                        <h3>Add Child</h3>
                        <p>Register your child's demographic details securely.</p>
                    </div>
                    <div class="timeline-step">
                        <div class="step-marker">03</div>
                        <h3>Select Schools</h3>
                        <p>Choose and rank your preferred institutions.</p>
                    </div>
                    <div class="timeline-step">
                        <div class="step-marker">04</div>
                        <h3>Complete Application</h3>
                        <p>Fill in required category data and declarations.</p>
                    </div>
                    <div class="timeline-step">
                        <div class="step-marker">05</div>
                        <h3>Upload Documents</h3>
                        <p>Provide digital copies of necessary verification files.</p>
                    </div>
                    <div class="timeline-step">
                        <div class="step-marker">06</div>
                        <h3>Review & Submit</h3>
                        <p>Verify all entered data and finalize the submission.</p>
                    </div>
                    <div class="timeline-step">
                        <div class="step-marker">07</div>
                        <h3>Track Application</h3>
                        <p>Monitor status updates and final enrollment results.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Why SAMS Section -->
        <section class="section bg-muted">
            <div class="container">
                <div class="section-heading">
                    <h2>Why Use SAMS?</h2>
                    <p>A centralized, efficient platform for managing educational admissions.</p>
                </div>
                <div class="features-grid">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
                        </div>
                        <h3>Simple Online Application</h3>
                        <p>Complete the admission process entirely through one digital portal.</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                        </div>
                        <h3>Child Management</h3>
                        <p>Manage multiple children and applications under a single applicant account.</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                        </div>
                        <h3>School Preferences</h3>
                        <p>Select and rank your preferred institutions based on your eligible categories.</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                        </div>
                        <h3>Document Management</h3>
                        <p>Upload and manage required admission documents securely online.</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                        </div>
                        <h3>Application Tracking</h3>
                        <p>Monitor the real-time status of your submitted applications.</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                        </div>
                        <h3>Notifications</h3>
                        <p>Receive important application-related updates and result announcements.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Application Journey Section -->
        <section class="section">
            <div class="container">
                <div class="section-heading">
                    <h2>Application Journey</h2>
                    <p>Understanding the standard process after you submit an application.</p>
                </div>
                <div class="process-flow">
                    <div class="process-node">Application</div>
                    <div class="process-arrow">
                        <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </div>
                    <div class="process-node">Document Verification</div>
                    <div class="process-arrow">
                        <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </div>
                    <div class="process-node">Evaluation</div>
                    <div class="process-arrow">
                        <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </div>
                    <div class="process-node">Result</div>
                    <div class="process-arrow">
                        <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </div>
                    <div class="process-node">Enrollment</div>
                    <div class="process-arrow">
                        <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" fill="none"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </div>
                    <div class="process-node node-alt">Appeal <span class="node-sub">If required</span></div>
                </div>
            </div>
        </section>

        <!-- Trust Section -->
        <section class="section bg-primary text-white">
            <div class="container text-center trust-container">
                <h2>Secure and Transparent</h2>
                <p>SAMS is built to provide a structured, reliable, and transparent admission workflow. Centralized information management ensures secure document submission, clear application tracking, and automated notifications for all applicants.</p>
            </div>
        </section>

        <!-- FAQ Section -->
        <section id="faq" class="section">
            <div class="container">
                <div class="section-heading">
                    <h2>Frequently Asked Questions</h2>
                </div>
                <div class="faq-container">
                    <!-- FAQ Item -->
                    <div class="faq-item">
                        <button class="faq-question" aria-expanded="false" aria-controls="faq-ans-1">
                            <span>How do I start an application?</span>
                            <svg class="faq-icon" viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><polyline points="6 9 12 15 18 9"></polyline></svg>
                        </button>
                        <div class="faq-answer" id="faq-ans-1" hidden>
                            <div class="faq-answer-inner">
                                Create an applicant account, log in to your Dashboard, add your child's details, and follow the multi-step Create Application workflow to select schools and upload documents.
                            </div>
                        </div>
                    </div>
                    <!-- FAQ Item -->
                    <div class="faq-item">
                        <button class="faq-question" aria-expanded="false" aria-controls="faq-ans-2">
                            <span>Who can create an applicant account?</span>
                            <svg class="faq-icon" viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><polyline points="6 9 12 15 18 9"></polyline></svg>
                        </button>
                        <div class="faq-answer" id="faq-ans-2" hidden>
                            <div class="faq-answer-inner">
                                Any legal parent or registered guardian can create an applicant account using a valid National Identity Card (NIC) and email address.
                            </div>
                        </div>
                    </div>
                    <!-- FAQ Item -->
                    <div class="faq-item">
                        <button class="faq-question" aria-expanded="false" aria-controls="faq-ans-3">
                            <span>How do I add my child?</span>
                            <svg class="faq-icon" viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><polyline points="6 9 12 15 18 9"></polyline></svg>
                        </button>
                        <div class="faq-answer" id="faq-ans-3" hidden>
                            <div class="faq-answer-inner">
                                Navigate to the 'Children' section in your applicant portal and fill out the required demographic details, including the birth certificate number.
                            </div>
                        </div>
                    </div>
                    <!-- FAQ Item -->
                    <div class="faq-item">
                        <button class="faq-question" aria-expanded="false" aria-controls="faq-ans-4">
                            <span>How many schools can I select?</span>
                            <svg class="faq-icon" viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><polyline points="6 9 12 15 18 9"></polyline></svg>
                        </button>
                        <div class="faq-answer" id="faq-ans-4" hidden>
                            <div class="faq-answer-inner">
                                The maximum number of school preferences is determined by the specific rules of the active admission round. Refer to the Admission Information section for the current cycle's limits.
                            </div>
                        </div>
                    </div>
                    <!-- FAQ Item -->
                    <div class="faq-item">
                        <button class="faq-question" aria-expanded="false" aria-controls="faq-ans-5">
                            <span>What documents are required?</span>
                            <svg class="faq-icon" viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><polyline points="6 9 12 15 18 9"></polyline></svg>
                        </button>
                        <div class="faq-answer" id="faq-ans-5" hidden>
                            <div class="faq-answer-inner">
                                Requirements vary by category but typically include the child's birth certificate, guardian NIC, and proof of residence. Specific categories (e.g., religious quota) require additional specialized documents.
                            </div>
                        </div>
                    </div>
                    <!-- FAQ Item -->
                    <div class="faq-item">
                        <button class="faq-question" aria-expanded="false" aria-controls="faq-ans-6">
                            <span>Can I edit my application?</span>
                            <svg class="faq-icon" viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><polyline points="6 9 12 15 18 9"></polyline></svg>
                        </button>
                        <div class="faq-answer" id="faq-ans-6" hidden>
                            <div class="faq-answer-inner">
                                You can save and edit your application continuously while it is in Draft status. Once you pass the Review & Submit step, the application is locked for evaluation.
                            </div>
                        </div>
                    </div>
                    <!-- FAQ Item -->
                    <div class="faq-item">
                        <button class="faq-question" aria-expanded="false" aria-controls="faq-ans-7">
                            <span>How can I track my application?</span>
                            <svg class="faq-icon" viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><polyline points="6 9 12 15 18 9"></polyline></svg>
                        </button>
                        <div class="faq-answer" id="faq-ans-7" hidden>
                            <div class="faq-answer-inner">
                                Log into your portal and visit the Dashboard. Each submitted application will display a real-time status badge indicating its current phase in the evaluation process.
                            </div>
                        </div>
                    </div>
                    <!-- FAQ Item -->
                    <div class="faq-item">
                        <button class="faq-question" aria-expanded="false" aria-controls="faq-ans-8">
                            <span>What happens after I submit my application?</span>
                            <svg class="faq-icon" viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><polyline points="6 9 12 15 18 9"></polyline></svg>
                        </button>
                        <div class="faq-answer" id="faq-ans-8" hidden>
                            <div class="faq-answer-inner">
                                Submitted applications undergo document verification and formal evaluation. You will receive notifications regarding your application's progress and the eventual release of admission results.
                            </div>
                        </div>
                    </div>
                    <!-- FAQ Item -->
                    <div class="faq-item">
                        <button class="faq-question" aria-expanded="false" aria-controls="faq-ans-9">
                            <span>Can I submit an appeal?</span>
                            <svg class="faq-icon" viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><polyline points="6 9 12 15 18 9"></polyline></svg>
                        </button>
                        <div class="faq-answer" id="faq-ans-9" hidden>
                            <div class="faq-answer-inner">
                                Yes, if you are dissatisfied with an admission result, you can formally submit an appeal through the portal during the designated appeals period.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Final CTA Section -->
        <section class="section bg-muted">
            <div class="container text-center cta-container">
                <h2>Ready to Start Your Application?</h2>
                <p>Create your SAMS applicant account and begin the admission process.</p>
                <div class="cta-actions">
                    <a href="/signup" class="btn btn-primary btn-large">Start Application</a>
                    <a href="/login" class="btn btn-outline btn-large btn-bg-white">Login</a>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-brand">
                <h3>SAMS</h3>
                <p>Student Admission Management System</p>
            </div>
            <div class="footer-links">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="#hero">Home</a></li>
                    <li><a href="#how-it-works">How It Works</a></li>
                    <li><a href="#admission-info">Admission Information</a></li>
                    <li><a href="#faq">FAQ</a></li>
                </ul>
            </div>
            <div class="footer-links">
                <h4>Applicant</h4>
                <ul>
                    <li><a href="/login">Login</a></li>
                    <li><a href="/signup">Sign Up</a></li>
                </ul>
            </div>
            <div class="footer-links">
                <h4>Support</h4>
                <ul>
                    <li><a href="/help">Help Center</a></li>
                    <li><a href="/contact">Contact</a></li>
                </ul>
            </div>
            <div class="footer-links">
                <h4>Legal</h4>
                <ul>
                    <li><a href="/privacy">Privacy Policy</a></li>
                    <li><a href="/terms">Terms of Service</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <div class="container">
                <p>&copy; 2026 Student Admission Management System. All rights reserved.</p>
            </div>
        </div>
    </footer>

</body>
</html>