    <aside class="sidebar">
      <div class="brand">
        <img class="pa-brand-mark" src="/assets/images/applicant/sams-mark.svg" width="32" height="29" alt="">
        <span>SAMS</span>
      </div>
      <div class="nav-label">MAIN MENU</div>
      <a href="/platform/dashboard" class="nav-item<?= $currentPath === '/platform/dashboard' ? ' active' : '' ?>"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect></svg>Dashboard</a>
      <a href="/platform/onboard-institution" class="nav-item<?= $currentPath === '/platform/onboard-institution' ? ' active' : '' ?>"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="1"></rect><path d="M9 21v-4h6v4"></path></svg>Onboard Institution</a>
      <a href="/platform/manage-institution" class="nav-item<?= $currentPath === '/platform/manage-institution' ? ' active' : '' ?>"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="9" r="3"></circle><circle cx="16" cy="9" r="3"></circle><path d="M2 20c0-3.3 2.7-6 6-6s6 2.7 6 6"></path><path d="M12 20c0-3.3 2.7-6 6-6"></path></svg>Manage Institutions</a>
      <a href="/platform/global-rules" class="nav-item<?= $currentPath === '/platform/global-rules' ? ' active' : '' ?>"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h16M4 18h16"></path><circle cx="9" cy="6" r="1.5" fill="currentColor" stroke="none"></circle><circle cx="15" cy="12" r="1.5" fill="currentColor" stroke="none"></circle><circle cx="9" cy="18" r="1.5" fill="currentColor" stroke="none"></circle></svg>Global Rules</a>
      <a href="/platform/deduplication" class="nav-item<?= $currentPath === '/platform/deduplication' ? ' active' : '' ?>"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="12" height="12" rx="1"></rect><rect x="9" y="9" width="12" height="12" rx="1"></rect></svg>Deduplication</a>
      <a href="/platform/config-application" class="nav-item<?= $currentPath === '/platform/config-application' ? ' active' : '' ?>"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"></rect><path d="M7 9h10M7 13h6M16 12l2 2-2 2"></path></svg>Configure Application</a>
      <a href="/platform/audit-log" class="nav-item<?= $currentPath === '/platform/audit-log' ? ' active' : '' ?>"<?= $currentPath === '/platform/audit-log' ? ' aria-current="page"' : '' ?>><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="16" rx="2"></rect><path d="M9 9h6M9 13h6M9 17h3"></path></svg>Audit Log</a>
      <div class="nav-label">ACCOUNT</div>
      <a href="/platform/settings" class="nav-item<?= $currentPath === '/platform/settings' ? ' active' : '' ?>"<?= $currentPath === '/platform/settings' ? ' aria-current="page"' : '' ?>><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><circle cx="12" cy="12" r="8"></circle></svg> Settings</a>
      <a href="/platform/help" class="nav-item<?= $currentPath === '/platform/help' ? ' active' : '' ?>"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><path d="M12 16v-2"></path><circle cx="12" cy="8" r="0.6" fill="currentColor" stroke="none"></circle></svg> Help &amp; support</a>

      <div class="sidebar-spacer"></div>
      <div class="sidebar-footer">
        <div class="footer-user">
          <div class="footer-avatar js-admin-avatar">PA</div>
          <div>
            <div class="name js-admin-name">&nbsp;</div>
            <div class="role js-admin-role">&nbsp;</div>
          </div>
        </div>
        <a href="/login" class="signout" data-sign-out>
          <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
          Sign out
        </a>
      </div>
    </aside>
