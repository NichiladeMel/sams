/* SAMS M12 full application editing. All eligibility decisions remain server-side. */
(() => {
  'use strict';
  const page = document.body.dataset.applicantView;
  if (page !== 'application-edit' && page !== 'application-details') return;
  const id = new URLSearchParams(location.search).get('id');
  const $ = key => document.getElementById(key);
  const editURL = '/frontend-new/applicant/application-edit.php?id=' + encodeURIComponent(id || '');
  const detailsURL = '/frontend-new/applicant/application-details.php?id=' + encodeURIComponent(id || '');
  const endpoint = '/api/applicant/full-edit';
  const loginURL = document.body.dataset.loginUrl || '/frontend-new/auth/login.php';
  const maxFile = 5 * 1024 * 1024;
  const mimeTypes = new Set(['application/pdf','image/jpeg','image/png']);
  let state = null;
  let preferenceIds = [];
  let categoryIds = [];
  let saving = false;
  const control = (tag, className, text) => {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = String(text ?? '');
    return node;
  };
  async function api(options = {}) {
    const isWrite = (options.method || 'GET').toUpperCase() !== 'GET';
    const headers = {Accept: 'application/json'};
    if (isWrite) {
      if (!window.SAMSApplicantSecurity) throw new Error('Session protection unavailable. Refresh and sign in again.');
      Object.assign(headers, window.SAMSApplicantSecurity.headers());
    }
    let response;
    try {
      response = await fetch(isWrite ? endpoint : endpoint + '?application_id=' + encodeURIComponent(id), {
        method: options.method || 'GET', credentials: 'same-origin', cache: 'no-store',
        headers, ...(options.body ? {body: options.body} : {})
      });
    } catch { throw new Error('Unable to reach SAMS. Check the server connection.'); }
    if (response.status === 401) {
      location.assign(loginURL);
      throw new Error('Your session expired. Please log in again.');
    }
    let result;
    try { result = await response.json(); }
    catch { throw new Error(`Unexpected API response (HTTP ${response.status}).`); }
    if (!response.ok || result.success !== true) throw new Error(result.message || `Request failed (HTTP ${response.status}).`);
    return result.data;
  }
  function eligibilityText(data) {
    const permission = data.permissions || {};
    if (!permission.can_edit_full) return (permission.reason || 'Editing unavailable.') +
      (permission.editable_until ? ` Editing deadline: ${permission.editable_until} (server time).` : '');
    return `Editing is available until ${permission.editable_until || 'the approved deadline'} (server time).`;
  }
  async function showDetailsAction() {
    const heading = document.querySelector('.apps-heading');
    if (!heading) return;
    const container = control('div','full-edit-manage');
    const button = control('button','btn btn-outline','Checking Edit Application…');
    button.id = 'fullEditOpenButton'; button.type = 'button'; button.disabled = true;
    const reason = control('p','', 'Checking the application editing period.');
    reason.id = 'fullEditOpenReason'; reason.setAttribute('role','status');
    button.addEventListener('click', () => location.assign(editURL));
    container.append(button,reason);
    heading.append(container);
    if (!/^[1-9]\d*$/.test(id || '')) { reason.textContent = 'Invalid application ID.'; return; }
    try {
      const data = await api();
      button.textContent = 'Edit Application';
      button.disabled = !data.permissions?.can_edit_full;
      reason.textContent = eligibilityText(data);
    } catch (error) {
      button.textContent = 'Edit Application';
      reason.textContent = error.message;
    }
  }
  function showError(text) {
    const box = $('fullEditError');
    if (!box) return;
    box.hidden = !text;
    box.textContent = text || '';
    if (text) box.className = 'full-edit-error';
  }
  function fieldCell(label, text) {
    const cell = control('div');
    cell.append(control('dt','',label), control('dd','',text));
    return cell;
  }
  const namesById = list => Object.fromEntries(list.map(item => [Number(item.id),item.name]));
  function renderRanks() {
    const target = $('fullEditSchoolOrder'); target.replaceChildren();
    const names = namesById(state.schools);
    if (!preferenceIds.length) { target.append(control('p','apps-muted','No schools selected.')); return; }
    preferenceIds.forEach((id, index) => {
      const row = control('div','full-edit-rank');
      row.append(control('strong','',`${index + 1}. ${names[id] || 'School ' + id}`));
      const actions = control('div','full-edit-controls');
      for (const direction of [-1,1]) {
        const button = control('button','',direction < 0 ? '↑' : '↓');
        button.type = 'button'; button.disabled = index + direction < 0 || index + direction >= preferenceIds.length;
        button.setAttribute('aria-label',(direction < 0 ? 'Move up ' : 'Move down ') + (names[id] || id));
        button.addEventListener('click', () => {
          [preferenceIds[index],preferenceIds[index+direction]] = [preferenceIds[index+direction],preferenceIds[index]];
          renderRanks();
        });
        actions.append(button);
      }
      row.append(actions); target.append(row);
    });
  }
  function renderSchools() {
    const list = $('fullEditSchools'); list.replaceChildren();
    const search = $('fullEditSchoolSearch').value.trim().toLowerCase();
    const limit = Number(state.max_school_preferences);
    $('fullEditSchoolsHelp').textContent = `Select 1–${limit} participating schools and arrange them in priority order.`;
    const available = state.schools.filter(s => `${s.name} ${s.address || ''}`.toLowerCase().includes(search));
    if (!available.length) list.append(control('p','apps-muted','No matching schools.'));
    for (const school of available) {
      const schoolId = Number(school.id);
      const label = control('label','full-edit-choice');
      const input = control('input'); input.type='checkbox'; input.checked=preferenceIds.includes(schoolId);
      input.disabled = !input.checked && preferenceIds.length >= limit;
      input.addEventListener('change', () => {
        if (input.checked) {
          if (preferenceIds.length >= limit) { input.checked=false; return; }
          preferenceIds.push(schoolId);
        } else { preferenceIds=preferenceIds.filter(id => id !== schoolId); }
        renderSchools(); renderRanks();
      });
      const text = control('span'); text.append(control('strong','', school.name));
      if (school.address) text.append(control('small','',school.address));
      label.append(input,text); list.append(label);
    }
  }
  function renderCategories() {
    const list = $('fullEditCategories'); list.replaceChildren();
    for (const category of state.categories) {
      const id = Number(category.id);
      const label = control('label','full-edit-choice');
      const input = control('input'); input.type='checkbox'; input.checked=categoryIds.includes(id);
      input.addEventListener('change', () => {
        categoryIds = input.checked ? [...categoryIds,id] : categoryIds.filter(x => x !== id);
      });
      const text = control('span'); text.append(control('strong','',category.name));
      if (category.description) text.append(control('small','',category.description));
      label.append(input,text);list.append(label);
    }
  }
  function renderAnswers() {
    const list = $('fullEditAnswers'); list.replaceChildren();
    for (const field of state.data_fields) {
      const label = control('label','full-edit-field');
      label.append(control('span','',field.label + (Number(field.is_required) ? ' *' : '')));
      const input = control('input');
      const type = String(field.data_type || '').toLowerCase();
      input.type = ['number','date','email'].includes(type) ? type : 'text';
      input.name = 'answer_' + field.field_id;
      input.maxLength = 500;
      input.required = Boolean(Number(field.is_required));
      input.value = String(state.selected.details?.[field.field_id] ?? '');
      label.append(input);
      if (field.description) label.append(control('small','',field.description));
      list.append(label);
    }
    if (!state.data_fields.length) list.append(control('p','apps-muted','No application answers are configured.'));
  }
  function renderDocuments() {
    const list = $('fullEditDocuments'); list.replaceChildren();
    for (const doc of state.document_fields) {
      const key = Number(doc.field_id), current = state.selected.documents?.[key];
      const label = control('label','full-edit-field');
      label.append(control('span','',doc.label + (Number(doc.is_required) ? ' *' : '')));
      if (current?.has_file) {
        const link = control('a','', 'View existing document');
        link.href = `/api/applicant/view-document?application_id=${encodeURIComponent(id)}&field_id=${encodeURIComponent(key)}`;
        link.target='_blank';link.rel='noopener';label.append(link);
      }
      const input = control('input'); input.type='file'; input.name='document_' + key;
      input.accept = String(doc.document_type || 'pdf,jpg,png').split(',').map(x=>'.'+x.trim().replace(/^\./,'')).join(',');
      input.required = Boolean(Number(doc.is_required) && !current?.has_file);
      input.addEventListener('change', () => {
        const f = input.files?.[0]; if (!f) return;
        if (!mimeTypes.has(f.type) || f.size <= 0 || f.size > maxFile) {
          showError(`${doc.label}: choose PDF, JPG or PNG up to 5 MB.`); input.value='';
        } else showError('');
      });
      label.append(input,control('small','',current?.has_file ? 'Leave blank to preserve the existing document.' : 'Upload a document if required.'));
      list.append(label);
    }
    if (!state.document_fields.length) list.append(control('p','apps-muted','No supporting documents configured.'));
  }
  function renderForm() {
    const permission = state.permissions || {};
    $('fullEditTitle').textContent = `APP-${state.application_id} · ${state.round_name}`;
    $('fullEditStatus').textContent = eligibilityText(state);
    const child = $('fullEditChild');child.replaceChildren();
    child.append(fieldCell('Child', state.child_name), fieldCell('Date of birth',state.child_dob),
                 fieldCell('Admission round',state.round_name));
    $('fullEditCancel').href = detailsURL;
    $('fullEditDetailsLink').href = detailsURL;
    preferenceIds = [...(state.selected.preferences || []).map(Number)];
    categoryIds = [...(state.selected.categories || []).map(Number)];
    $('fullEditSchoolSearch').addEventListener('input',renderSchools);
    renderSchools();renderRanks();renderCategories();renderAnswers();renderDocuments();
    $('fullEditForm').hidden = false;
    if (!permission.can_edit_full) {
      $('fullEditNotice').textContent = eligibilityText(state);
      $('fullEditNotice').hidden = false;
      for (const input of $('fullEditForm').querySelectorAll('input,button')) input.disabled=true;
    } else $('fullEditSave').disabled = false;
  }
  async function onSubmit(event) {
    event.preventDefault();if (saving) return;
    showError('');
    if (!state?.permissions?.can_edit_full) { showError('The editing deadline has passed.'); return; }
    if (!$('fullEditForm').reportValidity()) return;
    if (preferenceIds.length < 1 || preferenceIds.length > Number(state.max_school_preferences)) {
      showError('Please choose at least one school and stay within the school preference limit.');return;
    }
    if (!categoryIds.length) {showError('Select at least one admission category.');return;}
    const data = new FormData();
    data.set('application_id',id);
    data.set('preferences',JSON.stringify(preferenceIds));
    data.set('categories',JSON.stringify(categoryIds));
    const answers = {};
    for (const field of state.data_fields) {
      const input = document.querySelector(`[name="answer_${field.field_id}"]`);
      if (!input) continue;
      answers[String(field.field_id)] = input.value.trim();
    }
    data.set('details',JSON.stringify(answers));
    for (const doc of state.document_fields) {
      const input = document.querySelector(`[name="document_${doc.field_id}"]`);
      const file = input?.files?.[0]; if (!file) continue;
      if (!mimeTypes.has(file.type) || file.size <= 0 || file.size > maxFile) {
        showError('Invalid document. PDF, JPG and PNG up to 5 MB only.');return;
      }
      data.set('document_'+doc.field_id,file,file.name);
    }
    saving=true;$('fullEditSave').disabled=true;$('fullEditSave').textContent='Saving…';
    try {
      await api({method:'POST',body:data});
      location.assign(detailsURL);
    } catch (error) {
      showError(error.message);
      saving=false;$('fullEditSave').disabled=false;$('fullEditSave').textContent='Save Changes';
    }
  }
  async function start() {
    if (!/^[1-9]\d*$/.test(id || '')) {showError('Invalid application ID.');return;}
    try {state=await api();renderForm();$('fullEditForm').addEventListener('submit',onSubmit);}
    catch (error) {showError(error.message);$('fullEditTitle').textContent='Edit Application';$('fullEditStatus').textContent='The requested application could not be loaded.';}
  }
  if (page === 'application-details') showDetailsAction();
  else start();
})();
