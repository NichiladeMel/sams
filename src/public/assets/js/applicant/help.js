/* SAMS Applicant — Help & Support (Milestone 10).
 * !! Local, read-only FAQ search. No support submission API is claimed.
 * !! No user input is inserted as HTML, sent to a server, or persisted.
 */
(() => {
  'use strict';
  if (document.body.dataset.applicantView !== 'help') return;

  const searchArea = document.getElementById('helpSearchControls');
  const searchInput = document.getElementById('helpSearch');
  const clearButton = document.getElementById('helpClear');
  const resetButton = document.getElementById('helpResetSearch');
  const resultCount = document.getElementById('helpResultCount');
  const noResults = document.getElementById('helpNoResults');
  const buttons = [...document.querySelectorAll('[data-help-topic]')];
  const items = [...document.querySelectorAll('.help-question[data-help-category]')];

  if (!searchArea || !searchInput || !clearButton || !resetButton || !resultCount || !noResults || items.length === 0) return;

  let activeTopic = 'all';
  const normalize = value => String(value || '').normalize('NFKC').toLocaleLowerCase().trim().replace(/\s+/g, ' ');
  const searchable = new Map(items.map(item => [item, normalize(item.textContent)]));

  function update() {
    const query = normalize(searchInput.value);
    let shown = 0;

    for (const item of items) {
      const topicMatches = activeTopic === 'all' || item.dataset.helpCategory === activeTopic;
      const textMatches = query.length === 0 || searchable.get(item).includes(query);
      const visible = topicMatches && textMatches;
      item.hidden = !visible;
      // An expanded answer must not remain open when it is filtered out.
      if (!visible) item.open = false;
      if (visible) shown += 1;
    }

    resultCount.textContent = `Showing ${shown} of ${items.length} questions`;
    noResults.hidden = shown !== 0;
    clearButton.hidden = query.length === 0;
    for (const button of buttons) {
      const selected = button.dataset.helpTopic === activeTopic;
      button.classList.toggle('is-active', selected);
      button.setAttribute('aria-pressed', String(selected));
    }
  }

  function reset() {
    searchInput.value = '';
    activeTopic = 'all';
    update();
    searchInput.focus();
  }

  searchInput.addEventListener('input', update);
  clearButton.addEventListener('click', reset);
  resetButton.addEventListener('click', reset);
  for (const button of buttons) {
    button.addEventListener('click', () => {
      activeTopic = button.dataset.helpTopic || 'all';
      update();
    });
  }

  // FAQ deep links work even if navigation lands on a collapsed <details>.
  // Only known, locally rendered IDs may be opened.
  function openFragment() {
    let id;
    try { id = decodeURIComponent(window.location.hash.slice(1)); }
    catch { return; } // Ignore invalid URL fragments.
    if (!id.startsWith('faq-')) return;
    const item = items.find(entry => entry.id === id);
    if (!item) return;
    searchInput.value = '';
    activeTopic = 'all';
    update();
    item.open = true;
  }

  searchArea.hidden = false;
  update();
  openFragment();
  window.addEventListener('hashchange', openFragment);
})();
