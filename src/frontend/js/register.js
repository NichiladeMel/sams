// src/frontend/js/register.js

// Handles the applicant registration form on register.html.
// Talks to POST /api/auth/register

const registerForm = document.getElementById('registerForm');
const errorBox = document.getElementById('registerErrorMessage');

function setupPasswordToggle(inputEl, buttonEl, iconEl) {
    if (!inputEl || !buttonEl || !iconEl) return;

    buttonEl.addEventListener('click', () => {
        const isPassword = inputEl.type === 'password';

        inputEl.type = isPassword ? 'text' : 'password';

        iconEl.classList.toggle('fa-eye', isPassword);
        iconEl.classList.toggle('fa-eye-slash', !isPassword);
    });
}

setupPasswordToggle(
    document.getElementById('passwordInput'),
    document.getElementById('togglePasswordBtn'),
    document.getElementById('eyeIconPassword')
);

setupPasswordToggle(
    document.getElementById('confirmPasswordInput'),
    document.getElementById('toggleConfirmPasswordBtn'),
    document.getElementById('eyeIconConfirm')
);

function showError(message) {
    errorBox.textContent = message;
    errorBox.style.display = 'block';
}

function clearError() {
    errorBox.textContent = '';
    errorBox.style.display = 'none';
}

function isValidNic(nic) {
    return /^([0-9]{9}[VvXx]|[0-9]{12})$/.test(nic);
}

function isValidPassword(password) {
    return password.length >= 8
        && /[A-Za-z]/.test(password)
        && /[0-9]/.test(password);
}

function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

function normalizePhoneNumber(rawInput) {
    const digitsOnly = rawInput.replace(/\D/g, '');

    if (/^07[0-9]{8}$/.test(digitsOnly)) {
        return digitsOnly;
    }

    if (/^7[0-9]{8}$/.test(digitsOnly)) {
        return '0' + digitsOnly;
    }

    return null;
}

registerForm.addEventListener('submit', async (event) => {
    event.preventDefault();

    clearError();

    const nic = document.getElementById('nicInput').value.trim();
    const fullName = document.getElementById('fullNameInput').value.trim();
    const rawPhone = document.getElementById('phoneInput').value.trim();
    const address = document.getElementById('addressInput').value.trim();
    const email = document.getElementById('emailInput').value.trim();
    const password = document.getElementById('passwordInput').value;
    const confirmPassword = document.getElementById('confirmPasswordInput').value;
    const termsAccepted = document.getElementById('termsCheck').checked;

    if (!isValidNic(nic)) {
        showError(
            'Enter a valid NIC — either 9 digits followed by V/X, or 12 digits.'
        );
        return;
    }

    let normalizedPhone = null;

    if (rawPhone !== '') {
        normalizedPhone = normalizePhoneNumber(rawPhone);

        if (normalizedPhone === null) {
            showError(
                'Enter a valid mobile number, e.g. 0771234567 or 771234567.'
            );
            return;
        }
    }

    if (email !== '' && !isValidEmail(email)) {
        showError('Enter a valid email address.');
        return;
    }

    if (normalizedPhone === null && email === '') {
        showError('Provide a phone number or an email address.');
        return;
    }

    if (password !== confirmPassword) {
        showError('Password and confirmation do not match.');
        return;
    }

    if (!isValidPassword(password)) {
        showError(
            'Password must be at least 8 characters and include a letter and a number.'
        );
        return;
    }

    if (!termsAccepted) {
        showError(
            'You must accept the terms of use and privacy policy.'
        );
        return;
    }

    const payload = {
        nic: nic,
        fullName: fullName,
        phone: normalizedPhone,
        address: address,
        email: email,
        password: password
    };

    const submitButton =
        registerForm.querySelector('.submit-btn');

    submitButton.disabled = true;

    try {

        const response = await fetch(
            '/api/auth/register',
            {
                method: 'POST',

                headers: {
                    'Content-Type': 'application/json'
                },

                body: JSON.stringify(payload)
            }
        );

        const result = await response.json();

        if (!response.ok || !result.success) {

            showError(
                result.message ||
                'Registration failed. Please try again.'
            );

            submitButton.disabled = false;

            return;
        }

        // When registration succeeds -> send user to login as the next step. (no auto login)
        window.location.href = 'login.html?registered=1';

    } catch (networkError) {

        console.error(networkError);

        showError(
            'Could not reach the server. Check your connection and try again.'
        );

        submitButton.disabled = false;
    }
});