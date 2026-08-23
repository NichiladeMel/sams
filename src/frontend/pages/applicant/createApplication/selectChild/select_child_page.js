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

    // 2. Interactive Child Card Selection
    const childCards = document.querySelectorAll('.child-option-card');
    
    childCards.forEach(card => {
        // Skip interactions for disabled cards
        if (card.classList.contains('disabled-card')) return;

        // Listen for change events on the hidden radio inputs inside the label wrappers
        const radio = card.querySelector('input[type="radio"]');
        if (radio) {
            radio.addEventListener('change', function() {
                if (this.checked) {
                    // Remove selected class from all cards
                    childCards.forEach(c => c.classList.remove('selected'));
                    // Add selected class to the parent card of the checked radio
                    card.classList.add('selected');
                }
            });
        }
    });

    // 3. Next Button Form Submission (Demo)
    const btnNext = document.getElementById('btnNext');
    if (btnNext) {
        btnNext.addEventListener('click', () => {
            // Find which child is currently selected
            const selectedRadio = document.querySelector('input[name="child_selection"]:checked');
            if (selectedRadio) {
                console.log(`Proceeding with child ID: ${selectedRadio.value}`);
                alert('Success! Moving to Step 2: Select Schools.');
            } else {
                alert('Please select an eligible child to continue.');
            }
        });
    }
});