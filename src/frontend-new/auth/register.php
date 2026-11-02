<?php

$pageTitle = 'SAMS | Create your SAMS account';

$frontendRoot = '/frontend-new/';
$homeUrl = $frontendRoot . 'index.php';
$loginUrl = $frontendRoot . 'auth/login.php';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <!-- Shared CSS -->
    <link rel="stylesheet" href="<?= $frontendRoot ?>shared/css/base/variables.css">
    <link rel="stylesheet" href="<?= $frontendRoot ?>shared/css/base/reset.css">
    <link rel="stylesheet" href="<?= $frontendRoot ?>shared/css/utilities/layout.css">
    <link rel="stylesheet" href="<?= $frontendRoot ?>shared/css/components/buttons.css">
    <!-- Register page CSS -->
    <link rel="stylesheet" href="<?= $frontendRoot ?>shared/css/pages/register.css">
</head>

<body>

    <!-- =====================================================================
         1. TOP NAVIGATION HEADER
         ===================================================================== -->

    <header class="top-header">

        <div class="header-container">

            <!-- Brand Logo -->
            <a
                href="<?= $homeUrl ?>"
                class="brand-logo"
                aria-label="SAMS Home"
            >
                <div class="brand-icon-box" aria-hidden="true">
                    <svg
                        width="20"
                        height="20"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path
                            d="M12 3L4 6v5c0 5.25 3.42 8.77 8 10
                               4.58-1.23 8-4.75 8-10V6l-8-3z"
                        ></path>

                        <path d="m8.5 12 2.2 2.2 4.8-5"></path>
                    </svg>
                </div>

                <span class="brand-title">SAMS</span>
            </a>


            <!-- Back to Home -->
            <a
                href="<?= $homeUrl ?>"
                class="back-home-link"
            >
                <svg
                    width="16"
                    height="16"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>

                <span>Back to home</span>
            </a>

        </div>

    </header>


    <!-- =====================================================================
         2. MAIN AUTHENTICATION CONTAINER
         ===================================================================== -->

    <main class="auth-wrapper">

        <!-- Header Text -->
        <div class="auth-header">

            <span class="auth-tag">
                Create account
            </span>

            <h1 class="auth-title">
                Create your SAMS account
            </h1>

            <p class="auth-subtitle">
                Your details must match your National Identity Card
                so your child's application can be verified.
            </p>

        </div>


        <!-- Register Card -->
        <div class="auth-card">

            <!-- Account Type Banner -->
            <div class="account-type-banner">

                <div
                    class="badge-icon-box"
                    aria-hidden="true"
                >
                    <svg
                        width="16"
                        height="16"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                </div>

                <span class="badge-title">
                    Parent or Guardian account
                </span>

            </div>


            <!-- Error Message -->
            <div
                id="registerErrorMessage"
                class="form-error-message"
                style="display: none;"
                role="alert"
                aria-live="polite"
            ></div>


            <!-- Registration Form -->
            <form
                id="registerForm"
                novalidate
            >

                <div class="form-columns">

                    <!-- =====================================================
                         LEFT COLUMN — IDENTITY DETAILS
                         ===================================================== -->

                    <div class="form-col">

                        <!-- NIC -->
                        <div class="form-group">

                            <label
                                for="nicInput"
                                class="form-label"
                            >
                                National Identity Card number
                            </label>

                            <div class="input-wrapper">

                                <input
                                    type="text"
                                    id="nicInput"
                                    class="form-input"
                                    placeholder="199012345678"
                                    autocomplete="off"
                                    required
                                >

                            </div>

                            <span class="form-helper">
                                Used to verify you are the parent or guardian.
                            </span>

                        </div>


                        <!-- Full Name -->
                        <div class="form-group">

                            <label
                                for="fullNameInput"
                                class="form-label"
                            >
                                Full name as in your National Identity Card
                            </label>

                            <div class="input-wrapper">

                                <input
                                    type="text"
                                    id="fullNameInput"
                                    class="form-input"
                                    placeholder="A. P. Perera"
                                    autocomplete="name"
                                    required
                                >

                            </div>

                        </div>


                        <!-- Phone -->
                        <div class="form-group">

                            <label
                                for="phoneInput"
                                class="form-label"
                            >
                                Phone number
                            </label>

                            <div class="phone-input-wrapper">

                                <span class="phone-prefix">
                                    +94
                                </span>

                                <input
                                    type="tel"
                                    id="phoneInput"
                                    class="form-input"
                                    placeholder="771234567"
                                    autocomplete="tel"
                                >

                            </div>

                            <span class="form-helper">
                                We send a verification code and status alerts here.
                                Optional if you provide an email address.
                            </span>

                        </div>


                        <!-- Address -->
                        <div class="form-group">

                            <label
                                for="addressInput"
                                class="form-label"
                            >
                                Residential address
                            </label>

                            <textarea
                                id="addressInput"
                                class="form-textarea"
                                rows="3"
                                placeholder="No. 42, Temple Road,&#10;Nugegoda, Colombo"
                                required
                            ></textarea>

                            <span class="form-helper">
                                Used for distance-based scoring, so give the
                                address on your NIC.
                            </span>

                        </div>

                    </div>


                    <!-- =====================================================
                         RIGHT COLUMN — ACCOUNT CREDENTIALS
                         ===================================================== -->

                    <div class="form-col">

                        <!-- Email -->
                        <div class="form-group">

                            <label
                                for="emailInput"
                                class="form-label"
                            >
                                Email address
                            </label>

                            <div class="input-wrapper">

                                <input
                                    type="email"
                                    id="emailInput"
                                    class="form-input"
                                    placeholder="you@example.com"
                                    autocomplete="email"
                                >

                            </div>

                            <span class="form-helper">
                                Optional if you provide a phone number.
                            </span>

                        </div>


                        <!-- Password -->
                        <div class="form-group">

                            <label
                                for="passwordInput"
                                class="form-label"
                            >
                                Password
                            </label>

                            <div class="input-wrapper">

                                <input
                                    type="password"
                                    id="passwordInput"
                                    class="form-input"
                                    autocomplete="new-password"
                                    required
                                >

                                <button
                                    type="button"
                                    class="toggle-password-btn"
                                    id="togglePasswordBtn"
                                    aria-label="Show password"
                                    aria-pressed="false"
                                >
                                    <svg
                                        id="eyeIconPassword"
                                        class="password-eye-icon"
                                        width="18"
                                        height="18"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true"
                                    >
                                        <path
                                            d="M2 12s3.5-7 10-7
                                               10 7 10 7-3.5 7-10 7
                                               -10-7-10-7z"
                                        ></path>

                                        <circle
                                            cx="12"
                                            cy="12"
                                            r="3"
                                        ></circle>
                                    </svg>
                                </button>

                            </div>

                            <span class="form-helper">
                                At least 8 characters, including a letter
                                and a number.
                            </span>

                        </div>


                        <!-- Confirm Password -->
                        <div class="form-group">

                            <label
                                for="confirmPasswordInput"
                                class="form-label"
                            >
                                Confirm password
                            </label>

                            <div class="input-wrapper">

                                <input
                                    type="password"
                                    id="confirmPasswordInput"
                                    class="form-input"
                                    autocomplete="new-password"
                                    required
                                >

                                <button
                                    type="button"
                                    class="toggle-password-btn"
                                    id="toggleConfirmPasswordBtn"
                                    aria-label="Show confirm password"
                                    aria-pressed="false"
                                >
                                    <svg
                                        id="eyeIconConfirm"
                                        class="password-eye-icon"
                                        width="18"
                                        height="18"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true"
                                    >
                                        <path
                                            d="M2 12s3.5-7 10-7
                                               10 7 10 7-3.5 7-10 7
                                               -10-7-10-7z"
                                        ></path>

                                        <circle
                                            cx="12"
                                            cy="12"
                                            r="3"
                                        ></circle>
                                    </svg>
                                </button>

                            </div>

                        </div>


                        <!-- Terms -->
                        <div class="checkbox-group">

                            <input
                                type="checkbox"
                                id="termsCheck"
                                class="checkbox-input"
                                required
                            >

                            <label
                                for="termsCheck"
                                class="checkbox-label"
                            >
                                I confirm the details above are accurate
                                and accept the SAMS
                                <a href="#terms">terms of use</a>
                                and
                                <a href="#privacy">privacy policy</a>.
                            </label>

                        </div>


                        <!-- Submit -->
                        <button
                            type="submit"
                            class="submit-btn"
                        >
                            <span>Create account</span>

                            <svg
                                width="16"
                                height="16"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <line
                                    x1="5"
                                    y1="12"
                                    x2="19"
                                    y2="12"
                                ></line>

                                <polyline
                                    points="12 5 19 12 12 19"
                                ></polyline>
                            </svg>
                        </button>

                    </div>

                </div>

            </form>

        </div>


        <!-- Existing Account -->
        <p class="auth-bottom-subtext">

            Already have an account?

            <a href="<?= $loginUrl ?>">
                Sign in
            </a>

        </p>

    </main>


    <!-- Shared API service, then registration page behavior -->
    <script
        src="<?= $frontendRoot ?>shared/js/services/api.js"
        defer
    ></script>
    <script
        src="<?= $frontendRoot ?>shared/js/pages/register.js"
        defer
    ></script>

</body>
</html>
