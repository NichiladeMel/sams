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

    let currentMode = 'parent';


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


    if (togglePasswordBtn && passwordInput && eyeIcon) {
        togglePasswordBtn.addEventListener('click', () => {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';

            // Toggle icon between open eye & slash eye
            eyeIcon.classList.toggle('fa-eye', isPassword);
            eyeIcon.classList.toggle('fa-eye-slash', !isPassword);
        });
    }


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

