/**
 * Login Page Logic
 * Handles password visibility and simulates the error state shown in Frame 2.
 */
document.addEventListener('DOMContentLoaded', () => {
    
    // 1. Password Visibility Toggle
    const togglePasswordBtn = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');

    if (togglePasswordBtn && passwordInput) {
        togglePasswordBtn.addEventListener('click', () => {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            // Toggle icon (optional visual feedback)
            togglePasswordBtn.textContent = type === 'password' ? '👁️' : '🙈';
        });
    }

    // 2. Simulate Error State (Frame 2 of Design)
    // For demonstration purposes, submitting the form will trigger the error state.
    const loginForm = document.getElementById('loginForm');
    const emailInput = document.getElementById('email');
    const errorAlert = document.getElementById('errorAlert');
    const warningAlert = document.getElementById('warningAlert');
    const submitBtn = document.getElementById('submitBtn');

    if (loginForm) {
        loginForm.addEventListener('submit', (e) => {
            e.preventDefault(); // Prevent actual form submission
            
            // Toggle Error States to match Frame 2
            errorAlert.classList.remove('hidden');
            warningAlert.classList.remove('hidden');
            
            // Apply invalid classes to inputs
            emailInput.classList.add('is-invalid');
            passwordInput.classList.add('is-invalid');
            
            // Update button text to match Frame 2
            submitBtn.innerHTML = '<span>➔</span> Try Again';
            
            console.log('Error state triggered for demonstration.');
        });
    }

    // Optional: Clear error state on input change
    [emailInput, passwordInput].forEach(input => {
        input.addEventListener('input', () => {
            input.classList.remove('is-invalid');
        });
    });
});