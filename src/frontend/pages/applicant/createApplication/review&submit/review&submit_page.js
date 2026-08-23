document.addEventListener('DOMContentLoaded', () => {
    
    // 1. Mobile Sidebar Toggle
    const mobileToggleBtn = document.getElementById('mobileToggle');
    const sidebar = document.querySelector('.sidebar');
    
    if (mobileToggleBtn && sidebar) {
        mobileToggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });
    }

    // 2. Submission Simulation (Toggle to Success State)
    const btnFinalSubmit = document.getElementById('btnFinalSubmit');
    const reviewState = document.getElementById('reviewState');
    const successState = document.getElementById('successState');
    
    if (btnFinalSubmit) {
        btnFinalSubmit.addEventListener('click', () => {
            
            // Optional: Show loading state on button before transitioning
            btnFinalSubmit.innerHTML = '⚙ Processing...';
            btnFinalSubmit.disabled = true;
            
            // Simulate network request delay
            setTimeout(() => {
                // Hide the entire review wrapper (including stepper and sidebar for this view)
                reviewState.classList.add('hidden');
                
                // Show the success container
                successState.classList.remove('hidden');
                
                // Scroll to top to ensure success message is visible
                window.scrollTo({ top: 0, behavior: 'smooth' });
                
            }, 800); 
        });
    }

    // 3. Edit Buttons Action (Prototype demo routing)
    const editBtns = document.querySelectorAll('.review-header .btn-text');
    editBtns.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const sectionTitle = e.target.closest('.review-header').querySelector('h3').textContent;
            console.log(`Navigating to edit: ${sectionTitle}`);
            alert(`Prototype: This would navigate back to the ${sectionTitle} step.`);
        });
    });
});