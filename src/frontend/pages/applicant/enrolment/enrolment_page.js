/**
 * Enrolment Confirmation Flow Logic
 * Handles the state transitions: Initial -> Modal -> Success
 */
document.addEventListener('DOMContentLoaded', () => {
    
    // 1. Mobile Sidebar Toggle (Standard behavior)
    const mobileToggleBtn = document.getElementById('mobileToggle');
    const sidebar = document.getElementById('sidebar');
    
    if (mobileToggleBtn && sidebar) {
        mobileToggleBtn.addEventListener('click', () => {
            if(sidebar.style.display === 'flex') {
                sidebar.style.display = 'none';
            } else {
                sidebar.style.display = 'flex';
                sidebar.style.position = 'fixed';
                sidebar.style.height = '100vh';
                sidebar.style.zIndex = '100';
            }
        });
    }

    // 2. State Management Elements
    const viewInitial = document.getElementById('initialStateView');
    const viewSuccess = document.getElementById('successStateView');
    
    const modalConfirm = document.getElementById('confirmModal');
    const modalDecline = document.getElementById('declineModal');
    
    // 3. Action Buttons (Open Modals)
    const btnOpenConfirm = document.getElementById('btnOpenConfirm');
    const btnOpenDecline = document.getElementById('btnOpenDecline');
    
    // Open Confirm Modal
    if (btnOpenConfirm) {
        btnOpenConfirm.addEventListener('click', () => {
            modalConfirm.classList.remove('hidden');
        });
    }

    // Open Decline Modal
    if (btnOpenDecline) {
        btnOpenDecline.addEventListener('click', () => {
            modalDecline.classList.remove('hidden');
        });
    }

    // 4. Close Modal Buttons (Generic)
    const closeButtons = document.querySelectorAll('.close-modal');
    closeButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            modalConfirm.classList.add('hidden');
            modalDecline.classList.add('hidden');
        });
    });

    // 5. Submit Actions inside Modals
    const btnSubmitConfirm = document.getElementById('btnSubmitConfirm');
    const btnSubmitDecline = document.getElementById('btnSubmitDecline');

    // Handle "Confirm" Submission -> Move to Success State
    if (btnSubmitConfirm) {
        btnSubmitConfirm.addEventListener('click', () => {
            // Hide Modal
            modalConfirm.classList.add('hidden');
            // Hide Initial State
            viewInitial.classList.add('hidden');
            // Show Success State
            viewSuccess.classList.remove('hidden');
            
            // Optional: Scroll to top smoothly
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    // Handle "Decline" Submission -> (Demo behavior)
    if (btnSubmitDecline) {
        btnSubmitDecline.addEventListener('click', () => {
            modalDecline.classList.add('hidden');
            // For the purpose of the prototype, just show an alert. 
            // In a real app, this would route to a 'Declined' view or back to the dashboard.
            alert('Offer declined successfully. Your application status has been updated.');
            // Optionally redirect here: window.location.href = 'dashboard.html';
        });
    }
});