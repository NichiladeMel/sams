/**
 * Application Flow Logic
 * Handles sidebar toggling and list item selection visual feedback.
 */
document.addEventListener('DOMContentLoaded', () => {
    
    // 1. Mobile Sidebar Toggle
    const mobileToggleBtn = document.getElementById('mobileToggle');
    const sidebar = document.getElementById('sidebar');
    
    if (mobileToggleBtn && sidebar) {
        mobileToggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });

        // Close when clicking outside on mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(e.target) && !mobileToggleBtn.contains(e.target)) {
                    sidebar.classList.remove('open');
                }
            }
        });
    }

    // 2. Interactive List Group Selection (Simulated Behavior)
    // Note: The HTML is already rendered with the first item 'selected'.
    // This script allows users to click other list items to see the hover/active states swap.
    const listItems = document.querySelectorAll('.list-group .list-item');
    const selectedDetailsCard = document.querySelector('.selected-school-details');
    
    if (listItems.length > 0 && selectedDetailsCard) {
        listItems.forEach(item => {
            item.addEventListener('click', function() {
                // Remove 'selected' class and checkmark from all items
                listItems.forEach(li => {
                    li.classList.remove('selected');
                    // Reset icon colors to muted/light
                    const icon = li.querySelector('.list-item-icon');
                    icon.className = 'list-item-icon bg-light text-muted';
                    // Reset text colors
                    li.querySelector('h4').classList.replace('text-primary', 'text-dark');
                    // Remove checkmark if exists
                    const action = li.querySelector('.list-item-action');
                    if (action) action.remove();
                });

                // Add 'selected' class to clicked item
                this.classList.add('selected');
                
                // Update icon colors to primary
                const icon = this.querySelector('.list-item-icon');
                icon.className = 'list-item-icon bg-primary text-white';
                
                // Update text color to primary
                this.querySelector('h4').classList.replace('text-dark', 'text-primary');

                // Add checkmark
                const checkmark = document.createElement('div');
                checkmark.className = 'list-item-action text-primary fw-bold';
                checkmark.textContent = '✓';
                this.appendChild(checkmark);

                // In a real app, clicking this would also update the data in the 
                // .selected-school-details card below it. For now, it just shows interaction.
            });
        });
    }
});