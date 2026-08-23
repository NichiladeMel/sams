/**
 * Appeal Submission Logic
 * Handles interactive lists, character counting, and modal toggling.
 */
document.addEventListener('DOMContentLoaded', () => {
    
    // 1. Mobile Sidebar Toggle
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

    // 2. Interactive Radio List (Basis for Appeal)
    const radioRows = document.querySelectorAll('.radio-row');
    radioRows.forEach(row => {
        row.addEventListener('click', function() {
            // Remove selected class from all siblings
            const parentList = this.closest('.radio-list');
            parentList.querySelectorAll('.radio-row').forEach(r => r.classList.remove('selected'));
            
            // Add to clicked
            this.classList.add('selected');
            
            // Ensure radio is checked (browser handles this if wrapped in <label>, but good for safety)
            const input = this.querySelector('input[type="radio"]');
            if (input) input.checked = true;
        });
    });

    // 3. Interactive Checkbox List (Supporting Documents)
    const checkboxRows = document.querySelectorAll('.checkbox-row');
    checkboxRows.forEach(row => {
        // We listen to the change event on the input itself because the label handles the click natively
        const input = row.querySelector('input[type="checkbox"]');
        if (input) {
            input.addEventListener('change', function() {
                if (this.checked) {
                    row.classList.add('selected');
                } else {
                    row.classList.remove('selected');
                }
            });
        }
    });

    // 4. Textarea Character Count
    const appealText = document.getElementById('appealText');
    const charCount = document.getElementById('charCount');
    
    if (appealText && charCount) {
        appealText.addEventListener('input', function() {
            const length = this.value.length;
            charCount.textContent = `${length} / 1000`;
            
            // Optional: change color if approaching limit
            if (length >= 950) {
                charCount.classList.add('text-danger');
            } else {
                charCount.classList.remove('text-danger');
            }
        });
    }

    // 5. Modal Logic (Confirm Submission)
    const btnSubmitAppeal = document.getElementById('btnSubmitAppeal');
    const confirmModal = document.getElementById('confirmAppealModal');
    const btnFinalSubmit = document.getElementById('btnFinalSubmit');
    const closeButtons = document.querySelectorAll('.close-modal');

    // Open Modal
    if (btnSubmitAppeal && confirmModal) {
        btnSubmitAppeal.addEventListener('click', () => {
            confirmModal.classList.remove('hidden');
        });
    }

    // Close Modal triggers
    closeButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            confirmModal.classList.add('hidden');
        });
    });

    // Final Submit Action (Demo)
    if (btnFinalSubmit) {
        btnFinalSubmit.addEventListener('click', () => {
            confirmModal.classList.add('hidden');
            
            // Change the main button to show loading/success state for the demo
            btnSubmitAppeal.innerHTML = '<span class="icon">✓</span> Appeal Submitted';
            btnSubmitAppeal.classList.remove('btn-primary');
            btnSubmitAppeal.classList.add('bg-success', 'text-white');
            btnSubmitAppeal.style.pointerEvents = 'none'; // disable clicks
            
            alert('Appeal successfully submitted to the admissions board.');
        });
    }
});