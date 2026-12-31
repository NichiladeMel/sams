document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    // ---------------------------------------------------------------
    // Element references
    // ---------------------------------------------------------------
    const stepPanels = [...document.querySelectorAll('.step-panel')];
    const stepDots = [...document.querySelectorAll('.step-dot')];
    const authBottomSubtext = document.getElementById('authBottomSubtext');

    const tabEmail = document.getElementById('tabEmail');
    const tabPhone = document.getElementById('tabPhone');
    const contactLabel = document.getElementById('contactLabel');
    const contactInput = document.getElementById('contactInput');
    const methodForm = document.getElementById('methodForm');
    const methodErrorMessage = document.getElementById('methodErrorMessage');

    const maskedContact = document.getElementById('maskedContact');
    const otpForm = document.getElementById('otpForm');
    const otpBoxes = [...document.querySelectorAll('.otp-box')];
    const otpErrorMessage = document.getElementById('otpErrorMessage');
    const resendBtn = document.getElementById('resendBtn');
    const resendTimerText = document.getElementById('resendTimerText');
    const resendCountdown = document.getElementById('resendCountdown');
    const changeContactBtn = document.getElementById('changeContactBtn');

    const resetForm = document.getElementById('resetForm');
    const resetErrorMessage = document.getElementById('resetErrorMessage');
    const newPasswordInput = document.getElementById('newPasswordInput');
    const confirmNewPasswordInput = document.getElementById('confirmNewPasswordInput');

    const toggleNewPasswordBtn = document.getElementById('toggleNewPasswordBtn');
    const toggleConfirmNewPasswordBtn = document.getElementById('toggleConfirmNewPasswordBtn');
    const eyeIconNew = document.getElementById('eyeIconNew');
    const eyeIconConfirmNew = document.getElementById('eyeIconConfirmNew');

    // Stop safely if this script is accidentally loaded on another page.
    if (
        !methodForm ||
        !otpForm ||
        !resetForm ||
        !contactInput ||
        otpBoxes.length !== 6
    ) {
        return;
    }

    let currentMethod = 'email';
    let resendIntervalId = null;
    let submittedEmail = '';

    const RESEND_SECONDS = 30;

    // ---------------------------------------------------------------
    // Backend calls
    // ---------------------------------------------------------------
    async function postJson(url, body) {
        const response = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body)
        });

        const data = await response.json();
        return { ok: response.ok, status: response.status, data };
    }

    // ---------------------------------------------------------------
    // Shared helpers
    // ---------------------------------------------------------------
    function showError(element, message) {
        if (!element) return;

        element.textContent = message;
        element.hidden = false;
        element.style.display = 'block';
    }

    function clearError(element) {
        if (!element) return;

        element.textContent = '';
        element.hidden = true;
        element.style.display = 'none';
    }

    function stopResendTimer() {
        if (resendIntervalId !== null) {
            clearInterval(resendIntervalId);
            resendIntervalId = null;
        }
    }

    // ---------------------------------------------------------------
    // Step navigation
    // ---------------------------------------------------------------
    function goToStep(stepNumber) {
        stepPanels.forEach((panel) => {
            panel.hidden = Number(panel.dataset.step) !== stepNumber;
        });

        stepDots.forEach((dot) => {
            const dotNumber = Number(dot.dataset.dot);

            dot.classList.toggle('active', dotNumber === stepNumber);
            dot.classList.toggle('done', dotNumber < stepNumber);
        });

        if (authBottomSubtext) {
            authBottomSubtext.style.display =
                stepNumber === 4 ? 'none' : 'block';
        }

        const activePanel = stepPanels.find(
            (panel) => Number(panel.dataset.step) === stepNumber
        );

        const firstField = activePanel
            ? activePanel.querySelector('input, button, a')
            : null;

        if (firstField) {
            firstField.focus();
        }
    }

    // ---------------------------------------------------------------
    // Step 1: choose email or phone
    // ---------------------------------------------------------------
    function setMethod(method) {
        currentMethod = method;
        contactInput.value = '';

        clearError(methodErrorMessage);

        const isEmail = method === 'email';

        tabEmail.classList.toggle('active', isEmail);
        tabPhone.classList.toggle('active', !isEmail);

        tabEmail.setAttribute('aria-pressed', String(isEmail));
        tabPhone.setAttribute('aria-pressed', String(!isEmail));

        contactLabel.textContent = isEmail
            ? 'Email address'
            : 'Phone number';

        contactInput.type = isEmail ? 'email' : 'tel';
        contactInput.placeholder = isEmail
            ? 'you@example.com'
            : '0771234567';

        contactInput.autocomplete = isEmail ? 'email' : 'tel';
        contactInput.inputMode = isEmail ? 'email' : 'tel';
    }

    tabEmail?.addEventListener('click', () => setMethod('email'));
    tabPhone?.addEventListener('click', () => setMethod('phone'));

    function isValidEmail(value) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
    }

    function normalizePhone(value) {
        return value.replace(/[\s()-]/g, '');
    }

    function isValidPhone(value) {
        return /^0?\d{9,10}$/.test(normalizePhone(value));
    }

    function maskEmail(value) {
        const separatorIndex = value.lastIndexOf('@');

        if (separatorIndex < 1) {
            return value;
        }

        const username = value.slice(0, separatorIndex);
        const domain = value.slice(separatorIndex + 1);
        const visiblePart = username.slice(0, Math.min(2, username.length));
        const hiddenCount = Math.max(2, username.length - visiblePart.length);

        return `${visiblePart}${'*'.repeat(hiddenCount)}@${domain}`;
    }

    function maskPhone(value) {
        const digits = normalizePhone(value);

        if (digits.length <= 4) {
            return '*'.repeat(digits.length);
        }

        return `${digits.slice(0, 3)} ${'*'.repeat(
            Math.max(1, digits.length - 5)
        )}${digits.slice(-2)}`;
    }

    methodForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearError(methodErrorMessage);

        const value = contactInput.value.trim();

        if (currentMethod === 'email' && !isValidEmail(value)) {
            showError(
                methodErrorMessage,
                'Please enter a valid email address.'
            );
            contactInput.focus();
            return;
        }

        if (currentMethod === 'phone') {
            showError(
                methodErrorMessage,
                'Phone-based reset is not available yet. Please use email.'
            );
            return;
        }

        const submitButton = methodForm.querySelector('.submit-btn');
        if (submitButton) submitButton.disabled = true;

        try {
            const { ok, data } = await postJson('/api/auth/forgot-password', { email: value });
            if (!ok || !data.success) {
                showError(methodErrorMessage, data.message || 'Something went wrong. Please try again.');
                return;
            }
        } catch (networkError) {
            console.error(networkError);
            showError(methodErrorMessage, 'Could not reach the server. Check your connection and try again.');
            return;
        } finally {
            if (submitButton) submitButton.disabled = false;
        }

        submittedEmail = value;

        if (maskedContact) {
            maskedContact.textContent = maskEmail(value);
        }

        resetOtpBoxes();
        clearError(otpErrorMessage);

        goToStep(2);
        startResendTimer();
    });

    // ---------------------------------------------------------------
    // Step 2: OTP input
    // ---------------------------------------------------------------
    function resetOtpBoxes() {
        otpBoxes.forEach((box) => {
            box.value = '';
        });
    }

    otpBoxes.forEach((box, index) => {
        box.addEventListener('input', () => {
            // Keep only one numeric digit in each box.
            box.value = box.value.replace(/\D/g, '').slice(0, 1);

            clearError(otpErrorMessage);

            if (box.value && index < otpBoxes.length - 1) {
                otpBoxes[index + 1].focus();
            }
        });

        box.addEventListener('keydown', (event) => {
            if (
                event.key === 'Backspace' &&
                !box.value &&
                index > 0
            ) {
                otpBoxes[index - 1].focus();
            }

            if (event.key === 'ArrowLeft' && index > 0) {
                event.preventDefault();
                otpBoxes[index - 1].focus();
            }

            if (
                event.key === 'ArrowRight' &&
                index < otpBoxes.length - 1
            ) {
                event.preventDefault();
                otpBoxes[index + 1].focus();
            }
        });

        box.addEventListener('paste', (event) => {
            event.preventDefault();

            const pastedDigits = (
                event.clipboardData?.getData('text') || ''
            ).replace(/\D/g, '').slice(0, otpBoxes.length);

            if (!pastedDigits) return;

            // Fill from the first OTP box when a full code is pasted.
            const startIndex = pastedDigits.length === otpBoxes.length
                ? 0
                : index;

            // Clear the affected boxes before inserting the pasted digits.
            for (let i = startIndex; i < otpBoxes.length; i += 1) {
                otpBoxes[i].value = '';
            }

            [...pastedDigits].forEach((digit, offset) => {
                const targetIndex = startIndex + offset;

                if (targetIndex < otpBoxes.length) {
                    otpBoxes[targetIndex].value = digit;
                }
            });

            clearError(otpErrorMessage);

            const nextIndex = Math.min(
                startIndex + pastedDigits.length,
                otpBoxes.length - 1
            );

            otpBoxes[nextIndex].focus();
        });
    });

    // ---------------------------------------------------------------
    // OTP resend countdown
    // ---------------------------------------------------------------
    function updateCountdownText(seconds) {
        const minutes = Math.floor(seconds / 60);
        const remainingSeconds = seconds % 60;

        if (resendCountdown) {
            resendCountdown.textContent =
                `${minutes}:${String(remainingSeconds).padStart(2, '0')}`;
        }
    }

    function startResendTimer() {
        stopResendTimer();

        let remaining = RESEND_SECONDS;

        if (resendBtn) {
            resendBtn.disabled = true;
        }

        if (resendTimerText) {
            resendTimerText.style.display = 'inline';
        }

        updateCountdownText(remaining);

        resendIntervalId = setInterval(() => {
            remaining -= 1;
            updateCountdownText(Math.max(remaining, 0));

            if (remaining <= 0) {
                stopResendTimer();

                if (resendTimerText) {
                    resendTimerText.style.display = 'none';
                }

                if (resendBtn) {
                    resendBtn.disabled = false;
                }
            }
        }, 1000);
    }

    resendBtn?.addEventListener('click', async () => {
        resetOtpBoxes();
        clearError(otpErrorMessage);

        try {
            const { ok, data } = await postJson('/api/auth/resend-password-reset', { email: submittedEmail });
            if (!ok || !data.success) {
                showError(otpErrorMessage, data.message || 'Could not resend the code. Please try again.');
                return;
            }
        } catch (networkError) {
            console.error(networkError);
            showError(otpErrorMessage, 'Could not reach the server. Check your connection and try again.');
            return;
        }

        otpBoxes[0].focus();
        startResendTimer();
    });

    let confirmedCode = '';

    otpForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearError(otpErrorMessage);

        const code = otpBoxes.map((box) => box.value).join('');

        if (!/^\d{6}$/.test(code)) {
            showError(
                otpErrorMessage,
                'Please enter the complete 6-digit code.'
            );
            otpBoxes.find((box) => !box.value)?.focus();
            return;
        }

        const submitButton = otpForm.querySelector('.submit-btn');
        if (submitButton) submitButton.disabled = true;

        try {
            const { ok, data } = await postJson('/api/auth/verify-password-reset-code', {
                email: submittedEmail,
                code
            });

            if (!ok || !data.success) {
                showError(otpErrorMessage, data.message || 'Incorrect or expired code.');
                return;
            }
        } catch (networkError) {
            console.error(networkError);
            showError(otpErrorMessage, 'Could not reach the server. Check your connection and try again.');
            return;
        } finally {
            if (submitButton) submitButton.disabled = false;
        }

        confirmedCode = code;
        stopResendTimer();

        clearError(resetErrorMessage);

        newPasswordInput.value = '';
        confirmNewPasswordInput.value = '';

        goToStep(3);
    });

    changeContactBtn?.addEventListener('click', () => {
        stopResendTimer();
        clearError(otpErrorMessage);
        clearError(methodErrorMessage);

        goToStep(1);
    });

    // ---------------------------------------------------------------
    // Step 3: new password
    // ---------------------------------------------------------------
    function setupPasswordToggle(button, input, icon, visibleLabel, hiddenLabel) {
        if (!button || !input || !icon) return;

        button.addEventListener('click', () => {
            const shouldShowPassword = input.type === 'password';

            input.type = shouldShowPassword ? 'text' : 'password';

            icon.classList.toggle('fa-eye', !shouldShowPassword);
            icon.classList.toggle('fa-eye-slash', shouldShowPassword);

            button.setAttribute(
                'aria-label',
                shouldShowPassword ? hiddenLabel : visibleLabel
            );

            button.setAttribute(
                'aria-pressed',
                String(shouldShowPassword)
            );
        });
    }

    setupPasswordToggle(
        toggleNewPasswordBtn,
        newPasswordInput,
        eyeIconNew,
        'Show password',
        'Hide password'
    );

    setupPasswordToggle(
        toggleConfirmNewPasswordBtn,
        confirmNewPasswordInput,
        eyeIconConfirmNew,
        'Show confirm password',
        'Hide confirm password'
    );

    function isStrongEnough(value) {
        return (
            value.length >= 8 &&
            /[A-Za-z]/.test(value) &&
            /\d/.test(value)
        );
    }

    resetForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearError(resetErrorMessage);

        const newPassword = newPasswordInput.value;
        const confirmPassword = confirmNewPasswordInput.value;

        if (!isStrongEnough(newPassword)) {
            showError(
                resetErrorMessage,
                'Password must be at least 8 characters and include a letter and a number.'
            );
            newPasswordInput.focus();
            return;
        }

        if (newPassword !== confirmPassword) {
            showError(
                resetErrorMessage,
                'Passwords do not match.'
            );
            confirmNewPasswordInput.focus();
            return;
        }

        const submitButton = resetForm.querySelector('.submit-btn');
        if (submitButton) submitButton.disabled = true;

        try {
            const { ok, data } = await postJson('/api/auth/reset-password', {
                email: submittedEmail,
                code: confirmedCode,
                newPassword,
                confirmPassword
            });

            if (!ok || !data.success) {
                showError(resetErrorMessage, data.message || 'Could not reset your password. Please try again.');
                return;
            }
        } catch (networkError) {
            console.error(networkError);
            showError(resetErrorMessage, 'Could not reach the server. Check your connection and try again.');
            return;
        } finally {
            if (submitButton) submitButton.disabled = false;
        }

        goToStep(4);
    });

    // Ensure the initial UI starts in a clean state.
    clearError(methodErrorMessage);
    clearError(otpErrorMessage);
    clearError(resetErrorMessage);

    console.log('SAMS Forgot Password page logic initialized.');
});