/**
 * SAMS Landing Page Interactive Script
 * Vanilla JavaScript
 *
 * Handles:
 * 1. School directory live search & district filtering
 * 2. Mobile navigation
 * 3. Login / registration navigation
 */

document.addEventListener('DOMContentLoaded', function () {

    // ----------------------------------------------------------------------
    // 1. SCHOOL DIRECTORY LIVE SEARCH & DISTRICT FILTER
    // ----------------------------------------------------------------------

    var searchInput = document.getElementById('schoolSearchInput');
    var searchBtn = document.getElementById('schoolSearchBtn');
    var filterPills = document.querySelectorAll('.filter-pill');
    var schoolCards = document.querySelectorAll('.school-card');

    var activeDistrictFilter = 'all';

    function filterSchools() {

        var query = '';

        if (searchInput) {
            query = searchInput.value.toLowerCase().trim();
        }

        schoolCards.forEach(function (card) {

            var schoolNameElement =
                card.querySelector('.school-name');

            var schoolLocationElement =
                card.querySelector('.school-location');

            var schoolName = '';
            var schoolLocation = '';
            var district = '';

            if (schoolNameElement) {
                schoolName =
                    schoolNameElement.textContent.toLowerCase();
            }

            if (schoolLocationElement) {
                schoolLocation =
                    schoolLocationElement.textContent.toLowerCase();
            }

            if (card.dataset && card.dataset.district) {
                district =
                    card.dataset.district.toLowerCase();
            }

            var matchesDistrict =
                activeDistrictFilter === 'all' ||
                district.indexOf(activeDistrictFilter) !== -1 ||
                schoolLocation.indexOf(activeDistrictFilter) !== -1;

            var matchesQuery =
                query === '' ||
                schoolName.indexOf(query) !== -1 ||
                schoolLocation.indexOf(query) !== -1;

            if (matchesDistrict && matchesQuery) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }

        });
    }


    // Handle district filter pills
    filterPills.forEach(function (pill) {

        pill.addEventListener('click', function () {

            filterPills.forEach(function (item) {
                item.classList.remove('active');
            });

            pill.classList.add('active');

            var district = pill.getAttribute('data-district');

            if (!district) {
                district = 'all';
            }

            activeDistrictFilter =
                district.toLowerCase();

            filterSchools();
        });

    });


    // Live search
    if (searchInput) {

        searchInput.addEventListener('input', function () {
            filterSchools();
        });

    }


    // Search button
    if (searchBtn) {

        searchBtn.addEventListener('click', function (event) {

            event.preventDefault();

            filterSchools();
        });

    }


    // ----------------------------------------------------------------------
    // 2. MOBILE NAVIGATION MENU
    // ----------------------------------------------------------------------

    var mobileMenuToggle =
        document.getElementById('mobileMenuToggle');

    var topNavbar =
        document.querySelector('.top-navbar');


    /*
     * Inline SVG menu icon.
     * This replaces the original Font Awesome icon.
     */
    var menuIcon =
        '<svg width="22" height="22" viewBox="0 0 24 24" ' +
        'fill="none" stroke="currentColor" stroke-width="2" ' +
        'stroke-linecap="round" aria-hidden="true">' +
        '<line x1="4" y1="6" x2="20" y2="6"></line>' +
        '<line x1="4" y1="12" x2="20" y2="12"></line>' +
        '<line x1="4" y1="18" x2="20" y2="18"></line>' +
        '</svg>';


    /*
     * Inline SVG close icon.
     * This replaces the original Font Awesome X icon.
     */
    var closeIcon =
        '<svg width="22" height="22" viewBox="0 0 24 24" ' +
        'fill="none" stroke="currentColor" stroke-width="2" ' +
        'stroke-linecap="round" aria-hidden="true">' +
        '<line x1="6" y1="6" x2="18" y2="18"></line>' +
        '<line x1="18" y1="6" x2="6" y2="18"></line>' +
        '</svg>';


    function setMobileMenuOpen(isOpen) {

        if (!topNavbar || !mobileMenuToggle) {
            return;
        }

        if (isOpen) {
            topNavbar.classList.add('mobile-nav-open');
            mobileMenuToggle.innerHTML = closeIcon;
        } else {
            topNavbar.classList.remove('mobile-nav-open');
            mobileMenuToggle.innerHTML = menuIcon;
        }

        mobileMenuToggle.setAttribute(
            'aria-expanded',
            String(isOpen)
        );
    }


    if (mobileMenuToggle && topNavbar) {

        // Toggle mobile menu
        mobileMenuToggle.addEventListener(
            'click',
            function () {

                var isOpen =
                    topNavbar.classList.contains(
                        'mobile-nav-open'
                    );

                setMobileMenuOpen(!isOpen);
            }
        );


        // Close menu when navigation/action links are clicked
        var navigationElements =
            document.querySelectorAll(
                '.nav-links a, .nav-actions .btn'
            );

        navigationElements.forEach(function (element) {

            element.addEventListener(
                'click',
                function () {
                    setMobileMenuOpen(false);
                }
            );

        });


        // Close menu when Escape is pressed
        document.addEventListener(
            'keydown',
            function (event) {

                if (
                    event.key === 'Escape' &&
                    topNavbar.classList.contains(
                        'mobile-nav-open'
                    )
                ) {
                    setMobileMenuOpen(false);
                }

            }
        );
    }


    // ----------------------------------------------------------------------
    // 3. LOGIN / REGISTRATION NAVIGATION
    // ----------------------------------------------------------------------

    var loginBtns =
        document.querySelectorAll('.js-login-btn');

    var registerBtns =
        document.querySelectorAll('.js-register-btn');


    /*
     * Get URLs from the PHP page configuration.
     *
     * index.php should define:
     *
     * window.SAMS_CONFIG = {
     *     loginUrl: '/frontend/auth/login.php',
     *     registerUrl: '/frontend/auth/register.php'
     * };
     *
     * Fallback URLs are provided for safety.
     */

    var loginUrl = '/frontend/auth/login.php';
    var registerUrl = '/frontend/auth/register.php';


    if (
        typeof window.SAMS_CONFIG !== 'undefined' &&
        window.SAMS_CONFIG !== null
    ) {

        if (window.SAMS_CONFIG.loginUrl) {
            loginUrl = window.SAMS_CONFIG.loginUrl;
        }

        if (window.SAMS_CONFIG.registerUrl) {
            registerUrl = window.SAMS_CONFIG.registerUrl;
        }
    }


    // Login buttons
    loginBtns.forEach(function (button) {

        button.addEventListener(
            'click',
            function (event) {

                event.preventDefault();

                window.location.href = loginUrl;
            }
        );

    });


    // Register buttons
    registerBtns.forEach(function (button) {

        button.addEventListener(
            'click',
            function (event) {

                event.preventDefault();

                window.location.href = registerUrl;
            }
        );

    });


    // ----------------------------------------------------------------------
    // 4. INITIALIZE
    // ----------------------------------------------------------------------

    if (schoolCards.length > 0) {
        filterSchools();
    }


    if (mobileMenuToggle) {
        mobileMenuToggle.innerHTML = menuIcon;

        mobileMenuToggle.setAttribute(
            'aria-expanded',
            'false'
        );
    }


    console.log(
        'SAMS Landing Page logic initialized successfully.'
    );

});