/**
 * Landing Page Interactions
 * Extends the baseline logic for public facing elements.
 */
document.addEventListener('DOMContentLoaded', () => {
    
    // Mobile Menu Toggle (Simplified for Landing Page)
    const menuBtn = document.getElementById("menuBtn");
    const mobileMenu = document.getElementById("mobileMenu");

    menuBtn.addEventListener("click", (e) => {
        e.stopPropagation();
        mobileMenu.classList.toggle("active");
    });

    mobileMenu.addEventListener("click", (e) => {
        e.stopPropagation();
    });

    document.addEventListener("click", () => {
        mobileMenu.classList.remove("active");
    });

    // Filter Pill Interaction Simulation
    const filterPills = document.querySelectorAll('.filter-pill');
    
    filterPills.forEach(pill => {
        pill.addEventListener('click', (e) => {
            // Remove active class from all
            filterPills.forEach(p => p.classList.remove('active'));
            // Add active class to clicked
            e.target.classList.add('active');
        });
    });

    const desktopLoginBtn = document.getElementById("desktopLoginBtn");
    const desktopCreateAccBtn = document.getElementById("desktopCreateAccBtn");

    const mobileLoginBtn = document.getElementById("mobileLoginBtn");
    const mobileCreateAccBtn = document.getElementById("mobileCreateAccBtn");

    const createAccBtn_2 = document.getElementById("createAccBtn_2");
    const readPolicyBtn = document.getElementById("readPolicyBtn");

    desktopLoginBtn.addEventListener("click", login);
    desktopCreateAccBtn.addEventListener("click", createAccount);
    mobileLoginBtn.addEventListener("click", login);
    mobileCreateAccBtn.addEventListener("click", createAccount);
    createAccBtn_2.addEventListener("click", createAccount);

    function createAccount() {
        window.location.href = "../register/register_page.html";
    }

    function login() {
        window.location.href = "../login/login_page.html";
    }

    const schoolBtn = document.getElementById("schoolBtn");
    const districtBtn = document.getElementById("districtBtn");

    schoolBtn.addEventListener("click", () => {
        window.location.href = "../school/school_page.html";
    });

    console.log('Landing page design system initialized.');
});