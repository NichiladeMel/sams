/**
 * SAMS Register Account Page Script (register.js)
 * Handles password visibility toggles, form validation, and submission handlers.
 */

document.addEventListener('DOMContentLoaded', () => {
    // Password Elements
    const passwordInput = document.getElementById('passwordInput');
    const togglePasswordBtn = document.getElementById('togglePasswordBtn');
    const eyeIconPassword = document.getElementById('eyeIconPassword');

    // Confirm Password Elements
    const confirmPasswordInput = document.getElementById('confirmPasswordInput');
    const toggleConfirmPasswordBtn = document.getElementById('toggleConfirmPasswordBtn');
    const eyeIconConfirm = document.getElementById('eyeIconConfirm');

    const registerForm = document.getElementById('registerForm');

    /**
     * Helper to toggle password input type & eye icon SVG
     */
    function setupPasswordToggle(inputEl, buttonEl, svgEl) {
        if (!inputEl || !buttonEl || !svgEl) return;

        buttonEl.addEventListener('click', () => {
            const isPassword = inputEl.type === 'password';
            inputEl.type = isPassword ? 'text' : 'password';

            if (isPassword) {
                // Open Eye Icon
                svgEl.innerHTML = `
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                `;
            } else {
                // Eye Off Icon
                svgEl.innerHTML = `
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                    <line x1="1" y1="1" x2="23" y2="23"></line>
                `;
            }
        });
    }

    setupPasswordToggle(passwordInput, togglePasswordBtn, eyeIconPassword);
    setupPasswordToggle(confirmPasswordInput, toggleConfirmPasswordBtn, eyeIconConfirm);

    // Form Submission Handling
    if (registerForm) {
        registerForm.addEventListener('submit', (e) => {
            e.preventDefault();

            if (passwordInput.value !== confirmPasswordInput.value) {
                alert('Passwords do not match. Please verify your passwords.');
                return;
            }

            // Redirect to Login page upon successful account creation
            window.location.href = 'login.html';
        });
    }

    console.log('SAMS Register Page logic initialized.');
});

