/**
 * School Public Page Interactions
 * Handles tab switching while strictly interacting with the semantic classes.
 */
document.addEventListener('DOMContentLoaded', () => {
    
    // Tab Switching Logic
    const tabs = document.querySelectorAll('.tabs-container .tab');
    const tabContents = document.querySelectorAll('.tab-content');

    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            // Remove active states
            tabs.forEach(t => t.classList.remove('active'));
            tabContents.forEach(c => c.classList.remove('active'));

            // Set current tab to active
            tab.classList.add('active');
            
            // Show corresponding content based on data-target attribute
            const targetId = tab.getAttribute('data-target');
            const targetContent = document.getElementById(targetId);
            
            if (targetContent) {
                targetContent.classList.add('active');
            }
        });
    });

    // Simple interaction for the "Close" button on the expanded view
    const closeBtn = document.querySelector('.btn-close');
    const expandedView = document.querySelector('.expanded-list-view');
    
    if (closeBtn && expandedView) {
        closeBtn.addEventListener('click', () => {
            expandedView.style.display = 'none';
        });
    }
});