document.addEventListener("DOMContentLoaded", () => {
    
    // Status filter chips change maduva logic
    const filterButtons = document.querySelectorAll('.chip-btn');
    
    filterButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            filterButtons.forEach(b => b.classList.remove('active'));
            e.currentTarget.classList.add('active');
            console.log("Filter selected:", e.currentTarget.textContent);
        });
    });

    // View buttons click event
    const viewButtons = document.querySelectorAll('.btn-view');
    viewButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            console.log("Applicant view button clicked.");
        });
    });
});