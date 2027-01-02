/**
 * Institution-admin List Generation page: view a generated list or a
 * category's ranked applicants (both read-only, document-shaped popups), and
 * the "Generate List" form.
 *
 * The first paint (Generated Lists table + List by Category) is rendered
 * server-side by partials/institution/list-overview.php - this file reads
 * the same data back out of the #listGenerationData JSON island, then takes
 * over for the popups and the generate form. All mock data for now; nothing
 * here calls the backend. The real draft/ranking endpoints
 * (/api/institution/list-generation and friends) and their JS
 * (iaInitCreateListDraft()/iaLoadListDrafts()/iaLoadListSeatCapacity() in
 * institution-admin.js) still exist and are untouched - they target the old
 * page's element ids, none of which exist here anymore, so they either
 * no-op via their own guard clause or fail quietly in a background fetch
 * that nothing on this page depends on. See
 * InstitutionController::listGeneration() for the reconciliation note.
 */

const listData = JSON.parse(document.getElementById('listGenerationData').textContent);

function listEl(tag, text, className) {
    const node = document.createElement(tag);
    if (text) node.textContent = text;
    if (className) node.className = className;
    return node;
}

function listOpenOverlay(node) {
    node.classList.add('show');
}

function listCloseOverlay(node) {
    node.classList.remove('show');
}

/* ===== Generated lists table (PHP renders the first paint; this re-renders it after Generate List adds one) ===== */

function renderGeneratedListsTable() {
    const tbody = document.querySelector('#generatedTitle').closest('.panel').querySelector('tbody');
    tbody.innerHTML = '';

    if (!listData.generatedLists.length) {
        const row = listEl('tr');
        const cell = listEl('td', 'No lists have been generated for this round yet.', 'list-empty-note');
        cell.colSpan = 3;
        row.append(cell);
        tbody.append(row);
        return;
    }

    listData.generatedLists.forEach((list, index) => {
        const row = listEl('tr', '', 'list-clickable-row');
        const nameCell = listEl('td');
        const link = document.createElement('button');
        link.type = 'button';
        link.className = 'list-entry-link';
        link.textContent = list.name;
        link.addEventListener('click', () => showListView(list));
        nameCell.append(link);
        row.append(nameCell, listEl('td', list.generatedDate), listEl('td', list.round));
        row.addEventListener('click', (event) => {
            if (!event.target.closest('button')) showListView(list);
        });
        tbody.append(row);
    });
}

/* ===== View a generated list ===== */

const listViewOverlay = document.getElementById('listViewModalOverlay');

function showListView(list) {
    document.getElementById('listViewTitle').textContent = list.name;

    const headRow = listEl('tr');
    headRow.append(listEl('th', 'Applicant'));
    if (list.showScore) headRow.append(listEl('th', 'Score'));
    if (list.showCategory) headRow.append(listEl('th', 'Category'));
    document.getElementById('listViewHead').replaceChildren(headRow);

    const rows = list.applicants.map((applicant) => {
        const row = listEl('tr');
        row.append(listEl('td', applicant.name));
        if (list.showScore) row.append(listEl('td', applicant.score.toFixed(1)));
        if (list.showCategory) row.append(listEl('td', applicant.category));
        return row;
    });
    document.getElementById('listViewRows').replaceChildren(...rows);

    listOpenOverlay(listViewOverlay);
}

document.querySelectorAll('[data-list-btn]').forEach((btn) => {
    btn.addEventListener('click', () => showListView(listData.generatedLists[Number(btn.dataset.listBtn)]));
});
document.querySelectorAll('tr[data-list-index]').forEach((row) => {
    row.addEventListener('click', (event) => {
        if (!event.target.closest('button')) showListView(listData.generatedLists[Number(row.dataset.listIndex)]);
    });
});

document.getElementById('closeListView').addEventListener('click', () => listCloseOverlay(listViewOverlay));

/* ===== View a category's ranked applicants ===== */

const categoryViewOverlay = document.getElementById('categoryViewModalOverlay');

function showCategoryView(category) {
    document.getElementById('categoryViewTitle').textContent = category.name;

    const ranked = category.applicants.slice().sort((a, b) => b.score - a.score);
    const rows = ranked.map((applicant) => {
        const row = listEl('tr');
        row.append(listEl('td', applicant.name), listEl('td', applicant.score.toFixed(1)));
        return row;
    });

    if (!rows.length) {
        const row = listEl('tr');
        const cell = listEl('td', 'No applicants have applied under this category yet.', 'list-empty-note');
        cell.colSpan = 2;
        row.append(cell);
        rows.push(row);
    }

    document.getElementById('categoryViewRows').replaceChildren(...rows);
    listOpenOverlay(categoryViewOverlay);
}

document.querySelectorAll('[data-category-btn]').forEach((btn) => {
    btn.addEventListener('click', () => showCategoryView(listData.listCategories[Number(btn.dataset.categoryBtn)]));
});
document.querySelectorAll('[data-category-index]').forEach((entry) => {
    entry.addEventListener('click', (event) => {
        if (!event.target.closest('button')) showCategoryView(listData.listCategories[Number(entry.dataset.categoryIndex)]);
    });
});

document.getElementById('closeCategoryView').addEventListener('click', () => listCloseOverlay(categoryViewOverlay));

/* ===== Generate a new list ===== */

const generateOverlay = document.getElementById('generateModalOverlay');
const generateForm = document.getElementById('generateForm');

document.getElementById('generateBtn').addEventListener('click', () => {
    generateForm.reset();
    listOpenOverlay(generateOverlay);
});

document.getElementById('closeGenerateModal').addEventListener('click', () => listCloseOverlay(generateOverlay));
document.getElementById('cancelGenerate').addEventListener('click', () => listCloseOverlay(generateOverlay));

generateForm.addEventListener('submit', (event) => {
    event.preventDefault();
    const name = document.getElementById('generateName').value.trim();
    const round = document.getElementById('generateRound').value.trim();
    if (!name || !round) return;

    listData.generatedLists.unshift({
        name,
        round,
        generatedDate: new Intl.DateTimeFormat('en-GB', { dateStyle: 'medium' }).format(new Date()),
        showScore: document.getElementById('generateShowScore').checked,
        showCategory: document.getElementById('generateShowCategory').checked,
        applicants: listData.applicantPool,
    });
    renderGeneratedListsTable();
    listCloseOverlay(generateOverlay);
});

/* ===== Shared backdrop / Escape handling ===== */

[listViewOverlay, categoryViewOverlay, generateOverlay].forEach((overlay) => {
    overlay.addEventListener('click', (event) => {
        if (event.target === overlay) listCloseOverlay(overlay);
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    [listViewOverlay, categoryViewOverlay, generateOverlay].forEach((overlay) => {
        if (overlay.classList.contains('show')) listCloseOverlay(overlay);
    });
});
