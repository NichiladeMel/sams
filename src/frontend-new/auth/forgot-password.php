<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Reset your SAMS account password securely.">
    <title>SAMS | Reset your password</title>

    <!-- Icons -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <!-- Shared CSS -->
    <link rel="stylesheet" href="../shared/css/base/variables.css">
    <link rel="stylesheet" href="../shared/css/base/reset.css">
    <link rel="stylesheet" href="../shared/css/utilities/layout.css">
    <link rel="stylesheet" href="../shared/css/components/buttons.css">

    <!-- Page CSS -->
    <link rel="stylesheet" href="../shared/css/pages/forgot-password.css">

    <!-- Page JavaScript -->
    <script src="../shared/js/pages/forgot-password.js" defer></script>
</head>
<body>

    <!-- Header -->
    <header class="top-header">
        <div class="header-container">
            <a href="../index.php" class="brand-logo" aria-label="SAMS home">
                <div class="brand-icon-box">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                </div>
                <span class="brand-title">SAMS</span>
            </a>

            <a href="login.php" class="back-home-link">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                <span>Back to login</span>
            </a>
        </div>
    </header>

    <!-- Main content -->
    <main class="auth-wrapper">

        <div class="auth-header">
            <h1 class="auth-title">Reset your password</h1>
            <p class="auth-subtitle">
                Verify your identity with a one-time code to set a new password.
            </p>
        </div>

        <div class="auth-card">

            <!-- Progress indicators -->
            <div class="step-progress" id="stepProgress" aria-label="Password reset progress">
                <span class="step-dot active" data-dot="1"></span>
                <span class="step-dot" data-dot="2"></span>
                <span class="step-dot" data-dot="3"></span>
                <span class="step-dot" data-dot="4"></span>
            </div>

            <!-- STEP 1: Contact method -->
            <section class="step-panel" id="stepMethod" data-step="1">
                <span class="tab-section-label">Send the code to my</span>

                <div class="tab-switcher-container">
                    <button
                        type="button"
                        class="tab-btn active"
                        id="tabEmail"
                        data-method="email"
                        aria-pressed="true"
                    >
                        <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                        <span>Email</span>
                    </button>

                    <button
                        type="button"
                        class="tab-btn"
                        id="tabPhone"
                        data-method="phone"
                        aria-pressed="false"
                    >
                        <i class="fa-solid fa-mobile-screen" aria-hidden="true"></i>
                        <span>Phone Number</span>
                    </button>
                </div>

                <div
                    id="methodErrorMessage"
                    class="form-error-message"
                    role="alert"
                    aria-live="polite"
                    hidden
                ></div>

                <form id="methodForm" novalidate>
                    <div class="form-group">
                        <div class="form-label-row">
                            <label for="contactInput" class="form-label" id="contactLabel">
                                Email address
                            </label>
                        </div>

                        <div class="input-wrapper">
                            <input
                                type="email"
                                id="contactInput"
                                class="form-input"
                                placeholder="you@example.com"
                                autocomplete="email"
                                required
                            >
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary submit-btn">
                        <span>Send OTP</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>
            </section>

            <!-- STEP 2: OTP verification -->
            <section class="step-panel" id="stepOtp" data-step="2" hidden>
                <p class="otp-instruction">
                    Enter the 6-digit code sent to
                    <strong id="maskedContact"></strong>
                </p>

                <div
                    id="otpErrorMessage"
                    class="form-error-message"
                    role="alert"
                    aria-live="polite"
                    hidden
                ></div>

                <form id="otpForm" novalidate>
                    <div class="otp-input-group" id="otpInputGroup">
                        <input type="text" inputmode="numeric" pattern="[0-9]*"
                            maxlength="1" class="otp-box" data-otp-index="0"
                            autocomplete="one-time-code" aria-label="Digit 1 of 6">

                        <input type="text" inputmode="numeric" pattern="[0-9]*"
                            maxlength="1" class="otp-box" data-otp-index="1"
                            aria-label="Digit 2 of 6">

                        <input type="text" inputmode="numeric" pattern="[0-9]*"
                            maxlength="1" class="otp-box" data-otp-index="2"
                            aria-label="Digit 3 of 6">

                        <input type="text" inputmode="numeric" pattern="[0-9]*"
                            maxlength="1" class="otp-box" data-otp-index="3"
                            aria-label="Digit 4 of 6">

                        <input type="text" inputmode="numeric" pattern="[0-9]*"
                            maxlength="1" class="otp-box" data-otp-index="4"
                            aria-label="Digit 5 of 6">

                        <input type="text" inputmode="numeric" pattern="[0-9]*"
                            maxlength="1" class="otp-box" data-otp-index="5"
                            aria-label="Digit 6 of 6">
                    </div>

                    <div class="otp-resend-row">
                        <span id="resendTimerText">
                            Resend code in
                            <span id="resendCountdown">0:30</span>
                        </span>

                        <button
                            type="button"
                            id="resendBtn"
                            class="resend-link"
                            disabled
                        >
                            Resend code
                        </button>
                    </div>

                    <button type="submit" class="btn btn-primary submit-btn">
                        <span>Verify code</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>

                <button type="button" class="link-btn" id="changeContactBtn">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    <span>Use a different email or phone number</span>
                </button>
            </section>

            <!-- STEP 3: New password -->
            <section class="step-panel" id="stepReset" data-step="3" hidden>
                <div
                    id="resetErrorMessage"
                    class="form-error-message"
                    role="alert"
                    aria-live="polite"
                    hidden
                ></div>

                <form id="resetForm" novalidate>
                    <div class="form-group">
                        <div class="form-label-row">
                            <label for="newPasswordInput" class="form-label">
                                New password
                            </label>
                        </div>

                        <div class="input-wrapper">
                            <input
                                type="password"
                                id="newPasswordInput"
                                class="form-input"
                                autocomplete="new-password"
                                required
                            >

                            <button
                                type="button"
                                class="toggle-password-btn"
                                id="toggleNewPasswordBtn"
                                aria-label="Show password"
                                aria-pressed="false"
                            >
                                <i id="eyeIconNew" class="fa-solid fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>

                        <span class="form-helper">
                            At least 8 characters, including a letter and a number.
                        </span>
                    </div>

                    <div class="form-group">
                        <div class="form-label-row">
                            <label for="confirmNewPasswordInput" class="form-label">
                                Confirm new password
                            </label>
                        </div>

                        <div class="input-wrapper">
                            <input
                                type="password"
                                id="confirmNewPasswordInput"
                                class="form-input"
                                autocomplete="new-password"
                                required
                            >

                            <button
                                type="button"
                                class="toggle-password-btn"
                                id="toggleConfirmNewPasswordBtn"
                                aria-label="Show confirm password"
                                aria-pressed="false"
                            >
                                <i id="eyeIconConfirmNew" class="fa-solid fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary submit-btn">
                        <span>Reset password</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>
            </section>

            <!-- STEP 4: Success -->
            <section class="step-panel" id="stepSuccess" data-step="4" hidden>
                <div class="success-icon-circle">
                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                </div>

                <h2 class="success-title">Password reset</h2>

                <p class="success-desc">
                    Your password has been changed successfully.
                    You can now sign in with your new password.
                </p>

                <a href="login.php" class="btn btn-primary submit-btn">
                    <span>Continue to login</span>
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            </section>

        </div>

        <p class="auth-bottom-subtext" id="authBottomSubtext">
            Remembered your password? <a href="login.php">Sign in</a>
        </p>

    </main>
</body>
</html>