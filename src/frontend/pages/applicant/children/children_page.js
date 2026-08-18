/**
 * My Children Page Logic
 * Handles Modal Pop-up state and custom radio button styling.
 */
document.addEventListener('DOMContentLoaded', () => {
    
    // --- 1. Modal Toggle Logic ---
    const modal = document.getElementById('addChildModal');
    
    // Triggers that open the modal
    const openBtnTop = document.getElementById('openModalBtnTop');
    const openBtnCard = document.getElementById('addCardBtn');
    
    // Triggers that close the modal
    const closeBtn = document.getElementById('closeModalBtn');
    const cancelBtn = document.getElementById('cancelModalBtn');

    // Open function
    const openModal = () => {
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden'; // Prevent background scrolling
    };

    // Close function
    const closeModal = () => {
        modal.classList.add('hidden');
        document.body.style.overflow = ''; // Restore background scrolling
    };

    // Attach Open Listeners
    if (openBtnTop) openBtnTop.addEventListener('click', openModal);
    if (openBtnCard) openBtnCard.addEventListener('click', openModal);

    // Attach Close Listeners
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);

    // Close on overlay click (clicking outside the white box)
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            closeModal();
        }
    });

    // --- 2. Custom Radio Card Selection ---
    // This allows the male/female cards to style themselves when clicked
    const radioCards = document.querySelectorAll('.radio-card');
    
    radioCards.forEach(card => {
        card.addEventListener('click', function() {
            // Remove active class from all cards in this group
            const group = this.closest('.radio-card-group');
            group.querySelectorAll('.radio-card').forEach(c => c.classList.remove('active'));
            
            // Add active class to the clicked card
            this.classList.add('active');
            
            // Check the hidden radio input
            const input = this.querySelector('input[type="radio"]');
            if (input) input.checked = true;
        });
    });
});