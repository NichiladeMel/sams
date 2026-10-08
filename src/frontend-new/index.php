<?php
$pageTitle = 'SAMS | Sri Lanka Centralised Grade 1 Admission Platform';

$frontendRoot = '/frontend-new/';
$loginUrl = $frontendRoot . 'auth/login.php';
$registerUrl = $frontendRoot . 'auth/register.php';
$schoolsUrl = $frontendRoot . 'pages/public/schools/schools.html';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <!-- Shared design system -->
    <link rel="stylesheet" href="<?= $frontendRoot ?>shared/css/base/variables.css">
    <link rel="stylesheet" href="<?= $frontendRoot ?>shared/css/base/reset.css">
    <link rel="stylesheet" href="<?= $frontendRoot ?>shared/css/utilities/layout.css">
    <link rel="stylesheet" href="<?= $frontendRoot ?>shared/css/components/buttons.css">

    <!-- Landing-page-specific styles -->
    <link rel="stylesheet" href="<?= $frontendRoot ?>shared/css/pages/index.css">
</head>

<body>

<!-- ================================================================
     1. TOP NAVIGATION HEADER
     ================================================================ -->

<header class="top-navbar" id="topNavbar">

    <div class="container nav-container">

        <!-- Brand $href = $frontendRoot . 'shared/views/pages/index.php';
        include $frontendRoot . 'shared/views/components/brand.php';
        ?>

        <!-- Navigation -->
        <nav class="nav-links" aria-label="Primary navigation">

            <a
                href="<?= $frontendRoot ?>shared/views/pages/index.php"
                class="active"
            >
                Home
            </a>

            <a href="<?= htmlspecialchars($schoolsUrl, ENT_QUOTES, 'UTF-8') ?>">
                Schools
            </a>

            <a href="#process">
                How It Works
            </a>

            <a href="#help">
                Help
            </a>

        </nav>

        <!-- Desktop actions -->
        <div class="nav-actions">

            <button
                type="button"
                class="btn btn-outline-primary js-login-btn"
            >
                Login
            </button>

            <button
                type="button"
                class="btn btn-primary js-register-btn"
            >
                Register
            </button>

        </div>

        <!-- Mobile toggle -->
        <button
            type="button"
            class="mobile-menu-toggle"
            id="mobileMenuToggle"
            aria-label="Toggle navigation menu"
            aria-expanded="false"
            aria-controls="primary-navigation"
        >
            <svg
                width="24"
                height="24"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
            >
                <path d="M4 6h16"></path>
                <path d="M4 12h16"></path>
                <path d="M4 18h16"></path>
            </svg>
        </button>

    </div>

</header>


<!-- ================================================================
     2. ANNOUNCEMENT
     ================================================================ -->

<div class="announcement-banner">

    <span>
        <strong>2025/2026 Applications are now open.</strong>
        Deadline for submission is 31 October 2025.
    </span>

    <a href="#dates" class="announcement-link">
        View Important Dates
    </a>

</div>


<!-- ================================================================
     3. HERO
     ================================================================ -->

<section class="hero-section">

    <div class="container hero-content">

        <div class="pill-official">

            <svg
                width="14"
                height="14"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="3"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="M5 12l4 4L19 6"></path>
            </svg>

            <span>
                Official Platform - Ministry of Education, Sri Lanka
            </span>

        </div>


        <div class="hero-icon-circle" aria-hidden="true">

            <svg
                width="28"
                height="28"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <path d="M2 10l10-5 10 5-10 5L2 10z"></path>
                <path d="M6 12v5c3 2 9 2 12 0v-5"></path>
                <path d="M22 10v6"></path>
            </svg>

        </div>


        <h1 class="hero-title">
            Sri Lanka's Centralised Grade 1 Admission Platform
        </h1>


        <p class="hero-subtitle">
            Apply to government schools across Sri Lanka through a single,
            transparent, and fair platform. Track your application,
            receive results, and enroll with ease.
        </p>


        <div class="hero-cta-group">

            <button
                type="button"
                class="btn btn-white js-register-btn"
            >
                <svg
                    width="16"
                    height="16"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                >
                    <path d="M15 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="8.5" cy="7" r="4"></circle>
                    <path d="M19 8v6"></path>
                    <path d="M16 11h6"></path>
                </svg>

                <span>Create an Account</span>
            </button>


            <button
                type="button"
                class="btn btn-glass js-login-btn"
            >
                Login to My Application
            </button>

        </div>


        <div class="hero-stats-bar">

            <div class="stat-item">
                <span class="stat-number">4,800+</span>
                <span class="stat-label">Registered Schools</span>
            </div>

            <div class="stat-item">
                <span class="stat-number">25</span>
                <span class="stat-label">Districts Covered</span>
            </div>

            <div class="stat-item">
                <span class="stat-number">218,000+</span>
                <span class="stat-label">Applications Last Year</span>
            </div>

            <div class="stat-item">
                <span class="stat-number">9</span>
                <span class="stat-label">Provinces Nationwide Coverage</span>
            </div>

        </div>

    </div>

</section>


<!-- ================================================================
     4. PROCESS
     ================================================================ -->

<section class="process-section" id="process">

    <div class="container">

        <div class="section-header">

            <span class="section-tag">
                PROCESS
            </span>

            <h2 class="section-title">
                How the Admission Process Works
            </h2>

            <p class="section-subtitle">
                A simple three-step process to apply for your child's Grade 1
                admission at any government school in Sri Lanka.
            </p>

        </div>


        <div class="process-grid">

            <article class="process-card">

                <div class="step-badge">1</div>

                <div class="process-icon-box">

                    <svg
                        width="22"
                        height="22"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                    >
                        <circle cx="12" cy="8" r="4"></circle>
                        <path d="M4 21a8 8 0 0 1 16 0"></path>
                    </svg>

                </div>

                <h3 class="process-card-title">
                    Register Your Account
                </h3>

                <p class="process-card-desc">
                    Create a parent/guardian account using your National
                    Identity Card. Verify your mobile number and email
                    to activate your profile.
                </p>

            </article>


            <article class="process-card">

                <div class="step-badge">2</div>

                <div class="process-icon-box">

                    <svg
                        width="22"
                        height="22"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <path d="M14 2v6h6"></path>
                        <path d="M8 13h8"></path>
                        <path d="M8 17h8"></path>
                    </svg>

                </div>

                <h3 class="process-card-title">
                    Apply to Schools
                </h3>

                <p class="process-card-desc">
                    Browse participating schools and review the information
                    available in SAMS. Sign in when you are ready to create
                    and submit your child's application.
                </p>

            </article>


            <article class="process-card">

                <div class="step-badge">3</div>

                <div class="process-icon-box">

                    <svg
                        width="22"
                        height="22"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M3 3v18h18"></path>
                        <path d="M7 16l4-5 3 3 5-7"></path>
                    </svg>

                </div>

                <h3 class="process-card-title">
                    Track Your Results
                </h3>

                <p class="process-card-desc">
                    Log in at any time to check your application status.
                    Receive SMS and email notifications when results are
                    published by the school.
                </p>

            </article>

        </div>

    </div>

</section>


<!-- ================================================================
     5. SCHOOL DIRECTORY
     ================================================================ -->

<section class="directory-section" id="schools">

    <div class="container">

        <div class="section-header">

            <span class="section-tag">
                SCHOOL DIRECTORY
            </span>

            <h2 class="section-title">
                Find a School
            </h2>

            <p class="section-subtitle">
                Browse institution information available in SAMS before
                you sign in. Search by school name, address, email or
                phone number.
            </p>

        </div>


        <div class="search-filter-wrapper">

            <form
                class="search-bar-container"
                action="<?= htmlspecialchars($schoolsUrl, ENT_QUOTES, 'UTF-8') ?>"
                method="get"
            >

                <span class="search-icon" aria-hidden="true">

                    <svg
                        width="16"
                        height="16"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                    >
                        <circle cx="11" cy="11" r="7"></circle>
                        <path d="m20 20-4-4"></path>
                    </svg>

                </span>


                <input
                    type="search"
                    name="q"
                    class="search-input"
                    placeholder="Search for a school by name, address, email or phone..."
                    aria-label="Search public school directory"
                >


                <button
                    class="btn btn-primary"
                    type="submit"
                >
                    Search Schools
                </button>

            </form>

        </div>


        <div class="directory-footer-cta">

            <a
                href="<?= htmlspecialchars($schoolsUrl, ENT_QUOTES, 'UTF-8') ?>"
                class="btn btn-outline-dark"
            >
                View all schools &rarr;
            </a>

        </div>

    </div>

</section>


<!-- ================================================================
     6. WHY SAMS
     ================================================================ -->

<section class="why-sams-section" id="why-sams">

    <div class="container">

        <div class="section-header">

            <span class="section-tag">
                WHY SAMS
            </span>

            <h2 class="section-title">
                Designed for Every Sri Lankan Family
            </h2>

            <p class="section-subtitle">
                A transparent and accessible process — available in
                Sinhala, Tamil, and English.
            </p>

        </div>


        <div class="features-grid">

            <article class="feature-card">

                <div class="feature-icon-box">
                    <svg width="20" height="20" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round"
                         stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="10" rx="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                </div>

                <h3 class="feature-title">
                    Secure &amp; Verified
                </h3>

                <p class="feature-desc">
                    All applications are verified with National Identity
                    Card and birth certificate data to ensure fairness
                    and prevent fraud.
                </p>

            </article>


            <article class="feature-card">

                <div class="feature-icon-box">
                    <svg width="20" height="20" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round"
                         stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path d="M3 12h18"></path>
                        <path d="M12 3a14 14 0 0 1 0 18"></path>
                        <path d="M12 3a14 14 0 0 0 0 18"></path>
                    </svg>
                </div>

                <h3 class="feature-title">
                    Trilingual Support
                </h3>

                <p class="feature-desc">
                    Full platform support in Sinhala (සිංහල), Tamil
                    (தமிழ்), and English for accessibility across all
                    nine provinces.
                </p>

            </article>


            <article class="feature-card">

                <div class="feature-icon-box">
                    <svg width="20" height="20" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round"
                         stroke-linejoin="round">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path>
                        <path d="M10 21h4"></path>
                    </svg>
                </div>

                <h3 class="feature-title">
                    Real-Time Notifications
                </h3>

                <p class="feature-desc">
                    Receive SMS and email alerts when your application
                    status changes, results are published, or action
                    is required.
                </p>

            </article>


            <article class="feature-card">

                <div class="feature-icon-box">
                    <svg width="20" height="20" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round"
                         stroke-linejoin="round">
                        <path d="M12 3v18"></path>
                        <path d="M3 7h18"></path>
                        <path d="M5 7l-2 4h4L5 7z"></path>
                        <path d="M19 7l-2 4h4l-2-4z"></path>
                        <path d="M7 21h10"></path>
                    </svg>
                </div>

                <h3 class="feature-title">
                    Fair Allocation
                </h3>

                <p class="feature-desc">
                    A standardized merit and distance-based scoring system
                    is applied uniformly across all applications for every
                    school.
                </p>

            </article>


            <article class="feature-card">

                <div class="feature-icon-box">
                    <svg width="20" height="20" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round"
                         stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <path d="M14 2v6h6"></path>
                        <path d="M8 13h8"></path>
                        <path d="M8 17h6"></path>
                    </svg>
                </div>

                <h3 class="feature-title">
                    Document Management
                </h3>

                <p class="feature-desc">
                    Upload, manage, and reuse supporting documents across
                    multiple applications from your secure document vault.
                </p>

            </article>


            <article class="feature-card">

                <div class="feature-icon-box">
                    <svg width="20" height="20" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round"
                         stroke-linejoin="round">
                        <path d="M4 4h16v12H4z"></path>
                        <path d="M8 20h8"></path>
                        <path d="M12 16v4"></path>
                        <path d="M8 9h8"></path>
                        <path d="M8 12h5"></path>
                    </svg>
                </div>

                <h3 class="feature-title">
                    Applicant Support
                </h3>

                <p class="feature-desc">
                    Access the help centre, step-by-step guides, and
                    contact the helpline for assistance in your language.
                </p>

            </article>

        </div>

    </div>

</section>


<!-- ================================================================
     7. CTA
     ================================================================ -->

<section class="cta-banner-section">

    <div class="container cta-banner-content">

        <h2 class="cta-title">
            Ready to Apply for Your Child's Grade 1 Admission?
        </h2>

        <p class="cta-subtitle">
            Create your free account today and start your application
            before the October 31 deadline.
        </p>

        <div class="cta-buttons">

            <button
                type="button"
                class="btn btn-white js-register-btn"
            >
                <svg width="16" height="16" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor"
                     stroke-width="2" stroke-linecap="round">
                    <path d="M15 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="8.5" cy="7" r="4"></circle>
                    <path d="M19 8v6"></path>
                    <path d="M16 11h6"></path>
                </svg>

                <span>Create Free Account</span>
            </button>


            <a
                href="#help"
                class="btn btn-glass"
            >
                <svg width="16" height="16" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor"
                     stroke-width="2" stroke-linecap="round"
                     stroke-linejoin="round">
                    <path d="M4 5h16v14H4z"></path>
                    <path d="M8 9h8"></path>
                    <path d="M8 13h5"></path>
                </svg>

                <span>View Help Centre</span>
            </a>

        </div>

    </div>

</section>


<!-- ================================================================
     8. FOOTER
     ================================================================ -->

<footer class="site-footer">

    <div class="container">

        <div class="footer-grid">

            <!-- Brand -->
            <div class="footer-brand-col">

                <?php
                $href = $frontendRoot . '/index.php';
                include __DIR__ . '/shared/views/components/brand.php';
                ?>

                <p class="footer-brand-desc">
                    The Student Admission Management System (SAMS) is
                    Sri Lanka's official centralized platform for Grade 1
                    school admissions across all government schools.
                </p>


                <div class="ministry-badge">

                    <span class="ministry-icon" aria-hidden="true">

                        <svg
                            viewBox="0 0 24 24"
                            width="20"
                            height="20"
                            stroke="currentColor"
                            stroke-width="2"
                            fill="none"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path d="M3 10h18"></path>
                            <path d="M5 10v8"></path>
                            <path d="M9 10v8"></path>
                            <path d="M15 10v8"></path>
                            <path d="M19 10v8"></path>
                            <path d="M2 18h20"></path>
                            <path d="M12 3 2 8h20L12 3z"></path>
                            <path d="M2 21h20"></path>
                        </svg>

                    </span>

                    <span>
                        Ministry of Education, Democratic Socialist
                        Republic of Sri Lanka
                    </span>

                </div>

            </div>


            <!-- Platform -->
            <div>

                <h4 class="footer-col-title">
                    Platform
                </h4>

                <ul class="footer-links-list">

                    <li>
                        <a href="#process">
                            How It Works
                        </a>
                    </li>

                    <li>
                        <a href="<?= htmlspecialchars($schoolsUrl, ENT_QUOTES, 'UTF-8') ?>">
                            School Directory
                        </a>
                    </li>

                    <li>
                        <a href="#guide">
                            Application Guide
                        </a>
                    </li>

                    <li>
                        <a href="#scores">
                            Admission Scores
                        </a>
                    </li>

                    <li>
                        <a href="#dates">
                            Key Dates
                        </a>
                    </li>

                </ul>

            </div>


            <!-- Account -->
            <div>

                <h4 class="footer-col-title">
                    Account
                </h4>

                <ul class="footer-links-list">

                    <li>
                        <a href="<?= $registerUrl ?>">
                            Register
                        </a>
                    </li>

                    <li>
                        <a href="<?= $loginUrl ?>">
                            Login
                        </a>
                    </li>

                    <li>
                        <a href="<?= $frontendRoot ?>pages/applicant/applications/applications_page.html">
                            My Applications
                        </a>
                    </li>

                    <li>
                        <a href="#track">
                            Track Status
                        </a>
                    </li>

                    <li>
                        <a href="#documents">
                            My Documents
                        </a>
                    </li>

                </ul>

            </div>


            <!-- Support -->
            <div>

                <h4 class="footer-col-title">
                    Support
                </h4>

                <ul class="footer-links-list">

                    <li>
                        <a href="#help">
                            Help Centre
                        </a>
                    </li>

                    <li>
                        <a href="#faqs">
                            FAQs
                        </a>
                    </li>

                    <li>
                        <a href="#contact">
                            Contact Us
                        </a>
                    </li>

                    <li>
                        <a href="#privacy">
                            Privacy Policy
                        </a>
                    </li>

                    <li>
                        <a href="#terms">
                            Terms of Use
                        </a>
                    </li>

                </ul>

            </div>

        </div>


        <div class="footer-bottom">

            <span>
                &copy; 2025 SAMS Sri Lanka.
                All Rights Reserved. Ministry of Education.
            </span>

            <span>
                Designed for Sri Lankan Families
            </span>

        </div>

    </div>

</footer>


<script>
    window.SAMS_CONFIG = {
        loginUrl: <?= json_encode($loginUrl, JSON_UNESCAPED_SLASHES) ?>,
        registerUrl: <?= json_encode($registerUrl, JSON_UNESCAPED_SLASHES) ?>
    };
</script>

<script src="<?= $frontendRoot ?>shared/js/pages/index.js"></script>

</body>
</html>