/**
 * Notifications Page Logic
 * Handles mobile sidebar toggle and the "Mark all as read" functionality.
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

    // 2. Mark All As Read Logic
    const markAllReadBtn = document.getElementById('markAllReadBtn');
    const unreadItems = document.querySelectorAll('.notification-item.unread');
    const unreadPill = document.getElementById('unreadPill');
    const sidebarNotifBadge = document.getElementById('sidebarNotifBadge');

    if (markAllReadBtn) {
        markAllReadBtn.addEventListener('click', () => {
            
            // Remove unread classes and visual indicators from list items
            unreadItems.forEach(item => {
                item.classList.remove('unread');
                const dot = item.querySelector('.unread-dot');
                if (dot) {
                    dot.remove();
                }
            });

            // Hide the unread pill above the card
            if (unreadPill) {
                unreadPill.style.display = 'none';
            }

            // Hide the notification badge in the sidebar menu
            if (sidebarNotifBadge) {
                sidebarNotifBadge.style.display = 'none';
            }
            
            // Optional: Provide minimal visual feedback to the button itself
            markAllReadBtn.style.opacity = '0.5';
            markAllReadBtn.style.cursor = 'default';
            markAllReadBtn.textContent = 'All read';
        });
    }
});