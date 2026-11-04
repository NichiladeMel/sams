/* SAMS Applicant Portal — Schools Directory + School Details.
 * !! Data comes exclusively from authenticated GET /api/applicant/institutions.
 * !! Render external/database values using textContent or safe, validated links.
 * !! The schema contains no official school type, zone, medium, photo or grade range.
 */
(() => {
  'use strict';
  const body = document.body;
  const page = body.dataset.applicantView;
  if (page !== 'schools' && page !== 'school-details') return;
  const $ = id => document.getElementById(id);
  const iconsBase = '/frontend-new/applicant/assets/img/icons.svg#';
  const directoryUrl = '/frontend-new/applicant/schools.php';
  const institutionApi = body.dataset.apiInstitutions || '/api/applicant/institutions';
  const meApi = body.dataset.apiMe || '/api/applicant/me';
  const loginUrl = body.dataset.loginUrl || '/frontend-new/auth/login.php';
  const PAGE_SIZE = 6;
  const state = {schools: [],filtered: [],page: 1,view: 'cards'};

  function make(tag, cls, text) {
    const element = document.createElement(tag);
    if (cls) element.className = cls;
    if (text !== undefined) element.textContent = String(text ?? '');
    return element;
  }
  function icon(name) {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('class', 'icon');
    svg.setAttribute('aria-hidden', 'true');
    const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
    use.setAttribute('href', iconsBase + name);
    svg.append(use);
    return svg;
  }
  const present = (input, fallback = 'Not recorded') =>
    input === null || input === undefined || String(input).trim() === '' ? fallback : String(input);
  const validId = value => Number.isSafeInteger(Number(value)) && Number(value) > 0 && /^\d+$/.test(String(value));
  const schoolUrl = id => `/frontend-new/applicant/school-details.php?id=${encodeURIComponent(id)}`;

  async function jsonRequest(url) {
    let response;
    try { response = await fetch(url, {method: 'GET', credentials: 'same-origin', cache: 'no-store', headers: {Accept: 'application/json'}}); }
    catch { throw new Error('Unable to connect to SAMS. Check your connection and retry.'); }
    if (response.status === 401) {
      window.location.replace(loginUrl);
      throw new Error('Session expired. Please sign in again.');
    }
    if (!(response.headers.get('content-type') || '').includes('application/json'))
      throw new Error(`Unexpected server response (HTTP ${response.status}).`);
    let result;
    try { result = await response.json(); }
    catch { throw new Error('SAMS returned invalid JSON.'); }
    if (!response.ok || result.success !== true)
      throw new Error(present(result.message, `Request failed (HTTP ${response.status}).`));
    return result.data;
  }
  async function loadIdentity() {
    try {
      const profile = await jsonRequest(meApi);
      const name = present(profile?.full_name, 'Parent / Guardian');
      const initials = name.split(/\s+/).slice(0, 2).map(part => part[0]?.toUpperCase()).filter(Boolean).join('') || 'PG';
      for (const id of ['sidebarAccountName', 'topbarAccountName']) if ($(id)) $(id).textContent = name;
      for (const id of ['sidebarAvatar', 'topbarAvatar']) if ($(id)) $(id).textContent = initials;
    } catch { /* Profile is not required to browse. The school request handles errors. */ }
  }
  function todayIso() {
    const now = new Date();
    const part = n => String(n).padStart(2, '0');
    return `${now.getFullYear()}-${part(now.getMonth()+1)}-${part(now.getDate())}`;
  }
  function dateLabel(input) {
    if (!input) return 'Not announced';
    const text = String(input).slice(0, 10);
    if (!/^\d{4}-\d{2}-\d{2}$/.test(text)) return String(input);
    const [y, m, d] = text.split('-').map(Number);
    const date = new Date(y, m-1, d);
    if (date.getFullYear() !== y || date.getMonth() !== m-1 || date.getDate() !== d) return String(input);
    return new Intl.DateTimeFormat('en-GB', {day: '2-digit',month: 'short',year: 'numeric'}).format(date);
  }
  function validRounds(school) {
    if (!Array.isArray(school.admission_rounds)) return [];
    return school.admission_rounds.filter(round => round && typeof round === 'object' && validId(round.admission_round_id));
  }
  function roundStatus(round) {
    if (!round || typeof round !== 'object') return 'unknown';
    if (round.is_complete === true || round.is_complete === 1 || round.is_complete === '1') return 'closed';
    const open = round.applications_open_date;
    const close = round.applications_close_date;
    if (!/^\d{4}-\d{2}-\d{2}$/.test(String(open ?? '')) || !/^\d{4}-\d{2}-\d{2}$/.test(String(close ?? ''))) return 'unknown';
    const today = todayIso();
    if (today < open) return 'upcoming';
    if (today > close) return 'closed';
    return 'open';
  }
  const statusLabel = {open:'Applications Open', upcoming:'Upcoming', closed:'Closed / Completed',unknown:'Not Announced'};
  function mostRelevantRound(school) {
    const rounds = validRounds(school);
    return rounds.find(r => roundStatus(r) === 'open') || rounds.find(r => roundStatus(r) === 'upcoming') || rounds[0] || null;
  }
  function uniqueSchoolData(rows) {
    // Endpoint is already grouped by institution_id; de-duplicate only for defensive rendering.
    const map = new Map();
    for (const school of rows) {
      if (!school || !validId(school.institution_id)) continue;
      const id = Number(school.institution_id);
      if (!map.has(id)) map.set(id, school);
    }
    return [...map.values()].sort((a,b) => present(a.name, '').localeCompare(present(b.name, '')));
  }
  function badge(label, kind) {return make('span', `schools-chip${kind ? ' '+kind : ''}`, label);}
  function detailsLink(school) {const link = make('a','schools-detail-link','View Details →');link.href = schoolUrl(school.institution_id);return link;}
  function schoolIcon() {const box = make('span','schools-card-icon');box.append(icon('school'));return box;}
  function addressLine(school) {
    const p = make('p','schools-card-address');p.append(icon('map-pin'), document.createTextNode(present(school.address,'Address not recorded')));return p;
  }
  function roundBadge(school) {
    const round = mostRelevantRound(school);
    return badge(statusLabel[roundStatus(round)],roundStatus(round));
  }
  function card(school) {
    const item = make('article','schools-card');
    const head = make('div','schools-card-head');
    const content = make('div');
    content.append(make('h3','schools-card-title',present(school.name,'Unnamed school')), addressLine(school));
    const meta = make('div','schools-card-meta');meta.append(roundBadge(school));
    content.append(meta);head.append(schoolIcon(),content);
    const foot = make('div','schools-card-foot');
    const count = validRounds(school).length;
    foot.append(make('span','',`${count} admission round${count===1?'':'s'} recorded`),detailsLink(school));
    item.append(head,foot);return item;
  }
  function listItem(school) {
    const item = make('article','schools-list-item');const body = make('div','schools-list-body');
    body.append(make('h3','schools-card-title',present(school.name,'Unnamed school')),addressLine(school));
    const meta = make('div','schools-card-meta');meta.append(roundBadge(school));body.append(meta);
    item.append(schoolIcon(),body,detailsLink(school));return item;
  }
  function showError(target, message) {
    const wrap = $(target), text = $(target+'Text');
    if (!wrap || !text) return;
    wrap.hidden = !message;text.textContent = message || '';
  }
  function populateRounds() {
    const select = $('schoolsRound');if (!select) return;
    select.replaceChildren(make('option','','All Admission Rounds'));
    select.firstChild.value = '';
    const rounds = new Map();
    for (const school of state.schools) for (const round of validRounds(school)) {
      const id = String(round.admission_round_id);
      if (!rounds.has(id)) rounds.set(id,present(round.round_name,`Admission Round ${id}`));
    }
    for (const [id,name] of [...rounds].sort((a,b) => a[1].localeCompare(b[1]))) {
      const option = make('option','',name);option.value = id;select.append(option);
    }
  }
  function applyFilters() {
    const search = $('schoolsSearch').value.trim().toLocaleLowerCase();
    const roundId = $('schoolsRound').value;
    const wantedStatus = $('schoolsStatus').value;
    state.filtered = state.schools.filter(school => {
      const haystack = [school.name,school.address,school.email].map(v => present(v,'').toLocaleLowerCase()).join(' ');
      if (search && !haystack.includes(search)) return false;
      const rounds = validRounds(school);
      if (roundId && !rounds.some(round => String(round.admission_round_id)===roundId)) return false;
      if (wantedStatus) {
        const relevant = roundId ? rounds.filter(round => String(round.admission_round_id)===roundId) : rounds;
        if (!relevant.length && wantedStatus!=='unknown') return false;
        if (!relevant.length && wantedStatus==='unknown') return true;
        if (!relevant.some(round => roundStatus(round)===wantedStatus)) return false;
      }
      return true;
    });
    state.page = 1;
    renderList();
  }
  function renderList() {
    const results = $('schoolsResults');if (!results) return;
    results.replaceChildren();results.classList.toggle('is-list',state.view==='list');results.setAttribute('aria-busy','false');
    const total = state.filtered.length;
    const pageCount = Math.max(1,Math.ceil(total/PAGE_SIZE));
    state.page = Math.max(1,Math.min(pageCount,state.page));
    const start = (state.page-1)*PAGE_SIZE;
    const pageItems = state.filtered.slice(start,start+PAGE_SIZE);
    $('schoolsCount').textContent = total ? `Showing ${start+1} – ${start+pageItems.length} of ${total} school${total===1?'':'s'}` : 'No schools match your filters';
    if (!total) results.append(make('p','schools-empty',state.schools.length ? 'No matching schools. Try a different search or reset the filters.' : 'No schools are currently available in the directory.'));
    else for (const school of pageItems) results.append(state.view==='list'?listItem(school):card(school));
    $('schoolsCardsButton').setAttribute('aria-pressed',String(state.view==='cards'));
    $('schoolsListButton').setAttribute('aria-pressed',String(state.view==='list'));
    $('schoolsCardsButton').classList.toggle('is-active',state.view==='cards');
    $('schoolsListButton').classList.toggle('is-active',state.view==='list');
    $('schoolsPagination').hidden = pageCount<=1;
    $('schoolsPageLabel').textContent = `Page ${state.page} of ${pageCount}`;
    $('schoolsPrev').disabled = state.page<=1;
    $('schoolsNext').disabled = state.page>=pageCount;
  }
  async function loadDirectory() {
    showError('schoolsError','');$('schoolsResults').setAttribute('aria-busy','true');
    try {
      const data = await jsonRequest(institutionApi);
      if (!Array.isArray(data)) throw new Error('Unexpected schools response from SAMS.');
      state.schools = uniqueSchoolData(data);
      populateRounds();applyFilters();
    } catch (error) {
      $('schoolsResults').replaceChildren(make('p','schools-empty','Could not load schools. Use Retry loading to try again.'));
      $('schoolsResults').setAttribute('aria-busy','false');
      $('schoolsCount').textContent = 'Schools unavailable';
      $('schoolsPagination').hidden = true;
      showError('schoolsError',error.message);
    }
  }
  function fieldList(rows) {
    const dl = make('dl','schools-info-list');
    for (const [label, value] of rows) {
      const row = make('div','schools-info-row');
      row.append(make('dt','',label));
      const dd = make('dd');
      if (value && typeof value === 'object' && value.nodeType) dd.append(value);
      else dd.textContent = present(value);
      row.append(dd);dl.append(row);
    }
    return dl;
  }
  function detailCard(title, iconName) {
    const section = make('section','schools-panel-card');const h3=make('h3');h3.append(icon(iconName),document.createTextNode(title));section.append(h3);return section;
  }
  function contactLink(raw, kind) {
    const str = String(raw ?? '').trim();
    if (!str) return make('span','','Not recorded');
    const link = make('a','',str);
    if (kind==='email' && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(str)) link.href = `mailto:${str}`;
    else if (kind==='tel' && /^\+?[0-9() .-]{7,25}$/.test(str)) link.href = 'tel:'+str.replace(/[^\d+]/g,'');
    return link;
  }
  function renderRound(round) {
    const block = make('article','schools-round');const top = make('div','schools-round-top');
    top.append(make('strong','',present(round.round_name,`Admission Round ${round.admission_round_id}`)),badge(statusLabel[roundStatus(round)],roundStatus(round)));
    const info = fieldList([
      ['Applications open',dateLabel(round.applications_open_date)],
      ['Applications close',dateLabel(round.applications_close_date)],
      ['Institution round status',present(round.status,'Not recorded')]
    ]);
    block.append(top,info);return block;
  }
  function renderSchool(school) {
    const target = $('schoolDetailsContent');target.replaceChildren();
    const rounds = validRounds(school);
    const profile = make('header','schools-profile');const image = make('div','schools-profile-art');image.append(icon('school'));
    const profileMain = make('div','schools-profile-main');
    profileMain.append(make('h2','',present(school.name,'Unnamed school')),make('p','',present(school.address,'Address not recorded')));
    const pill = make('div','schools-profile-pills');pill.append(roundBadge(school),badge(`${rounds.length} admission round${rounds.length===1?'':'s'}`));profileMain.append(pill);
    profile.append(image,profileMain);
    const tabs = make('div','schools-tabs');tabs.setAttribute('role','tablist');tabs.setAttribute('aria-label','School information');
    const panels = make('div','schools-panels');
    const mainPanel = make('section','schools-panel');mainPanel.id='school-panel-overview';mainPanel.setAttribute('role','tabpanel');
    const grid = make('div','schools-detail-grid');const left=make('div','schools-detail-col');const right=make('div','schools-detail-col');
    const about=detailCard('About this School','info');about.append(make('p','','This school is listed in the SAMS institution directory. For admission schedules and eligibility, refer to the official admission-round information below.'));
    const info=detailCard('School Information','list');info.append(fieldList([
      ['Institution ID',school.institution_id],['Address',school.address],['Email',contactLink(school.email,'email')],['Telephone',contactLink(school.phone,'tel')]
    ]));
    left.append(about,info);
    const seats=detailCard('Recorded Seat Information','users');
    seats.append(fieldList([
      ['Total seats',school.total_seats],['Armed forces seats',school.armed_forces_seats],['Application editing period',school.applications_editable_period === null || school.applications_editable_period === undefined ? null : `${school.applications_editable_period} minutes`]
    ]));
    const note=detailCard('Important Information','info');note.append(make('p','','Available seat figures are taken from institution records. They are not verified Grade 1 allocations for any specific admission round. School type, teaching medium, zone and grade range are not stored in the current SAMS schema.'));
    right.append(seats,note);grid.append(left,right);mainPanel.append(grid);
    const admissionPanel = make('section','schools-panel');admissionPanel.id='school-panel-admissions';admissionPanel.setAttribute('role','tabpanel');admissionPanel.hidden=true;
    const admissionCard=detailCard('Admission Rounds','file-text');
    const list=make('div','schools-rounds');
    if (rounds.length) for(const round of rounds) list.append(renderRound(round));
    else list.append(make('p','','No admission rounds are currently recorded for this school.'));
    admissionCard.append(list);
    const callout=make('p','schools-callout','Admission availability is based on the dates recorded in SAMS, not live seat availability. Start a new application only during an eligible open admission round.');
    admissionCard.append(callout);admissionPanel.append(admissionCard);
    const contactPanel=make('section','schools-panel');contactPanel.id='school-panel-contact';contactPanel.setAttribute('role','tabpanel');contactPanel.hidden=true;
    const contactCard=detailCard('Contact Information','phone');contactCard.append(fieldList([
      ['School',school.name],['Address',school.address],['Telephone',contactLink(school.phone,'tel')],['Email',contactLink(school.email,'email')]
    ]));contactPanel.append(contactCard);
    const definitions=[['overview','Overview','layout-dashboard',mainPanel],['admissions','Admission Info','file-text',admissionPanel],['contact','Contact','phone',contactPanel]];
    const buttons=[];
    definitions.forEach(([name,label,iconName,panel],index)=>{
      const button=make('button','schools-tab');button.type='button';button.id=`school-tab-${name}`;button.setAttribute('role','tab');button.setAttribute('aria-controls',panel.id);
      button.setAttribute('aria-selected',String(index===0));button.tabIndex=index===0?0:-1;button.append(icon(iconName),document.createTextNode(label));
      panel.setAttribute('aria-labelledby',button.id);
      button.addEventListener('click',()=>selectTab(index));
      button.addEventListener('keydown',event=>{
        if (!['ArrowRight','ArrowLeft','Home','End'].includes(event.key)) return;
        event.preventDefault();let next=index;
        if(event.key==='ArrowRight') next=(index+1)%buttons.length;
        if(event.key==='ArrowLeft') next=(index+buttons.length-1)%buttons.length;
        if(event.key==='Home') next=0;
        if(event.key==='End') next=buttons.length-1;
        selectTab(next);buttons[next].focus();
      });
      buttons.push(button);tabs.append(button);panels.append(panel);
    });
    function selectTab(index){definitions.forEach((entry,i)=>{entry[3].hidden=i!==index;buttons[i].setAttribute('aria-selected',String(i===index));buttons[i].tabIndex=i===index?0:-1;});}
    target.append(profile,tabs,panels);target.setAttribute('aria-busy','false');
  }
  async function loadDetails() {
    const id = new URLSearchParams(window.location.search).get('id');
    if (!validId(id)) {
      $('schoolDetailsContent').replaceChildren(make('p','schools-empty','Invalid school ID. Return to Schools and select a school.'));
      $('schoolDetailsContent').setAttribute('aria-busy','false');
      return;
    }
    showError('schoolDetailsError','');
    try {
      const data = await jsonRequest(institutionApi);
      if (!Array.isArray(data)) throw new Error('Unexpected schools response from SAMS.');
      const school=data.find(item=>item&&Number(item.institution_id)===Number(id));
      if (!school) {
        $('schoolDetailsContent').replaceChildren(make('p','schools-empty','School not found. It may have been removed from the directory.'));
        $('schoolDetailsContent').setAttribute('aria-busy','false');
        return;
      }
      renderSchool(school);
    } catch(error) {
      $('schoolDetailsContent').replaceChildren(make('p','schools-empty','Could not load school details.'));
      $('schoolDetailsContent').setAttribute('aria-busy','false');
      showError('schoolDetailsError',error.message);
    }
  }
  loadIdentity();
  if(page==='schools') {
    $('schoolsFilters').addEventListener('submit',event=>{event.preventDefault();applyFilters();});
    $('schoolsSearch').addEventListener('input',applyFilters);
    $('schoolsRound').addEventListener('change',applyFilters);
    $('schoolsStatus').addEventListener('change',applyFilters);
    $('schoolsReset').addEventListener('click',()=>{$('schoolsFilters').reset();applyFilters();});
    $('schoolsCardsButton').addEventListener('click',()=>{state.view='cards';renderList();});
    $('schoolsListButton').addEventListener('click',()=>{state.view='list';renderList();});
    $('schoolsPrev').addEventListener('click',()=>{if(state.page>1){state.page--;renderList();}});
    $('schoolsNext').addEventListener('click',()=>{if(state.page*PAGE_SIZE<state.filtered.length){state.page++;renderList();}});
    $('schoolsRetry').addEventListener('click',loadDirectory);
    loadDirectory();
  } else {
    $('schoolDetailsRetry').addEventListener('click',loadDetails);
    loadDetails();
  }
})();
