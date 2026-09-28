/**
 * SAMS Landing Page Interactive Script (index.js)
 * Clean, modular Vanilla JS implementation for UI interactions & filtering
 */

document.addEventListener('DOMContentLoaded', () => {
    // ----------------------------------------------------------------------
    // 1. SCHOOL DIRECTORY LIVE SEARCH & DISTRICT FILTER
    // ----------------------------------------------------------------------
    const searchInput = document.getElementById('schoolSearchInput');
    const searchBtn = document.getElementById('schoolSearchBtn');
    const filterPills = document.querySelectorAll('.filter-pill');
    const schoolCards = document.querySelectorAll('.school-card');

    let activeDistrictFilter = 'all';

    /**
     * Filters school cards based on active district pill and search query
     */
    function filterSchools() {
        const query = searchInput ? searchInput.value.toLowerCase().trim() : '';

        schoolCards.forEach(card => {
            const schoolName = card.querySelector('.school-name')?.textContent.toLowerCase() || '';
            const schoolLocation = card.querySelector('.school-location')?.textContent.toLowerCase() || '';
            const district = card.dataset.district?.toLowerCase() || '';

            // Check district pill match
            const matchesDistrict = (activeDistrictFilter === 'all') || 
                                    (district.includes(activeDistrictFilter)) || 
                                    (schoolLocation.includes(activeDistrictFilter));

            // Check text query match
            const matchesQuery = query === '' || 
                                 schoolName.includes(query) || 
                                 schoolLocation.includes(query);

            if (matchesDistrict && matchesQuery) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }
        });
    }

    // Handle filter pill clicks
    filterPills.forEach(pill => {
        pill.addEventListener('click', () => {
            filterPills.forEach(p => p.classList.remove('active'));
            pill.classList.add('active');

            const district = pill.dataset.district || 'all';
            activeDistrictFilter = district.toLowerCase();
            filterSchools();
        });
    });

    // Handle search input events
    if (searchInput) {
        searchInput.addEventListener('input', filterSchools);
    }

    if (searchBtn) {
        searchBtn.addEventListener('click', (e) => {
            e.preventDefault();
            filterSchools();
        });
    }

    // ----------------------------------------------------------------------
    // 2. MOBILE NAVIGATION MENU
    // ----------------------------------------------------------------------
    const mobileMenuToggle = document.getElementById('mobileMenuToggle');
    const topNavbar = document.querySelector('.top-navbar');

    function setMobileMenuOpen(isOpen) {
        topNavbar.classList.toggle('mobile-nav-open', isOpen);
        mobileMenuToggle.setAttribute('aria-expanded', String(isOpen));
        mobileMenuToggle.innerHTML = isOpen
            ? '<i class="fa-solid fa-xmark"></i>'
            : '<i class="fa-solid fa-bars"></i>';
    }

    if (mobileMenuToggle && topNavbar) {
        mobileMenuToggle.addEventListener('click', () => {
            setMobileMenuOpen(!topNavbar.classList.contains('mobile-nav-open'));
        });

        // Close the menu when a nav link or action button is clicked
        document.querySelectorAll('.nav-links a, .nav-actions .btn').forEach(el => {
            el.addEventListener('click', () => setMobileMenuOpen(false));
        });
    }

    // ----------------------------------------------------------------------
    // 3. NAVIGATION & EVENT LISTENERS
    // ----------------------------------------------------------------------
    const loginBtns = document.querySelectorAll('.js-login-btn');
    const registerBtns = document.querySelectorAll('.js-register-btn');

    loginBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            window.location.href = '/sams/src/frontend/login.html';
        });
    });

    registerBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            window.location.href = '/sams/src/frontend/register.html';
        });
    });

    console.log('SAMS Landing Page logic initialized successfully.');
});

