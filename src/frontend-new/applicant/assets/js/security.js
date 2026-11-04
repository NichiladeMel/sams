/* SAMS Applicant security helpers — CSRF token comes from a same-origin cookie. */
(() => {
  'use strict';
  function token() {
    const cookie = document.cookie.split('; ').find(part => part.startsWith('sams_csrf='));
    if (!cookie) return '';
    try { return decodeURIComponent(cookie.slice('sams_csrf='.length)); }
    catch { return ''; }
  }
  window.SAMSApplicantSecurity = Object.freeze({
    token,
    headers: () => ({'X-CSRF-Token': token()})
  });
})();
