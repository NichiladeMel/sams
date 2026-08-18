document.addEventListener('DOMContentLoaded', () => {
    
    // 1. Mobile Sidebar Toggle
    const mobileToggleBtn = document.getElementById('mobileToggle');
    const sidebar = document.querySelector('.sidebar');
    
    if (mobileToggleBtn && sidebar) {
        mobileToggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });
    }

    // 2. Form Interaction Demo: Toggle Switch logic
    // This allows visual tracking of the residential address toggle
    const addressToggle = document.querySelector('.toggle-switch input');
    
    if (addressToggle) {
        addressToggle.addEventListener('change', function() {
            if (this.checked) {
                console.log('Primary address linked to all applications.');
                // In production, this might lock/hide address fields in subsequent sections
            } else {
                console.log('Individual address required per application.');
            }
        });
    }

    // 3. Form Submission Simulation (Next Button)
    const btnNext = document.getElementById('btnNext');
    if (btnNext) {
        btnNext.addEventListener('click', (e) => {
            e.preventDefault();
            
            // Basic mock validation: Ensure religion and language selects have values
            const selects = document.querySelectorAll('select.form-control');
            let isValid = true;
            
            selects.forEach(select => {
                if(select.value === "") {
                    isValid = false;
                    select.style.borderColor = 'var(--danger)';
                } else {
                    select.style.borderColor = '#c6c6c6';
                }
            });

            if (isValid) {
                alert('Application Details Saved. Proceeding to Upload Documents.');
                // window.location.href = 'step5.html';
            } else {
                alert('Please ensure all required fields are filled out correctly.');
            }
        });
    }
});