document.addEventListener('DOMContentLoaded', () => {
    const tabParent = document.getElementById('tabParent');
    const tabOfficial = document.getElementById('tabOfficial');
    const amberNoticeBox = document.getElementById('amberNoticeBox');

    const identityLabel = document.getElementById('identityLabel');
    const identityInput = document.getElementById('identityInput');

    const passwordInput = document.getElementById('passwordInput');
    const togglePasswordBtn = document.getElementById('togglePasswordBtn');
    const eyeIcon = document.getElementById('eyeIcon');

    const loginForm = document.getElementById('loginForm');
    const authBottomSubtext = document.getElementById('authBottomSubtext');
    const registeredBanner = document.getElementById('registeredBanner');
    const errorBox = document.getElementById('loginErrorMessage');

    let currentMode = 'parent';

    function showError(message) {
        errorBox.textContent = message;
        errorBox.style.display = 'block';
    }

    function clearError() {
        errorBox.textContent = '';
        errorBox.style.display = 'none';
    }

    // Show the "account created" banner if the user just registered.
    const params = new URLSearchParams(window.location.search);

    if (params.get('registered') === '1' && registeredBanner) {
        registeredBanner.style.display = 'block';
    }

    function setMode(mode) {
        currentMode = mode;

        if (mode === 'parent') {
            tabParent.classList.add('active');
            tabOfficial.classList.remove('active');

            amberNoticeBox.classList.remove('visible');

            identityLabel.textContent = 'National Identity Card (NIC) number';
            identityInput.placeholder = '199012345678';
            identityInput.type = 'text';

            authBottomSubtext.innerHTML =
                'Don\'t have an account? <a href="/sams/src/frontend/register.html">Create one</a>';

        } else if (mode === 'official') {
            tabOfficial.classList.add('active');
            tabParent.classList.remove('active');

            amberNoticeBox.classList.add('visible');

            identityLabel.textContent = 'National Identity Card (NIC) number';
            identityInput.placeholder = '199012345678';
            identityInput.type = 'text';

            authBottomSubtext.textContent =
                'School official accounts are issued by your zonal education office.';
        }
    }

    if (tabParent) {
        tabParent.addEventListener('click', () => setMode('parent'));
    }

    if (tabOfficial) {
        tabOfficial.addEventListener('click', () => setMode('official'));
    }

    if (togglePasswordBtn && passwordInput && eyeIcon) {
        togglePasswordBtn.addEventListener('click', () => {
            const isPassword = passwordInput.type === 'password';

            passwordInput.type = isPassword ? 'text' : 'password';

            // Toggle eye icon
            eyeIcon.classList.toggle('fa-eye', isPassword);
            eyeIcon.classList.toggle('fa-eye-slash', !isPassword);
        });
    }

    if (loginForm) {
        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            clearError();

            const nic = identityInput.value.trim();
            const password = passwordInput.value;

            const loginType =
                currentMode === 'parent'
                    ? 'applicant'
                    : 'official';

            if (nic === '' || password === '') {
                showError('Please enter both your NIC and password.');
                return;
            }

            const submitButton =
                loginForm.querySelector('.submit-btn');

            submitButton.disabled = true;

            try {

                // Correct API path for XAMPP project:
                // http://localhost/sams/src/api/auth/login
                const response = await fetch(
                    '/sams/src/api/auth/login',
                    {
                        method: 'POST',

                        headers: {
                            'Content-Type': 'application/json'
                        },

                        // Required for HttpOnly authentication cookie
                        credentials: 'include',

                        body: JSON.stringify({
                            nic,
                            password,
                            loginType
                        })
                    }
                );

                const result = await response.json();

                if (!response.ok || !result.success) {
                    showError(
                        result.message ||
                        'Login failed. Please try again.'
                    );

                    submitButton.disabled = false;
                    return;
                }

                // =========================================================
                // APPLICANT LOGIN
                // =========================================================

                if (loginType === 'applicant') {

                    window.location.href =
                        '/sams/src/frontend/pages/applicant/Dashboard/dashboard.html';

                }

                // =========================================================
                // OFFICIAL LOGIN
                // =========================================================

                else {

                    const role = result.data?.roles?.[0];

                    switch (role) {

                        case 'platform_admin':

                            window.location.href =
                                '/sams/src/frontend/pages/admin/index.html';

                            break;


                        case 'institution_admin':

                            window.location.href =
                                '/sams/src/frontend/pages/admin/index.html';

                            break;


                        case 'board_member': {

                            const boards =
                                result.data?.boards || [];

                            if (boards.length === 0) {

                                showError(
                                    'Your account is not yet assigned to a board. Contact your institution admin.'
                                );

                                submitButton.disabled = false;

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

                            window.location.href =
                                '/sams/src/frontend/pages/board/Dashboard/sams-dashboard-v2.html';

                            break;
                        }


                        default:

                            window.location.href =
                                '/sams/src/frontend/pages/admin/index.html';
                    }
                }

            } catch (networkError) {

                console.error(
                    'Login request error:',
                    networkError
                );

                showError(
                    'Could not reach the server. Check your connection and try again.'
                );

                submitButton.disabled = false;
            }
        });
    }

    console.log('SAMS Login Page logic initialized.');
});