/**
 * My Applications Page Logic
 * Handles sidebar mobile toggle and demo interaction for the delete button.
 */
document.addEventListener('DOMContentLoaded', () => {
    
    // 1. Mobile Sidebar Toggle
    const mobileToggleBtn = document.getElementById('mobileToggle');
    const sidebar = document.getElementById('sidebar');
    
    if (mobileToggleBtn && sidebar) {
        mobileToggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
            // Inline style for quick mobile testing if class toggle isn't enough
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

    // 2. Demo interaction: Delete Draft Button
    const deleteDraftBtn = document.getElementById('deleteDraftBtn');
    
    if (deleteDraftBtn) {
        deleteDraftBtn.addEventListener('click', function() {
            const confirmDelete = confirm('Are you sure you want to delete this draft application? This action cannot be undone.');
            if (confirmDelete) {
                // Find the parent card and remove it
                const draftCard = this.closest('.app-card');
                if (draftCard) {
                    draftCard.style.opacity = '0.5';
                    draftCard.style.pointerEvents = 'none';
                    setTimeout(() => {
                        draftCard.remove();
                    }, 300);
                }
            }
        });
    }

    const newApplicationBtn = document.getElementById('newApplicationBtn');
    if (newApplicationBtn) {
        newApplicationBtn.addEventListener('click', function() {
            // Redirect to the new application form page
            window.location.href = '../createApplication/selectChild/select_child_page.html';
        });
    }

    const viewDetailsBtn = document.getElementById('viewDetailsBtn');
    if (viewDetailsBtn) {
        viewDetailsBtn.addEventListener('click', function() {
            // Redirect to the application details page
            window.location.href = '../applicationDetail/application_detail_page.html';// edit from db
        });
    }
});