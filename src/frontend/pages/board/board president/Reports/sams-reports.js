document.addEventListener("DOMContentLoaded", () => {
    console.log("SAMS Reports page loaded successfully.");

    // Generate report button click event handling
    const generateBtn = document.querySelector('.btn-primary');
    if (generateBtn) {
        generateBtn.addEventListener('click', () => {
            alert("Report generation initiated successfully!");
        });
    }

    // Download buttons click event handling
    const downloadButtons = document.querySelectorAll('.btn-download');
    downloadButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            console.log("Downloading report file...");
        });
    });
});