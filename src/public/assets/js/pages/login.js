document.addEventListener('DOMContentLoaded', function () {
    var tabParent = document.getElementById('tabParent');
    var tabOfficial = document.getElementById('tabOfficial');
    var amberNoticeBox = document.getElementById('amberNoticeBox');

    var identityLabel = document.getElementById('identityLabel');
    var identityInput = document.getElementById('identityInput');

    var passwordInput = document.getElementById('passwordInput');
    var togglePasswordBtn = document.getElementById('togglePasswordBtn');
    var eyeIcon = document.getElementById('eyeIcon');

    var loginForm = document.getElementById('loginForm');
    var authBottomSubtext = document.getElementById('authBottomSubtext');
    var registeredBanner = document.getElementById('registeredBanner');
    var errorBox = document.getElementById('loginErrorMessage');

    var registerUrl = '/register';

    var currentMode = 'parent';

    // -----------------------------------------------------
    // Messages
    // -----------------------------------------------------

    function showError(message) {
        errorBox.textContent = message;
        errorBox.style.display = 'block';
    }

    function clearError() {
        errorBox.textContent = '';
        errorBox.style.display = 'none';
    }

    // -----------------------------------------------------
    // Registration success notice
    // -----------------------------------------------------

    var params = new URLSearchParams(window.location.search);

    if (params.get('registered') === '1' && registeredBanner) {
        registeredBanner.style.display = 'block';
    }

    if (params.get('verified') === '1' && registeredBanner) {
        registeredBanner.textContent = 'Email verified, please sign in.';
        registeredBanner.style.display = 'block';
    }

    // -----------------------------------------------------
    // Parent / official account selection
    // -----------------------------------------------------

    function setMode(mode) {
        currentMode = mode;
        clearError();

        if (mode === 'parent') {
            tabParent.classList.add('active');
            tabOfficial.classList.remove('active');

            tabParent.setAttribute('aria-pressed', 'true');
            tabOfficial.setAttribute('aria-pressed', 'false');

            amberNoticeBox.classList.remove('visible');

            identityLabel.textContent =
                'National Identity Card (NIC) number';

            identityInput.placeholder = '199012345678';
            identityInput.type = 'text';

            authBottomSubtext.textContent = '';

            authBottomSubtext.appendChild(
                document.createTextNode("Don't have an account? ")
            );

            var registerLink = document.createElement('a');
            registerLink.href = registerUrl;
            registerLink.textContent = 'Create one';

            authBottomSubtext.appendChild(registerLink);

        } else if (mode === 'official') {
            tabOfficial.classList.add('active');
            tabParent.classList.remove('active');

            tabOfficial.setAttribute('aria-pressed', 'true');
            tabParent.setAttribute('aria-pressed', 'false');

            amberNoticeBox.classList.add('visible');

            identityLabel.textContent =
                'National Identity Card (NIC) number';

            identityInput.placeholder = '199012345678';
            identityInput.type = 'text';

            authBottomSubtext.textContent =
                'School official accounts are issued by your zonal education office.';
        }
    }

    if (tabParent) {
        tabParent.addEventListener('click', function () {
            setMode('parent');
        });
    }

    if (tabOfficial) {
        tabOfficial.addEventListener('click', function () {
            setMode('official');
        });
    }

    // -----------------------------------------------------
    // Password visibility
    // -----------------------------------------------------

    if (togglePasswordBtn && passwordInput && eyeIcon) {
        togglePasswordBtn.addEventListener('click', function () {
            var isPassword = passwordInput.type === 'password';

            if (isPassword) {
                passwordInput.type = 'text';
                togglePasswordBtn.setAttribute('aria-label', 'Hide password');
                togglePasswordBtn.setAttribute('aria-pressed', 'true');

                eyeIcon.innerHTML =
                    '<path d="M3 3l18 18"/>' +
                    '<path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>' +
                    '<path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a15.8 15.8 0 0 1-3 3.8"/>' +
                    '<path d="M6.6 6.6C3.6 8.5 2 12 2 12s3.5 7 10 7c1.2 0 2.3-.2 3.3-.6"/>';

            } else {
                passwordInput.type = 'password';
                togglePasswordBtn.setAttribute('aria-label', 'Show password');
                togglePasswordBtn.setAttribute('aria-pressed', 'false');

                eyeIcon.innerHTML =
                    '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/>' +
                    '<circle cx="12" cy="12" r="3"/>';
            }
        });
    }

    // -----------------------------------------------------
    // Login form submission
    // -----------------------------------------------------

    if (loginForm) {
        loginForm.addEventListener('submit', async function (event) {
            event.preventDefault();

            clearError();

            var nic = identityInput.value.trim();
            var password = passwordInput.value;

            var loginType = currentMode === 'parent'
                ? 'applicant'
                : 'official';

            if (nic === '' || password === '') {
                showError('Please enter both your NIC and password.');
                return;
            }

            var submitButton = loginForm.querySelector('.submit-btn');
            var submitButtonText = submitButton.querySelector('.submit-btn-text');

            submitButton.disabled = true;
            submitButtonText.textContent = 'Signing in...';

            try {
                var result = await window.SAMSApi.post(
                    '/api/auth/login',
                    {
                        nic: nic,
                        password: password,
                        loginType: loginType
                    },
                    // Required for the HttpOnly authentication cookie.
                    { credentials: 'include' }
                );

                if (!result.success) {
                    var resultData = result.data || {};

                    if (resultData.verification === 'pending') {
                        sessionStorage.setItem(
                            'sams_pending_verification_nic',
                            resultData.nic || nic
                        );
                        window.location.href = '/verify-email';
                        return;
                    }

                    showError(
                        result.message || 'Login failed. Please try again.'
                    );

                    submitButton.disabled = false;
                    submitButtonText.textContent = 'Sign in';
                    return;
                }

                // -------------------------------------------------
                // Applicant / parent login
                // -------------------------------------------------

                if (loginType === 'applicant') {
                    window.location.href =
                        '/applicant/dashboard';

                    return;
                }

                // -------------------------------------------------
                // School official login
                // -------------------------------------------------

                var data = result.data || {};
                var roles = data.roles || [];
                var role = roles.length > 0 ? roles[0] : null;

                switch (role) {
                    case 'platform_admin':
                        window.location.href = '/platform/dashboard';
                        return;

                    case 'institution_admin':
                        window.location.href = '/frontend/pages/institution-admin/ia-dashboard.html';
                        return;

                    case 'board_member':
                        var boards = data.boards || [];

                        if (boards.length === 0) {
                            showError(
                                'Your account is not yet assigned to a board. Contact your institution admin.'
                            );

                            submitButton.disabled = false;
                            submitButtonText.textContent = 'Sign in';
                            return;
                        }

                        sessionStorage.setItem(
                            'sams_boards',
                            JSON.stringify(boards)
                        );

                        sessionStorage.setItem(
                            'sams_current_board',
                            JSON.stringify(boards[0])
                        );

                        window.location.href = '/board/dashboard';
                        return;

                    default:
                        window.location.href =
                            '/frontend/pages/admin/index.html';
                        return;
                }

            } catch (networkError) {
                console.error('Login request error:', networkError);

                showError(
                    (networkError.data && networkError.data.message) ||
                    'Could not reach the server. Check your connection and try again.'
                );

                submitButton.disabled = false;
                submitButtonText.textContent = 'Sign in';
            }
        });
    }

    // Set the initial state of the account-type tabs.
    setMode('parent');

    console.log('SAMS Login Page logic initialized.');
});
