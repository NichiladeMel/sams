/**
 * SAMS Login Page Script (login.js)
 * Handles dynamic tab switching between Parent/Guardian and School Official modes,
 * password toggle, and navigation.
 */

document.addEventListener('DOMContentLoaded', () => {
    // Elements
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

    let currentMode = 'parent'; // 'parent' or 'official'

    // ----------------------------------------------------------------------
    // 1. TAB SWITCHING LOGIC
    // ----------------------------------------------------------------------
    function setMode(mode) {
        currentMode = mode;

        if (mode === 'parent') {
            tabParent.classList.add('active');
            tabOfficial.classList.remove('active');

            amberNoticeBox.classList.remove('visible');

            identityLabel.textContent = 'National Identity Card or mobile number';
            identityInput.placeholder = '199012345678 or 07712345678';
            identityInput.type = 'text';

            authBottomSubtext.innerHTML = 'Don\'t have an account? <a href="register.html">Create one</a>';
        } else if (mode === 'official') {
            tabOfficial.classList.add('active');
            tabParent.classList.remove('active');

            amberNoticeBox.classList.add('visible');

            identityLabel.textContent = 'Official email address';
            identityInput.placeholder = 'name@moe.gov.lk';
            identityInput.type = 'email';

            authBottomSubtext.textContent = 'School official accounts are issued by your zonal education office.';
        }
    }

    if (tabParent) {
        tabParent.addEventListener('click', () => setMode('parent'));
    }

    if (tabOfficial) {
        tabOfficial.addEventListener('click', () => setMode('official'));
    }

    // ----------------------------------------------------------------------
    // 2. TOGGLE PASSWORD VISIBILITY
    // ----------------------------------------------------------------------
    if (togglePasswordBtn && passwordInput && eyeIcon) {
        togglePasswordBtn.addEventListener('click', () => {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';

            // Toggle SVG icon paths between open eye & slash eye
            if (isPassword) {
                // Open Eye Icon
                eyeIcon.innerHTML = `
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                `;
            } else {
                // Eye Off / Password Hidden Icon
                eyeIcon.innerHTML = `
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                    <line x1="1" y1="1" x2="23" y2="23"></line>
                `;
            }
        });
    }

    // ----------------------------------------------------------------------
    // 3. FORM SUBMISSION REDIRECTION
    // ----------------------------------------------------------------------
    if (loginForm) {
        loginForm.addEventListener('submit', (e) => {
            e.preventDefault();
            
            if (currentMode === 'parent') {
                window.location.href = 'pages/applicant/applications/applications_page.html';
            } else {
                window.location.href = 'pages/admin/index.html';
            }
        });
    }

    console.log('SAMS Login Page logic initialized.');
});

