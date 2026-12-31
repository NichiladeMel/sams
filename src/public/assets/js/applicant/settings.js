/* Applicant password change: no storage, no logging, no pretend global revocation. */
(() => {
  'use strict';
  if (document.body.dataset.applicantView !== 'settings') return;
  const $ = id => document.getElementById(id);
  let token = '';
  async function setup() {
    try {
      const response = await fetch('/api/applicant/password-v2', {credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
      const body = await response.json();
      if (!response.ok || body?.success !== true) throw new Error(body?.message || `HTTP ${response.status}`);
      token = response.headers.get('X-CSRF-Token') || '';
      if (!token) throw new Error('Password security token missing.');
      $('ap09PasswordSave').disabled = false;
    } catch(error) {$('ap09PasswordError').textContent=error.message;$('ap09PasswordError').hidden=false;}
  }
  $('ap09PasswordForm').addEventListener('submit', async event => {
    event.preventDefault(); if (!token) return;
    const form = event.currentTarget; const save = $('ap09PasswordSave');
    if (save.disabled) return;
    save.disabled=true;
    $('ap09PasswordStatus').textContent='Updating password…';$('ap09PasswordError').hidden=true;
    const input = Object.fromEntries(new FormData(form).entries());
    try {
      const response = await fetch('/api/applicant/password-v2',{method:'POST',credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-Token':token},body:JSON.stringify(input)});
      const result = await response.json();
      if (!response.ok || result?.success !== true) throw new Error(result?.message || `HTTP ${response.status}`);
      form.reset(); token='';$('ap09PasswordStatus').textContent='Password updated. Please sign in again.';
      window.location.replace('/login');
    } catch(error){ $('ap09PasswordError').textContent=error.message||'Unable to change password.'; $('ap09PasswordError').hidden=false; $('ap09PasswordStatus').textContent='';save.disabled=false; }
    finally { for (const key of ['ap09Current','ap09Next','ap09Confirm']) $(key).value=''; }
  });
  void setup();
})();
