/**
 * Institution-admin Board Manager page: boards table, the fixed member-roster
 * pane, member/board detail drawers, and the add-member / assign-to-board /
 * remove-member flows (all via one reused editor modal).
 *
 * The first paint (boards table + alphabetical roster) is rendered
 * server-side by partials/institution/board-roster.php - this file reads the
 * same data back out of the #rosterData JSON island, then takes over for
 * everything interactive. All mock data for now; nothing here calls the
 * backend. The real /api/institution/board-members endpoints and
 * iaInitBoardMemberManagement() (institution-admin.js) still exist and are
 * untouched - that function targets the old paginated-table markup's element
 * ids, none of which exist on this page anymore, so it already no-ops via its
 * own guard clause. See InstitutionController::boardMemberManagement() for
 * the reconciliation note.
 */

const rosterData = JSON.parse(document.getElementById('rosterData').textContent);
const members = rosterData.members;
const boards = rosterData.boards;
const roles = rosterData.roles;

function rosterEl(tag, text, className) {
    const node = document.createElement(tag);
    if (text) node.textContent = text;
    if (className) node.className = className;
    return node;
}

function rosterButton(label, className, handler) {
    const node = rosterEl('button', label, className);
    node.type = 'button';
    node.addEventListener('click', handler);
    return node;
}

function rosterAvatar(name, className) {
    const initials = String(name).trim().split(/\s+/).slice(0, 2).map((part) => part[0]).join('').toUpperCase();
    return rosterEl('span', initials, 'roster-avatar ' + className);
}

function rosterOpenOverlay(node) {
    node.classList.add('show');
}

function rosterCloseOverlay(node) {
    node.classList.remove('show');
}

let selectedMember = null;
const rosterBackdrop = document.getElementById('rosterModalBackdrop');

/* ===== Boards table ===== */

function renderBoardsTable() {
    document.querySelectorAll('[data-board-btn]').forEach((btn) => {
        btn.onclick = () => showBoard(btn.dataset.boardBtn);
    });
    document.querySelectorAll('tr[data-board]').forEach((row) => {
        row.onclick = (event) => {
            if (!event.target.closest('button')) showBoard(row.dataset.board);
        };
    });
}

/* ===== Member roster (search + list) ===== */

function renderRoster() {
    const query = document.getElementById('rosterSearch').value.trim().toLowerCase();
    const results = members
        .filter((member) => member.name.toLowerCase().includes(query))
        .sort((a, b) => a.name.localeCompare(b.name));

    document.getElementById('rosterCount').textContent = results.length + (results.length === 1 ? ' member' : ' members');

    const list = document.getElementById('rosterList');
    list.innerHTML = '';

    if (!results.length) {
        const li = rosterEl('li', query ? 'No members match your search.' : 'Add a member to start your roster.', 'roster-empty-note');
        list.append(li);
        return;
    }

    results.forEach((member) => {
        const li = rosterEl('li', '', 'roster-list-row' + (member === selectedMember ? ' is-selected' : ''));
        const link = rosterButton('', 'roster-member-link', () => showMember(member));
        link.append(rosterAvatar(member.name, 'roster-avatar--md'), rosterEl('span', member.name));
        li.append(link, rosterEl('span', '›', 'roster-count'));
        li.addEventListener('click', (event) => {
            if (!event.target.closest('button')) showMember(member);
        });
        list.append(li);
    });
}

/* ===== Member drawer ===== */

const memberDrawer = document.getElementById('memberDrawer');

function renderMemberDrawer() {
    document.getElementById('memberDrawerAvatar').replaceChildren(rosterAvatar(selectedMember.name, 'roster-avatar--lg'));
    document.getElementById('memberDrawerName').textContent = selectedMember.name;
    document.getElementById('memberDrawerEmail').textContent = selectedMember.email || '—';
    document.getElementById('memberDrawerAdded').textContent = selectedMember.added;
    document.getElementById('memberDrawerActive').textContent = selectedMember.active;

    const rows = selectedMember.boards.map((assignment, index) => {
        const row = rosterEl('div', '', 'roster-assignment-row');
        const info = rosterEl('div', '', 'roster-assignment-info');
        const text = rosterEl('div');
        text.append(rosterEl('strong', assignment.name), rosterEl('div', assignment.role, 'roster-assignment-role'));
        info.append(text);
        const editBtn = rosterButton('Edit', 'roster-action-btn roster-action-btn--ghost', () => assignmentForm(index));
        editBtn.setAttribute('aria-label', 'Edit assignment to ' + assignment.name);
        row.append(info, editBtn);
        return row;
    });

    document.getElementById('memberAssignments').replaceChildren(
        ...(rows.length ? rows : [rosterEl('p', 'This member has no board assignments.', 'roster-drawer-subtext')])
    );
    document.getElementById('assignBoardBtn').disabled = selectedMember.boards.length === boards.length;
}

function showMember(member) {
    selectedMember = member;
    renderMemberDrawer();
    renderRoster();
    rosterOpenOverlay(memberDrawer);
    rosterOpenOverlay(rosterBackdrop);
    document.getElementById('closeMemberDrawer').focus();
}

function closeMemberDrawer() {
    selectedMember = null;
    rosterCloseOverlay(memberDrawer);
    rosterCloseOverlay(rosterBackdrop);
    renderRoster();
}

document.getElementById('closeMemberDrawer').addEventListener('click', closeMemberDrawer);
document.getElementById('removeMemberBtn').addEventListener('click', () => {
    openEditor('Remove member profile', [rosterEl('p', 'Remove ' + selectedMember.name + ' and their assignments from this roster?')], 'Remove profile', () => {
        const name = selectedMember.name;
        members.splice(members.indexOf(selectedMember), 1);
        closeMemberDrawer();
        document.getElementById('rosterStatus').textContent = name + ' was removed from the roster.';
        return true;
    });
});

/* ===== Board drawer ===== */

const boardDrawer = document.getElementById('boardDrawer');

function showBoard(boardName) {
    document.getElementById('boardDrawerTitle').textContent = boardName;

    const assigned = members.filter((member) => member.boards.some((assignment) => assignment.name === boardName));
    const memberRows = assigned.map((member) => {
        const assignment = member.boards.find((item) => item.name === boardName);
        const row = rosterEl('div', '', 'roster-assignment-row');
        const info = rosterEl('div', '', 'roster-assignment-info');
        info.append(rosterAvatar(member.name, 'roster-avatar--md'), rosterEl('strong', member.name));
        row.append(info, rosterEl('span', assignment.role, 'roster-assignment-role'));
        return row;
    });
    document.getElementById('boardDrawerMembers').replaceChildren(
        ...(memberRows.length ? memberRows : [rosterEl('p', 'No members assigned yet.', 'roster-drawer-subtext')])
    );

    const stages = rosterData.boardStages[boardName] || [];
    const badges = stages.map((stage) => rosterEl('span', stage, 'roster-stage-badge'));
    document.getElementById('boardDrawerStages').replaceChildren(
        ...(badges.length ? badges : [rosterEl('p', 'Not assigned to a pipeline stage yet.', 'roster-drawer-subtext')])
    );

    rosterOpenOverlay(boardDrawer);
    rosterOpenOverlay(rosterBackdrop);
    document.getElementById('closeBoardDrawer').focus();
}

function closeBoardDrawer() {
    rosterCloseOverlay(boardDrawer);
    rosterCloseOverlay(rosterBackdrop);
    document.getElementById('addMemberBtn').focus();
}

document.getElementById('closeBoardDrawer').addEventListener('click', closeBoardDrawer);

/* ===== Shared editor modal (add member / assign-to-board / remove confirm) ===== */

const editorOverlay = document.getElementById('editorModalOverlay');
const editorForm = document.getElementById('editorForm');
let onSave = null;

function field(label, input) {
    const container = rosterEl('div', '', 'form-group');
    container.append(rosterEl('label', label), input);
    return container;
}

function selectField(name, values, current) {
    const input = document.createElement('select');
    input.name = name;
    values.forEach((value) => input.append(new Option(value, value, value === current, value === current)));
    return input;
}

function openEditor(title, fields, saveLabel, callback) {
    document.getElementById('editorModalTitle').textContent = title;
    document.getElementById('editorModalFields').replaceChildren(...fields);
    const saveBtn = document.getElementById('saveEditor');
    saveBtn.textContent = saveLabel;
    saveBtn.className = saveLabel === 'Remove profile' ? 'btn-danger' : 'btn-primary';
    onSave = callback;
    rosterOpenOverlay(editorOverlay);
}

function assignmentForm(index) {
    const current = index === undefined ? undefined : selectedMember.boards[index];
    const available = boards.filter((name) => name === (current && current.name) || !selectedMember.boards.some((assignment) => assignment.name === name));
    const fields = [
        field('Board', selectField('board', available, current && current.name)),
        field('Role', selectField('role', roles, (current && current.role) || 'Member')),
    ];
    if (current) {
        fields.push(rosterButton('Remove from this board', 'btn-danger', () => {
            selectedMember.boards.splice(index, 1);
            rosterCloseOverlay(editorOverlay);
            renderMemberDrawer();
            renderBoardsTable();
            document.getElementById('assignBoardBtn').focus();
        }));
    }
    openEditor(current ? 'Edit board assignment' : 'Add to a board', fields, current ? 'Save changes' : 'Add to Board', (values) => {
        const assignment = { name: values.board, role: values.role };
        if (current) selectedMember.boards[index] = assignment;
        else selectedMember.boards.push(assignment);
        renderMemberDrawer();
        return true;
    });
}

document.getElementById('addMemberBtn').addEventListener('click', () => {
    const nameInput = document.createElement('input');
    nameInput.name = 'name';
    nameInput.required = true;
    nameInput.maxLength = 80;

    const emailInput = document.createElement('input');
    emailInput.type = 'email';
    emailInput.name = 'email';
    emailInput.required = true;

    const fields = [
        field('Full name', nameInput),
        field('Email', emailInput),
        field('Role', selectField('role', roles, 'Member')),
        field('Board assignment', selectField('board', boards, boards[0])),
    ];

    openEditor('Add board member', fields, 'Add Member', (values) => {
        const name = values.name.trim();
        if (!name) {
            nameInput.setCustomValidity('Enter a name.');
            nameInput.reportValidity();
            return false;
        }
        const added = new Intl.DateTimeFormat('en-GB', { dateStyle: 'medium' }).format(new Date());
        members.push({
            name,
            email: values.email.trim(),
            added,
            active: 'Never active',
            boards: [{ name: values.board, role: values.role }],
        });
        document.getElementById('rosterSearch').value = '';
        renderRoster();
        document.getElementById('rosterStatus').textContent = name + ' was added to the roster.';
        return true;
    });
    nameInput.addEventListener('input', () => nameInput.setCustomValidity(''));
});

document.getElementById('assignBoardBtn').addEventListener('click', () => assignmentForm());

editorForm.addEventListener('submit', (event) => {
    event.preventDefault();
    const values = Object.fromEntries(new FormData(editorForm));
    if (onSave(values)) {
        rosterCloseOverlay(editorOverlay);
        (selectedMember ? document.getElementById('closeMemberDrawer') : document.getElementById('addMemberBtn')).focus();
        renderBoardsTable();
    }
});

document.getElementById('cancelEditor').addEventListener('click', () => rosterCloseOverlay(editorOverlay));
editorOverlay.addEventListener('click', (event) => {
    if (event.target === editorOverlay) rosterCloseOverlay(editorOverlay);
});

/* ===== Shared backdrop / Escape handling ===== */

document.getElementById('rosterModalBackdrop').addEventListener('click', () => {
    if (editorOverlay.classList.contains('show')) rosterCloseOverlay(editorOverlay);
    else if (boardDrawer.classList.contains('show')) closeBoardDrawer();
    else if (memberDrawer.classList.contains('show')) closeMemberDrawer();
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    if (editorOverlay.classList.contains('show')) rosterCloseOverlay(editorOverlay);
    else if (boardDrawer.classList.contains('show')) closeBoardDrawer();
    else if (memberDrawer.classList.contains('show')) closeMemberDrawer();
});

document.getElementById('rosterSearch').addEventListener('input', renderRoster);

renderBoardsTable();
