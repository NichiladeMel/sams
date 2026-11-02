
(function () {
    'use strict';

    var sidebar = document.getElementById('board-sidebar');
    var overlay = document.querySelector('[data-sidebar-overlay]');
    var openButton = document.querySelector('[data-sidebar-open]');
    var closeButton = document.querySelector('[data-sidebar-close]');
    var greetingElement = document.getElementById('greeting');

    function updateGreeting() {
        if (!greetingElement) {
            return;
        }

        var hour = new Date().getHours();

        if (hour < 12) {
            greetingElement.textContent = 'Good morning';
        } else if (hour < 17) {
            greetingElement.textContent = 'Good afternoon';
        } else {
            greetingElement.textContent = 'Good evening';
        }
    }

    function openSidebar() {
        if (!sidebar || !overlay) {
            return;
        }

        sidebar.classList.add('is-open');
        overlay.hidden = false;
        document.body.classList.add('board-menu-open');

        if (openButton) {
            openButton.setAttribute('aria-expanded', 'true');
        }

        if (closeButton) {
            closeButton.focus();
        }
    }

    function closeSidebar() {
        if (!sidebar || !overlay) {
            return;
        }

        sidebar.classList.remove('is-open');
        overlay.hidden = true;
        document.body.classList.remove('board-menu-open');

        if (openButton) {
            openButton.setAttribute('aria-expanded', 'false');
        }
    }

    if (openButton) {
        openButton.addEventListener('click', openSidebar);
    }

    if (closeButton) {
        closeButton.addEventListener('click', closeSidebar);
    }

    if (overlay) {
        overlay.addEventListener('click', closeSidebar);
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeSidebar();
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 1023) {
            closeSidebar();
        }
    });

    updateGreeting();
})();
