document.addEventListener('DOMContentLoaded', function () {

    var form = document.getElementById('verifyEmailForm');
    var nicInput = document.getElementById('nicInput');
    var codeInput = document.getElementById('codeInput');
    var errorBox = document.getElementById('verifyErrorMessage');
    var successBox = document.getElementById('verifySuccessMessage');
    var resendBtn = document.getElementById('resendCodeBtn');

    function showError(message) {
        successBox.style.display = 'none';
        errorBox.textContent = message;
        errorBox.style.display = 'block';
    }

    function showSuccess(message) {
        errorBox.style.display = 'none';
        successBox.textContent = message;
        successBox.style.display = 'block';
    }

    function clearMessages() {
        errorBox.style.display = 'none';
        successBox.style.display = 'none';
    }

    // Prefill the NIC the applicant just registered with, if we have it.
    var storedNic = sessionStorage.getItem('sams_pending_verification_nic');
    if (storedNic && nicInput) {
        nicInput.value = storedNic;
    }

    if (form) {
        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            clearMessages();

            var nic = nicInput.value.trim();
            var code = codeInput.value.trim();

            if (nic === '' || code === '') {
                showError('Enter your NIC and the verification code.');
                return;
            }

            var submitButton = form.querySelector('.submit-btn');
            if (submitButton) {
                submitButton.disabled = true;
            }

            try {
                var result = await window.SAMSApi.post('/api/auth/verify-email', {
                    nic: nic,
                    code: code
                });

                if (!result.success) {
                    showError(result.message || 'Verification failed. Please try again.');
                    if (submitButton) {
                        submitButton.disabled = false;
                    }
                    return;
                }

                sessionStorage.removeItem('sams_pending_verification_nic');
                showSuccess(result.message || 'Email verified. Redirecting to sign in...');

                setTimeout(function () {
                    window.location.href = '/login?verified=1';
                }, 1500);

            } catch (networkError) {
                console.error(networkError);
                showError(
                    (networkError.data && networkError.data.message) ||
                    'Could not reach the server. Check your connection and try again.'
                );
                if (submitButton) {
                    submitButton.disabled = false;
                }
            }
        });
    }

    if (resendBtn) {
        resendBtn.addEventListener('click', async function () {
            clearMessages();

            var nic = nicInput.value.trim();
            if (nic === '') {
                showError('Enter your NIC first, then request a new code.');
                return;
            }

            resendBtn.disabled = true;

            try {
                var result = await window.SAMSApi.post('/api/auth/resend-verification', { nic: nic });

                if (!result.success) {
                    showError(result.message || 'Could not resend the code. Please try again.');
                } else {
                    showSuccess(result.message || 'A new code has been sent.');
                }

            } catch (networkError) {
                console.error(networkError);
                showError(
                    (networkError.data && networkError.data.message) ||
                    'Could not reach the server. Check your connection and try again.'
                );
            } finally {
                resendBtn.disabled = false;
            }
        });
    }

});
