/*
 * SAMS Applicant Portal - shared navigation (new frontend only).
 * !! Page links to unfinished modules never silently fall back to legacy UI.
 */
(() => {
  'use strict';
  const root = document.body;
  const sidebar = document.getElementById('applicantSidebar');
  const toggle = document.getElementById('sidebarToggle');
  const backdrop = document.getElementById('sidebarBackdrop');
  const menuToggle = document.getElementById('accountMenuToggle');
  const accountMenu = document.getElementById('accountMenu');
  const region = document.getElementById('toastRegion');
  let toastTimer;

  function setSidebar(open) {
    root.classList.toggle('sidebar-open', open);
    toggle?.setAttribute('aria-expanded', String(open));
    if (backdrop) backdrop.hidden = !open;
  }

  function setAccountMenu(open) {
    if (!accountMenu || !menuToggle) return;
    accountMenu.hidden = !open;
    menuToggle.setAttribute('aria-expanded', String(open));
  }

  function notify(message) {
    if (!region) return;
    region.replaceChildren();
    const notice = document.createElement('div');
    notice.className = 'applicant-toast';
    notice.role = 'status';
    notice.textContent = String(message);
    region.append(notice);
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => region.replaceChildren(), 4600);
  }

  toggle?.addEventListener('click', () => setSidebar(!root.classList.contains('sidebar-open')));
  backdrop?.addEventListener('click', () => setSidebar(false));
  menuToggle?.addEventListener('click', (event) => {
    event.stopPropagation();
    setAccountMenu(accountMenu?.hidden ?? true);
  });
  document.addEventListener('click', (event) => {
    if (accountMenu && !accountMenu.hidden && !accountMenu.contains(event.target) && !menuToggle?.contains(event.target)) {
      setAccountMenu(false);
    }
    const unavailable = event.target.closest('[data-not-ready]');
    if (unavailable) {
      event.preventDefault();
      notify(`${unavailable.dataset.notReady || 'This feature'} will be available in an upcoming Applicant Portal milestone.`);
    }
    if (event.target.closest('[data-section-link]')) setSidebar(false);
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      setSidebar(false);
      setAccountMenu(false);
    }
  });

  document.getElementById('accountProfileButton')?.addEventListener('click', () => {
    window.location.assign('/frontend-new/applicant/profile.php');
  });

  document.getElementById('logoutButton')?.addEventListener('click', async (event) => {
    const button = event.currentTarget;
    button.disabled = true;
    try {
      const response = await fetch(root.dataset.apiLogout || '/api/auth/logout', {
        method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', ...window.SAMSApplicantSecurity.headers() }, cache: 'no-store'
      });
      if (!response.ok) throw new Error('Server could not complete sign out.');
      window.location.replace(root.dataset.loginUrl || '/frontend-new/auth/login.php');
    } catch (error) {
      button.disabled = false;
      notify(error.message || 'Sign out failed. Please try again.');
    }
  });

  window.SAMSApplicantNavigation = Object.freeze({ notify, setSidebar });
})();
