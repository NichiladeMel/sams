/**
 * Application Detail Page Logic
 * Handles sidebar mobile toggle and a simple visual countdown tick.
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

    // 2. Visual Demo: Countdown Timer Tick
    // Just to make the UI feel slightly active, simulating the "11h 24m remaining"
    const countdownText = document.getElementById('countdownText');
    if (countdownText) {
        // Parse the initial string "11h 24m remaining"
        let hours = 11;
        let minutes = 24;

        // Decrease minute every 60 seconds (60000ms)
        setInterval(() => {
            if (minutes > 0) {
                minutes--;
            } else {
                if (hours > 0) {
                    hours--;
                    minutes = 59;
                }
            }
            countdownText.textContent = `${hours}h ${minutes}m remaining`;
        }, 60000); 
    }
});