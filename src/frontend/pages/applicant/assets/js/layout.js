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

// Shared "Sign out" wiring — every Applicant Portal page's sidebar has a
// #logoutBtn link. Calls the same POST /api/auth/logout endpoint (and JWT
// cookie) the board/institution-admin/platform-admin frontends use, then
// sends the viewer back to the login page.
document.addEventListener('DOMContentLoaded', initLogout);

function initLogout() {
    const logoutButton = document.getElementById('logoutBtn');
    if (!logoutButton) return;

    logoutButton.addEventListener('click', async (event) => {
        event.preventDefault();
        try {
            await fetch('/api/auth/logout', {
                method: 'POST',
                credentials: 'include',
            });
        } catch (error) {
            console.error('Logout error:', error);
        } finally {
            window.location.href = '/frontend/login.html';
        }
    });
}

// Shared "Settings" popup — same design as the board, institution-admin and
// platform-admin frontends (see components.css "SHARED SETTINGS MODAL" and
// the matching #settingsOverlay markup in shared/sidebar.php). No Profile tab
// here: applicants already have a dedicated profile/ page. The Security tab
// is UI-only for now, since this module's session-based auth isn't wired to
// the JWT-cookie change-password endpoint the other frontends use.
document.addEventListener('DOMContentLoaded', initSettingsModal);

function initSettingsModal() {
    const overlay = document.getElementById('settingsOverlay');
    if (!overlay) return;

    const openBtn = document.getElementById('settingsNavBtn');
    const closeBtn = document.getElementById('settingsModalClose');
    const doneBtn = document.getElementById('settingsModalDone');

    function switchTab(name) {
        overlay.querySelectorAll('.settings-tab-btn').forEach((btn) => {
            btn.classList.toggle('active', btn.dataset.settingsTab === name);
        });
        overlay.querySelectorAll('.settings-tab-panel').forEach((panel) => {
            panel.classList.toggle('active', panel.dataset.settingsPanel === name);
        });
    }

    overlay.querySelectorAll('.settings-tab-btn').forEach((btn) => {
        btn.addEventListener('click', () => switchTab(btn.dataset.settingsTab));
    });

    function open(event) {
        if (event) event.preventDefault();
        switchTab('security');
        overlay.classList.add('show');
    }

    function close() {
        overlay.classList.remove('show');
    }

    if (openBtn) openBtn.addEventListener('click', open);
    if (closeBtn) closeBtn.addEventListener('click', close);
    if (doneBtn) doneBtn.addEventListener('click', close);
    overlay.addEventListener('click', (event) => { if (event.target === overlay) close(); });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') close(); });

    overlay.querySelectorAll('[data-settings-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const isOn = btn.classList.toggle('on');
            btn.setAttribute('aria-pressed', isOn ? 'true' : 'false');
        });
    });
}
