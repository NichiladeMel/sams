<?php
$pageTitle = 'SAMS | Log in to SAMS';

$frontendRoot = '/frontend-new/';
$homeUrl = $frontendRoot . 'index.php';
$registerUrl = $frontendRoot . 'auth/register.php';
$forgotPasswordUrl = $frontendRoot . 'auth/forgot-password.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <!-- Shared CSS: keep the existing files -->
    <link rel="stylesheet" href="<?= $frontendRoot ?>shared/css/base/variables.css">
    <link rel="stylesheet" href="<?= $frontendRoot ?>shared/css/base/reset.css">
    <link rel="stylesheet" href="<?= $frontendRoot ?>shared/css/utilities/layout.css">
    <link rel="stylesheet" href="<?= $frontendRoot ?>shared/css/components/buttons.css">
    <link rel="stylesheet" href="<?= $frontendRoot ?>shared/css/pages/login.css">
</head>
<body>

    <!-- Header -->
    <header class="top-header">
        <div class="header-container">
            <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8') ?>"
               class="brand-logo"
               aria-label="SAMS home">

                <span class="brand-icon-box" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="21" height="21"
                         fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/>
                        <path d="m9 12 2 2 4-4"/>
                    </svg>
                </span>

                <span class="brand-title">SAMS</span>
            </a>

            <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8') ?>"
               class="back-home-link">

                <svg viewBox="0 0 24 24" width="16" height="16"
                     fill="none" stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round"
                     aria-hidden="true">
                    <path d="M19 12H5"/>
                    <path d="m12 19-7-7 7-7"/>
                </svg>

                <span>Back to home</span>
            </a>
        </div>
    </header>

    <!-- Main login area -->
    <main class="auth-wrapper">

        <div class="auth-header">
            <h1 class="auth-title">Log in to SAMS</h1>
            <p class="auth-subtitle">
                Choose how you use SAMS, then enter your credentials.
            </p>
        </div>

        <section class="auth-card" aria-label="Login form">

            <span class="tab-section-label">I am signing in as</span>

            <!-- Account type tabs -->
            <div class="tab-switcher-container" role="group"
                 aria-label="Choose account type">

                <button type="button"
                        class="tab-btn active"
                        id="tabParent"
                        aria-pressed="true">

                    <svg viewBox="0 0 24 24" width="17" height="17"
                         fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>

                    <span>Parent or Guardian</span>
                </button>

                <button type="button"
                        class="tab-btn"
                        id="tabOfficial"
                        aria-pressed="false">

                    <svg viewBox="0 0 24 24" width="17" height="17"
                         fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="M3 21h18"/>
                        <path d="M5 21V7l8-4v18"/>
                        <path d="M19 21V11l-6-4"/>
                        <path d="M9 9v.01M9 12v.01M9 15v.01"/>
                        <path d="M16 15v.01M16 18v.01"/>
                    </svg>

                    <span>School Official</span>
                </button>
            </div>

            <!-- Account created notice -->
            <div id="registeredBanner"
                 class="form-success-message"
                 role="status"
                 style="display: none;">
                Account created successfully, please sign in.
            </div>

            <!-- Login error -->
            <div id="loginErrorMessage"
                 class="form-error-message"
                 role="alert"
                 aria-live="polite"
                 style="display: none;"></div>

            <!-- School official notice -->
            <div class="amber-notice-box" id="amberNoticeBox">

                <svg class="amber-icon"
                     viewBox="0 0 24 24" width="19" height="19"
                     fill="none" stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round"
                     aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="M12 16v-4"/>
                    <path d="M12 8h.01"/>
                </svg>

                <span>
                    School official accounts cannot be created here, the
                    Ministry of Education issues them. Sign in with National
                    Identity Certificate (NIC) Number.
                </span>
            </div>

            <!-- Login form -->
            <form id="loginForm" novalidate>

                <div class="form-group">
                    <div class="form-label-row">
                        <label for="identityInput"
                               class="form-label"
                               id="identityLabel">
                            National Identity Card (NIC) number
                        </label>
                    </div>

                    <div class="input-wrapper">
                        <input type="text"
                               id="identityInput"
                               class="form-input"
                               placeholder="199012345678"
                               autocomplete="username"
                               required>
                    </div>
                </div>

                <div class="form-group">
                    <div class="form-label-row">
                        <label for="passwordInput" class="form-label">
                            Password
                        </label>

                        <a href="<?= htmlspecialchars($forgotPasswordUrl, ENT_QUOTES, 'UTF-8') ?>"
                           class="forgot-link">
                            Forgot password?
                        </a>
                    </div>

                    <div class="input-wrapper">
                        <input type="password"
                               id="passwordInput"
                               class="form-input"
                               autocomplete="current-password"
                               required>

                        <button type="button"
                                class="toggle-password-btn"
                                id="togglePasswordBtn"
                                aria-label="Show password"
                                aria-pressed="false">

                            <svg id="eyeIcon"
                                 viewBox="0 0 24 24"
                                 width="19" height="19"
                                 fill="none" stroke="currentColor"
                                 stroke-width="2"
                                 stroke-linecap="round"
                                 stroke-linejoin="round"
                                 aria-hidden="true">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="checkbox-group">
                    <input type="checkbox"
                           id="rememberMe"
                           class="checkbox-input">

                    <label for="rememberMe" class="checkbox-label">
                        Keep me signed in on this device
                    </label>
                </div>

                <button type="submit" class="btn btn-primary submit-btn">
                    <span class="submit-btn-text">Sign in</span>
                    <!-- Keep the existing inline SVG arrow here -->
                </button>
            </form>

            <!-- Security notice -->
            <div class="security-notice">
                <svg class="security-icon"
                     viewBox="0 0 24 24"
                     width="16" height="16"
                     fill="none" stroke="currentColor"
                     stroke-width="2"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">
                    <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/>
                    <path d="m9 12 2 2 4-4"/>
                </svg>

                <span>
                    Never share your password. SAMS officers will not ask
                    for it by phone or SMS.
                </span>
            </div>

        </section>

        <p class="auth-bottom-subtext" id="authBottomSubtext">
            Don't have an account?
            <a href="<?= htmlspecialchars($registerUrl, ENT_QUOTES, 'UTF-8') ?>">
                Create one
            </a>
        </p>

    </main>

    <script src="<?= $frontendRoot ?>shared/js/services/api.js" defer></script>
    <script src="<?= $frontendRoot ?>shared/js/pages/login.js" defer></script>
</body>
</html>
