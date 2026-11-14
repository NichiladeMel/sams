/* Applicant profile UI: no account status or verification values are invented. */
(() => {
  'use strict';
  if (document.body.dataset.applicantView !== 'profile') return;
  const $ = id => document.getElementById(id);
  let csrf = ''; let current = null;
  $('ap09EditToggle').disabled = true;
  const val = v => v === null || v === undefined || String(v).trim() === '' ? 'Not recorded' : String(v);
  const row = (label, value) => { const d = document.createElement('div');
    const dt = document.createElement('dt');dt.textContent = label; const dd = document.createElement('dd');dd.textContent = val(value);
    d.append(dt,dd);return d; };
  function show(data) {
    current = data;
    const details = $('ap09ProfileFields');details.replaceChildren();
    for (const [label, value] of [['Full name',data.full_name],['NIC (read-only)',data.nic],['Phone',data.phone],['Email',data.email],['Address',data.address],['Created',data.created_at],['Last updated',data.updated_at]]) details.append(row(label,value));
    const verification = $('ap09VerificationFields');verification.replaceChildren();
    for (const [label, value] of [['Identity verification',data.verification_status],['Email',data.email_verified_at ? 'Verified' : 'Not verified'],['Phone',data.phone_verified_at ? 'Verified' : 'Not verified']]) verification.append(row(label,value));
    $('ap09ProfileContent').hidden = false;
    for (const [id,key] of [['ap09Name','full_name'],['ap09Phone','phone'],['ap09Email','email'],['ap09Address','address']]) $(id).value = data[key] ?? '';
  }
  async function load() {
    $('ap09ProfileError').hidden = true;
    try {
      const response = await fetch('/api/applicant/profile-v2',{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
      const body = await response.json();
      if (!response.ok || body?.success !== true) throw new Error(body?.message || `HTTP ${response.status}`);
      csrf = response.headers.get('X-CSRF-Token') || '';
      if (!csrf || !body.data) throw new Error('Incomplete profile response.');
      show(body.data);
      $('ap09EditToggle').disabled = false;
    } catch(error) {
      $('ap09ProfileError').textContent = error.message;
      $('ap09ProfileError').hidden = false;
    }
    finally { $('ap09ProfileLoading').hidden = true; }
  }
  $('ap09EditToggle').addEventListener('click',()=>{
    if (!current || !csrf) return;
    $('ap09EditPanel').hidden = false;
    $('ap09EditStatus').textContent='';
  });
  $('ap09EditCancel').addEventListener('click',()=>{$('ap09EditPanel').hidden = true; if (current) show(current);});
  $('ap09EditForm').addEventListener('submit',async event=>{
    event.preventDefault(); const save = $('ap09Save'); if (save.disabled || !csrf) return;
    save.disabled = true; $('ap09EditStatus').textContent='Saving…';
    const body = Object.fromEntries(new FormData(event.currentTarget).entries());
    try {
      const response = await fetch('/api/applicant/profile-v2',{method:'POST',credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-Token':csrf},body:JSON.stringify(body)});
      const result = await response.json();
      if (!response.ok || result?.success !== true) throw new Error(result?.message || `HTTP ${response.status}`);
      show(result.data); $('ap09EditPanel').hidden = true; $('ap09EditStatus').textContent='';
      window.SAMSApplicantNavigation?.notify('Profile saved. Changed contact verification was cleared.');
    } catch(error) { $('ap09EditStatus').textContent=error.message || 'Unable to save profile.'; }
    finally { save.disabled=false; }
  });
  void load();
})();
