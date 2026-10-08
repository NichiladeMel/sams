/**
 * SAMS Registration Page
 * Vanilla JavaScript
 *
 * Handles:
 * - Password visibility
 * - Registration validation
 * - Registration API submission
 * - Redirect to login after successful registration
 */

document.addEventListener('DOMContentLoaded', function () {

    var registerForm =
        document.getElementById('registerForm');

    var errorBox =
        document.getElementById('registerErrorMessage');


    // ----------------------------------------------------------------------
    // PASSWORD VISIBILITY
    // ----------------------------------------------------------------------

    function createEyeIcon() {
        return (
            '<svg width="18" height="18" viewBox="0 0 24 24" ' +
            'fill="none" stroke="currentColor" stroke-width="2" ' +
            'stroke-linecap="round" stroke-linejoin="round" ' +
            'aria-hidden="true">' +
                '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"></path>' +
                '<circle cx="12" cy="12" r="3"></circle>' +
            '</svg>'
        );
    }


    function createEyeOffIcon() {
        return (
            '<svg width="18" height="18" viewBox="0 0 24 24" ' +
            'fill="none" stroke="currentColor" stroke-width="2" ' +
            'stroke-linecap="round" stroke-linejoin="round" ' +
            'aria-hidden="true">' +
                '<path d="M3 3l18 18"></path>' +
                '<path d="M10.58 10.58a2 2 0 0 0 2.83 2.83"></path>' +
                '<path d="M9.88 5.09A10.94 10.94 0 0 1 12 5c6.5 0 10 7 10 7a17.4 17.4 0 0 1-3.12 4.11"></path>' +
                '<path d="M6.61 6.61C3.5 8.64 2 12 2 12s3.5 7 10 7a10.94 10.94 0 0 0 3.09-.44"></path>' +
            '</svg>'
        );
    }


    function setupPasswordToggle(
        inputEl,
        buttonEl
    ) {

        if (!inputEl || !buttonEl) {
            return;
        }

        buttonEl.addEventListener(
            'click',
            function () {

                var isPassword =
                    inputEl.type === 'password';

                if (isPassword) {
                    inputEl.type = 'text';

                    buttonEl.innerHTML =
                        createEyeOffIcon();

                    buttonEl.setAttribute(
                        'aria-label',
                        'Hide password'
                    );

                    buttonEl.setAttribute(
                        'aria-pressed',
                        'true'
                    );

                } else {

                    inputEl.type = 'password';

                    buttonEl.innerHTML =
                        createEyeIcon();

                    buttonEl.setAttribute(
                        'aria-label',
                        'Show password'
                    );

                    buttonEl.setAttribute(
                        'aria-pressed',
                        'false'
                    );
                }

            }
        );
    }


    setupPasswordToggle(
        document.getElementById('passwordInput'),
        document.getElementById('togglePasswordBtn')
    );


    setupPasswordToggle(
        document.getElementById('confirmPasswordInput'),
        document.getElementById('toggleConfirmPasswordBtn')
    );


    // ----------------------------------------------------------------------
    // ERROR HANDLING
    // ----------------------------------------------------------------------

    function showError(message) {

        if (!errorBox) {
            return;
        }

        errorBox.textContent = message;
        errorBox.style.display = 'block';
    }


    function clearError() {

        if (!errorBox) {
            return;
        }

        errorBox.textContent = '';
        errorBox.style.display = 'none';
    }


    // ----------------------------------------------------------------------
    // VALIDATION
    // ----------------------------------------------------------------------

    function isValidNic(nic) {

        return /^([0-9]{9}[VvXx]|[0-9]{12})$/.test(nic);
    }


    function isValidPassword(password) {

        return (
            password.length >= 8 &&
            /[A-Za-z]/.test(password) &&
            /[0-9]/.test(password)
        );
    }


    function isValidEmail(email) {

        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }


    function normalizePhoneNumber(rawInput) {

        var digitsOnly =
            rawInput.replace(/\D/g, '');


        if (/^07[0-9]{8}$/.test(digitsOnly)) {
            return digitsOnly;
        }


        if (/^7[0-9]{8}$/.test(digitsOnly)) {
            return '0' + digitsOnly;
        }


        return null;
    }


    // ----------------------------------------------------------------------
    // FORM SUBMISSION
    // ----------------------------------------------------------------------

    if (!registerForm) {
        return;
    }


    registerForm.addEventListener(
        'submit',
        async function (event) {

            event.preventDefault();

            clearError();


            var nic =
                document
                    .getElementById('nicInput')
                    .value
                    .trim();


            var fullName =
                document
                    .getElementById('fullNameInput')
                    .value
                    .trim();


            var rawPhone =
                document
                    .getElementById('phoneInput')
                    .value
                    .trim();


            var address =
                document
                    .getElementById('addressInput')
                    .value
                    .trim();


            var email =
                document
                    .getElementById('emailInput')
                    .value
                    .trim();


            var password =
                document
                    .getElementById('passwordInput')
                    .value;


            var confirmPassword =
                document
                    .getElementById('confirmPasswordInput')
                    .value;


            var termsAccepted =
                document
                    .getElementById('termsCheck')
                    .checked;


            // --------------------------------------------------------------
            // NIC
            // --------------------------------------------------------------

            if (!isValidNic(nic)) {

                showError(
                    'Enter a valid NIC — either 9 digits followed by V/X, or 12 digits.'
                );

                return;
            }


            // --------------------------------------------------------------
            // PHONE
            // --------------------------------------------------------------

            var normalizedPhone = null;

            if (rawPhone !== '') {

                normalizedPhone =
                    normalizePhoneNumber(rawPhone);


                if (normalizedPhone === null) {

                    showError(
                        'Enter a valid mobile number, e.g. 0771234567 or 771234567.'
                    );

                    return;
                }
            }


            // --------------------------------------------------------------
            // EMAIL
            // --------------------------------------------------------------

            if (
                email !== '' &&
                !isValidEmail(email)
            ) {

                showError(
                    'Enter a valid email address.'
                );

                return;
            }


            // --------------------------------------------------------------
            // PHONE OR EMAIL REQUIRED
            // --------------------------------------------------------------

            if (
                normalizedPhone === null &&
                email === ''
            ) {

                showError(
                    'Provide a phone number or an email address.'
                );

                return;
            }


            // --------------------------------------------------------------
            // PASSWORD MATCH
            // --------------------------------------------------------------

            if (password !== confirmPassword) {

                showError(
                    'Password and confirmation do not match.'
                );

                return;
            }


            // --------------------------------------------------------------
            // PASSWORD STRENGTH
            // --------------------------------------------------------------

            if (!isValidPassword(password)) {

                showError(
                    'Password must be at least 8 characters and include a letter and a number.'
                );

                return;
            }


            // --------------------------------------------------------------
            // TERMS
            // --------------------------------------------------------------

            if (!termsAccepted) {

                showError(
                    'You must accept the terms of use and privacy policy.'
                );

                return;
            }


            // --------------------------------------------------------------
            // REQUEST PAYLOAD
            // --------------------------------------------------------------

            var payload = {
                nic: nic,
                fullName: fullName,
                phone: normalizedPhone,
                address: address,
                email: email,
                password: password
            };


            var submitButton =
                registerForm.querySelector(
                    '.submit-btn'
                );


            if (submitButton) {
                submitButton.disabled = true;
            }


            // --------------------------------------------------------------
            // API REQUEST
            // --------------------------------------------------------------

            try {

                var response =
                    await fetch(
                        '/api/auth/register',
                        {
                            method: 'POST',

                            headers: {
                                'Content-Type':
                                    'application/json'
                            },

                            body:
                                JSON.stringify(payload)
                        }
                    );


                var result =
                    await response.json();


                if (
                    !response.ok ||
                    !result.success
                ) {

                    showError(
                        result.message ||
                        'Registration failed. Please try again.'
                    );


                    if (submitButton) {
                        submitButton.disabled = false;
                    }

                    return;
                }


                // ----------------------------------------------------------
                // SUCCESS
                // ----------------------------------------------------------

                window.location.href =
                    '/frontend/auth/login.php?registered=1';


            } catch (networkError) {

                console.error(networkError);

                showError(
                    'Could not reach the server. Check your connection and try again.'
                );


                if (submitButton) {
                    submitButton.disabled = false;
                }
            }

        }
    );

});
