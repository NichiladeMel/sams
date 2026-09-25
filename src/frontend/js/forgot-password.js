document.addEventListener('DOMContentLoaded', () => {
    // ------------------------------------------------------------------
    // Element references
    // ------------------------------------------------------------------
    const stepPanels = document.querySelectorAll('.step-panel');
    const stepDots = document.querySelectorAll('.step-dot');
    const authBottomSubtext = document.getElementById('authBottomSubtext');

    const tabEmail = document.getElementById('tabEmail');
    const tabPhone = document.getElementById('tabPhone');
    const contactLabel = document.getElementById('contactLabel');
    const contactInput = document.getElementById('contactInput');
    const methodForm = document.getElementById('methodForm');
    const methodErrorMessage = document.getElementById('methodErrorMessage');

    const maskedContact = document.getElementById('maskedContact');
    const otpForm = document.getElementById('otpForm');
    const otpBoxes = Array.from(document.querySelectorAll('.otp-box'));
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

    let currentMethod = 'email';
    let resendIntervalId = null;
    const RESEND_SECONDS = 30;

    // ------------------------------------------------------------------
    // Step navigation
    // ------------------------------------------------------------------
    function goToStep(stepNumber) {
        stepPanels.forEach(panel => {
            panel.hidden = Number(panel.dataset.step) !== stepNumber;
        });

        stepDots.forEach(dot => {
            const dotNumber = Number(dot.dataset.dot);
            dot.classList.toggle('active', dotNumber === stepNumber);
            dot.classList.toggle('done', dotNumber < stepNumber);
        });

        // Step 4 (success) has its own call to action, hide the "Sign in" subtext.
        if (authBottomSubtext) {
            authBottomSubtext.style.display = stepNumber === 4 ? 'none' : 'block';
        }

        const activePanel = document.querySelector(`.step-panel[data-step="${stepNumber}"]`);
        const firstField = activePanel ? activePanel.querySelector('input, button') : null;
        if (firstField) firstField.focus();
    }

    // ------------------------------------------------------------------
    // Step 1: choose method + enter contact
    // ------------------------------------------------------------------
    function showMethodError(message) {
        methodErrorMessage.textContent = message;
        methodErrorMessage.style.display = 'block';
    }

    function clearMethodError() {
        methodErrorMessage.textContent = '';
        methodErrorMessage.style.display = 'none';
    }

    function setMethod(method) {
        currentMethod = method;
        clearMethodError();
        contactInput.value = '';

        if (method === 'email') {
            tabEmail.classList.add('active');
            tabPhone.classList.remove('active');
            contactLabel.textContent = 'Email address';
            contactInput.type = 'email';
            contactInput.placeholder = 'you@example.com';
            contactInput.autocomplete = 'email';
        } else {
            tabPhone.classList.add('active');
            tabEmail.classList.remove('active');
            contactLabel.textContent = 'Phone number';
            contactInput.type = 'tel';
            contactInput.placeholder = '0771234567';
            contactInput.autocomplete = 'tel';
        }
    }

    tabEmail.addEventListener('click', () => setMethod('email'));
    tabPhone.addEventListener('click', () => setMethod('phone'));

    function isValidEmail(value) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
    }

    function isValidPhone(value) {
        return /^0?\d{9,10}$/.test(value.replace(/[\s-]/g, ''));
    }

    function maskEmail(value) {
        const [user, domain] = value.split('@');
        const visible = user.slice(0, 2);
        return `${visible}${'*'.repeat(Math.max(user.length - 2, 2))}@${domain}`;
    }

    function maskPhone(value) {
        const digits = value.replace(/[\s-]/g, '');
        return `${digits.slice(0, 3)} ${'*'.repeat(digits.length - 5)}${digits.slice(-2)}`;
    }

    methodForm.addEventListener('submit', (e) => {
        e.preventDefault();
        clearMethodError();

        const value = contactInput.value.trim();

        if (currentMethod === 'email' && !isValidEmail(value)) {
            showMethodError('Please enter a valid email address.');
            return;
        }

        if (currentMethod === 'phone' && !isValidPhone(value)) {
            showMethodError('Please enter a valid phone number.');
            return;
        }

        maskedContact.textContent = currentMethod === 'email' ? maskEmail(value) : maskPhone(value);

        resetOtpBoxes();
        clearOtpError();
        goToStep(2);
        startResendTimer();
    });

    // ------------------------------------------------------------------
    // Step 2: OTP entry
    // ------------------------------------------------------------------
    function showOtpError(message) {
        otpErrorMessage.textContent = message;
        otpErrorMessage.style.display = 'block';
    }

    function clearOtpError() {
        otpErrorMessage.textContent = '';
        otpErrorMessage.style.display = 'none';
    }

    function resetOtpBoxes() {
        otpBoxes.forEach(box => { box.value = ''; });
    }

    otpBoxes.forEach((box, index) => {
        box.addEventListener('input', () => {
            box.value = box.value.replace(/[^0-9]/g, '').slice(0, 1);
            clearOtpError();
            if (box.value && index < otpBoxes.length - 1) {
                otpBoxes[index + 1].focus();
            }
        });

        box.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !box.value && index > 0) {
                otpBoxes[index - 1].focus();
            }
        });

        box.addEventListener('paste', (e) => {
            e.preventDefault();
            const digits = (e.clipboardData.getData('text') || '').replace(/[^0-9]/g, '').split('');
            digits.slice(0, otpBoxes.length - index).forEach((digit, offset) => {
                otpBoxes[index + offset].value = digit;
            });
            const nextIndex = Math.min(index + digits.length, otpBoxes.length - 1);
            otpBoxes[nextIndex].focus();
        });
    });

    function startResendTimer() {
        let remaining = RESEND_SECONDS;
        resendBtn.disabled = true;
        resendTimerText.style.display = 'inline';
        updateCountdownText(remaining);

        clearInterval(resendIntervalId);
        resendIntervalId = setInterval(() => {
            remaining -= 1;
            if (remaining <= 0) {
                clearInterval(resendIntervalId);
                resendTimerText.style.display = 'none';
                resendBtn.disabled = false;
                return;
            }
            updateCountdownText(remaining);
        }, 1000);
    }

    function updateCountdownText(seconds) {
        const mins = Math.floor(seconds / 60);
        const secs = seconds % 60;
        resendCountdown.textContent = `${mins}:${String(secs).padStart(2, '0')}`;
    }

    resendBtn.addEventListener('click', () => {
        resetOtpBoxes();
        clearOtpError();
        otpBoxes[0].focus();
        startResendTimer();
    });

    otpForm.addEventListener('submit', (e) => {
        e.preventDefault();
        clearOtpError();

        const code = otpBoxes.map(box => box.value).join('');
        if (code.length < 6) {
            showOtpError('Please enter the complete 6-digit code.');
            return;
        }

        clearInterval(resendIntervalId);
        resetErrorMessage.style.display = 'none';
        newPasswordInput.value = '';
        confirmNewPasswordInput.value = '';
        goToStep(3);
    });

    changeContactBtn.addEventListener('click', () => {
        clearInterval(resendIntervalId);
        clearOtpError();
        goToStep(1);
    });

    // ------------------------------------------------------------------
    // Step 3: set new password
    // ------------------------------------------------------------------
    function showResetError(message) {
        resetErrorMessage.textContent = message;
        resetErrorMessage.style.display = 'block';
    }

    function clearResetError() {
        resetErrorMessage.textContent = '';
        resetErrorMessage.style.display = 'none';
    }

    function setupPasswordToggle(button, input, icon) {
        button.addEventListener('click', () => {
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            icon.classList.toggle('fa-eye', !isPassword);
            icon.classList.toggle('fa-eye-slash', isPassword);
        });
    }

    setupPasswordToggle(toggleNewPasswordBtn, newPasswordInput, eyeIconNew);
    setupPasswordToggle(toggleConfirmNewPasswordBtn, confirmNewPasswordInput, eyeIconConfirmNew);

    function isStrongEnough(value) {
        return value.length >= 8 && /[A-Za-z]/.test(value) && /[0-9]/.test(value);
    }

    resetForm.addEventListener('submit', (e) => {
        e.preventDefault();
        clearResetError();

        const newPassword = newPasswordInput.value;
        const confirmPassword = confirmNewPasswordInput.value;

        if (!isStrongEnough(newPassword)) {
            showResetError('Password must be at least 8 characters and include a letter and a number.');
            return;
        }

        if (newPassword !== confirmPassword) {
            showResetError('Passwords do not match.');
            return;
        }

        goToStep(4);
    });

    console.log('SAMS Forgot Password page logic initialized.');
});
