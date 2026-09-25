/**
 * SAMS Shared Applicant Layout JavaScript
 * Handles the mobile Applicant sidebar.
 */

(function () {
    'use strict';

    document.addEventListener(
        'DOMContentLoaded',
        initApplicantLayout
    );

    function initApplicantLayout() {
        const mobileButton =
            document.getElementById('mobileMenuBtn');

        const sidebar =
            document.getElementById('sidebar');

        if (!mobileButton || !sidebar) {
            return;
        }

        mobileButton.addEventListener('click', (event) => {
            event.stopPropagation();
            sidebar.classList.toggle('open');
        });

        document.addEventListener('click', (event) => {
            if (
                sidebar.classList.contains('open') &&
                !sidebar.contains(event.target) &&
                !mobileButton.contains(event.target)
            ) {
                sidebar.classList.remove('open');
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                sidebar.classList.remove('open');
            }
        });

        sidebar.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => {
                sidebar.classList.remove('open');
            });
        });
    }
})();
