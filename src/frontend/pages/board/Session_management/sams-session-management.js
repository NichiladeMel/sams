document.addEventListener("DOMContentLoaded", () => {
    console.log("SAMS Session Management page loaded successfully.");

    // Set as writer button action handler
    const setWriterBtn = document.querySelector('.btn-primary-sm');
    if (setWriterBtn) {
        setWriterBtn.addEventListener('click', () => {
            alert("Session writer updated successfully!");
        });
    }

    // Confirm close modal button action handler
    const confirmCloseBtn = document.querySelector('.btn-confirm-red');
    if (confirmCloseBtn) {
        confirmCloseBtn.addEventListener('click', () => {
            alert("Session has been closed.");
            document.getElementById('closeModal').classList.remove('show');
        });
    }
});