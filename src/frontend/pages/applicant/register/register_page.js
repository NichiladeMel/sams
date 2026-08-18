/**
 * Registration & Verification Logic
 * Handles component interactivity and view switching (Frame 1 -> Frame 2).
 */
document.addEventListener('DOMContentLoaded', () => {
    
    // 1. Segmented Control Logic
    const segments = document.querySelectorAll('.segmented-control .segment');
    segments.forEach(segment => {
        segment.addEventListener('click', (e) => {
            segments.forEach(s => s.classList.remove('active'));
            e.target.classList.add('active');
        });
    });

    // 2. Password Visibility Toggles
    const toggleBtns = document.querySelectorAll('.toggle-password');
    toggleBtns.forEach(btn => {
        btn.addEventListener('click', (e) => {
            const input = e.target.previousElementSibling;
            const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
            input.setAttribute('type', type);
            e.target.textContent = type === 'password' ? '👁️' : '🙈';
        });
    });

    // 3. View Switching (Simulating Registration Submission)
    const registrationForm = document.getElementById('registrationForm');
    const registerView = document.getElementById('registerView');
    const verifyView = document.getElementById('verifyView');
    const idInfoCard = document.getElementById('idInfoCard');
    
    const step1 = document.getElementById('step1');
    const step2 = document.getElementById('step2');

    if (registrationForm) {
        registrationForm.addEventListener('submit', (e) => {
            e.preventDefault(); // Prevent page reload
            
            // Hide Form, Show Verification (Frame 2)
            registerView.classList.add('hidden');
            verifyView.classList.remove('hidden');
            
            // Hide the ID info card as per Frame 2 design
            if(idInfoCard) idInfoCard.classList.add('hidden');

            // Update Stepper state
            // Mark step 1 as done (green checkmark style)
            step1.classList.remove('step-active');
            step1.classList.add('step-done');
            step1.querySelector('.step-indicator').innerHTML = '✓';
            
            // Mark step 2 as active (blue style)
            step2.classList.add('step-active');
            
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }
});