<header class="top-header">
    <div class="header-container">
        <a href="/"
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

        <a href="/"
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

<main class="auth-wrapper">

    <div class="auth-header">
        <h1 class="auth-title">Verify your email</h1>
        <p class="auth-subtitle">
            We sent a 6-digit code to the email address you registered with.
            Enter it below to activate your account.
        </p>
    </div>

    <section class="auth-card" aria-label="Verify email form">

        <div id="verifySuccessMessage"
                class="form-success-message"
                role="status"
                style="display: none;"></div>

        <div id="verifyErrorMessage"
                class="form-error-message"
                role="alert"
                aria-live="polite"
                style="display: none;"></div>

        <form id="verifyEmailForm" novalidate>

            <div class="form-group">
                <label for="nicInput" class="form-label">
                    National Identity Card (NIC) number
                </label>

                <div class="input-wrapper">
                    <input type="text"
                            id="nicInput"
                            class="form-input"
                            placeholder="199012345678"
                            autocomplete="username"
                            required>
                </div>
            </div>

            <div class="form-group">
                <label for="codeInput" class="form-label">
                    Verification code
                </label>

                <div class="input-wrapper">
                    <input type="text"
                            id="codeInput"
                            class="form-input"
                            placeholder="123456"
                            inputmode="numeric"
                            maxlength="6"
                            autocomplete="one-time-code"
                            required>
                </div>

                <span class="form-helper">
                    The code expires 15 minutes after it was sent.
                </span>
            </div>

            <button type="submit" class="btn btn-primary submit-btn">
                <span class="submit-btn-text">Verify email</span>
            </button>
        </form>

        <p class="auth-bottom-subtext">
            Didn't get a code?
            <button type="button" id="resendCodeBtn" class="forgot-link"
                    style="background:none;border:none;cursor:pointer;padding:0;">
                Resend code
            </button>
        </p>

    </section>

    <p class="auth-bottom-subtext">
        <a href="/login">Back to sign in</a>
    </p>

</main>
