/**
 * Institution-admin dashboard: pipeline round switching, the evaluation-round
 * editor, and the assign-board flow.
 *
 * The first paint (current round's stepper + board progress) is rendered
 * server-side by partials/institution/pipeline-progress.php - this file reads
 * the same data back out of the #dashboardData JSON island so it never has to
 * re-derive or disagree with what PHP already put on the page, then takes
 * over for everything interactive. All mock data for now; nothing here calls
 * the backend.
 */

const dashData = JSON.parse(document.getElementById('dashboardData').textContent);
let dashSelectedRound = dashData.selectedRound;

function dashEl(tag, text, className) {
    const node = document.createElement(tag);
    if (text) node.textContent = text;
    if (className) node.className = className;
    return node;
}

function dashButton(label, className, handler) {
    const node = dashEl('button', label, className);
    node.type = 'button';
    node.addEventListener('click', handler);
    return node;
}

function dashOpenModal(overlay) {
    document.getElementById('dashModalBackdrop').classList.add('show');
    overlay.classList.add('show');
}

function dashCloseModal(overlay) {
    overlay.classList.remove('show');
    const anyOpen = document.querySelector('.dash-modal-overlay.show');
    if (!anyOpen) document.getElementById('dashModalBackdrop').classList.remove('show');
}

/* ===== Stepper + hero + board progress (round switching) ===== */

function dashIsLocked(stage) {
    return stage.state === 'done' || stage.state === 'current';
}

function dashRenderStepperSelection() {
    document.querySelectorAll('#heroStepper .dash-hero-step').forEach((li) => {
        const isSelected = li.dataset.round === dashSelectedRound;
        li.classList.toggle('is-selected', isSelected);
        const btn = li.querySelector('.dash-hero-step-btn');
        if (btn) btn.setAttribute('aria-pressed', String(isSelected));
    });
}

function dashRenderHeroCount() {
    const stage = dashData.pipelineSteps.find((item) => item.label === dashSelectedRound);
    document.getElementById('heroApplicantsCount').textContent = stage ? stage.startingApplicants : 0;
}

function dashRenderBoardProgress() {
    document.getElementById('progressRoundLabel').textContent = dashSelectedRound ? ' — ' + dashSelectedRound : '';

    const boards = dashData.boardProgressByRound[dashSelectedRound] || [];
    const list = document.getElementById('boardProgressList');
    list.innerHTML = '';

    if (!boards.length) {
        list.append(dashEl('li', 'No boards are active during this round.', 'dash-empty-note'));
        return;
    }

    boards.forEach((board) => {
        const percent = board.completed ? 100 : Math.round((board.reviewed / board.total) * 100);
        const item = dashEl('li', '', 'dash-progress-item' + (board.completed ? ' is-complete' : ''));

        const heading = dashEl('div', '', 'dash-progress-heading');
        const nameWrap = dashEl('span');
        nameWrap.append(document.createTextNode(board.name));
        if (board.completed) {
            const badge = dashEl('span', '', 'dash-progress-complete-badge');
            badge.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"></path></svg> Round completed';
            nameWrap.append(badge);
        }
        heading.append(nameWrap, dashEl('span', percent + '%', 'dash-progress-percent'));

        const track = dashEl('div', '', 'dash-progress-track');
        const fill = dashEl('span', '', 'dash-progress-fill');
        fill.style.width = percent + '%';
        track.append(fill);

        const caption = dashEl('p', '', 'dash-progress-caption');
        caption.innerHTML = board.completed
            ? 'Round completed &mdash; ' + board.total + '/' + board.total + ' applications reviewed'
            : '<strong>' + board.reviewed + ' of ' + board.total + '</strong> applications reviewed';

        item.append(heading, track, caption);
        list.append(item);
    });
}

document.querySelectorAll('[data-round-btn]').forEach((btn) => {
    btn.addEventListener('click', () => {
        dashSelectedRound = btn.dataset.roundBtn;
        dashRenderStepperSelection();
        dashRenderHeroCount();
        dashRenderBoardProgress();
    });
});

/* ===== Evaluation-round editor ===== */

const stagesModalOverlay = document.getElementById('stagesModalOverlay');
let dashStagesDraft = [];
let dashDraggedIndex = null;
let dashExpandedIndex = null;

function dashRenderStageRows() {
    const wrap = document.getElementById('stageRows');
    wrap.innerHTML = '';

    dashStagesDraft.forEach((stage, index) => {
        const locked = dashIsLocked(stage);
        const isExpanded = index === dashExpandedIndex;
        const item = dashEl('li', '', 'dash-stage-item' + (isExpanded ? ' is-expanded' : ''));

        const head = dashEl('div', '', 'dash-stage-item-head');

        if (locked) {
            const lock = dashEl('span', '', 'dash-stage-lock-icon');
            lock.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>';
            lock.title = 'Already started - dates are locked';
            head.append(lock);
        } else {
            const handle = dashEl('span', '', 'dash-stage-drag-handle');
            handle.innerHTML = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.5"></circle><circle cx="15" cy="6" r="1.5"></circle><circle cx="9" cy="12" r="1.5"></circle><circle cx="15" cy="12" r="1.5"></circle><circle cx="9" cy="18" r="1.5"></circle><circle cx="15" cy="18" r="1.5"></circle></svg>';
            head.append(handle);
            item.draggable = true;
        }

        head.append(dashEl('span', stage.label || '(untitled round)', 'dash-stage-item-name'));
        if (locked) {
            head.append(dashEl('span', stage.state === 'done' ? 'Done' : 'In progress', 'dash-stage-item-state'));
        }

        const toggleBtn = dashButton('', 'dash-stage-toggle-btn', () => {
            dashExpandedIndex = isExpanded ? null : index;
            dashRenderStageRows();
        });
        toggleBtn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>';
        toggleBtn.setAttribute('aria-label', 'Expand dates for ' + (stage.label || 'this round'));
        head.append(toggleBtn);

        item.append(head);

        if (isExpanded) {
            const body = dashEl('div', '', 'dash-stage-item-body');

            if (locked) {
                body.append(dashEl('p', "This round has already started, so its dates can't be changed.", 'readonly-note'));
                const dl = dashEl('dl', '', 'dash-stage-readonly-dates');
                const startDiv = dashEl('div');
                startDiv.append(dashEl('dt', 'Starts'), dashEl('dd', stage.startDate || '—'));
                const endDiv = dashEl('div');
                endDiv.append(dashEl('dt', 'Ends'), dashEl('dd', stage.endDate || '—'));
                dl.append(startDiv, endDiv);
                body.append(dl);
            } else {
                const startField = dashEl('div', '', 'form-group');
                const startInput = document.createElement('input');
                startInput.value = stage.startDate;
                startInput.placeholder = 'e.g. 1 Nov 2026';
                startField.append(dashEl('label', 'Starts'), startInput);

                const endField = dashEl('div', '', 'form-group');
                const endInput = document.createElement('input');
                endInput.value = stage.endDate;
                endInput.placeholder = 'e.g. 20 Nov 2026';
                endField.append(dashEl('label', 'Ends'), endInput);

                const actions = dashEl('div', '', 'dash-stage-date-actions');
                actions.append(
                    dashButton('Save dates', 'btn-primary', () => {
                        if (!window.confirm('Change the dates for "' + (stage.label || 'this round') + '"?')) return;
                        stage.startDate = startInput.value.trim();
                        stage.endDate = endInput.value.trim();
                        dashExpandedIndex = null;
                        dashRenderStageRows();
                    }),
                    dashButton('Remove round', 'btn-danger', () => {
                        dashStagesDraft.splice(index, 1);
                        dashExpandedIndex = null;
                        dashRenderStageRows();
                    })
                );

                body.append(startField, endField, actions);
            }

            item.append(body);
        }

        if (!locked) {
            item.addEventListener('dragstart', () => {
                dashDraggedIndex = index;
                item.classList.add('is-dragging');
            });
            item.addEventListener('dragend', () => item.classList.remove('is-dragging'));
            item.addEventListener('dragover', (event) => {
                if (dashDraggedIndex === null) return;
                event.preventDefault();
                item.classList.add('is-drop-target');
            });
            item.addEventListener('dragleave', () => item.classList.remove('is-drop-target'));
            item.addEventListener('drop', (event) => {
                event.preventDefault();
                item.classList.remove('is-drop-target');
                if (dashDraggedIndex === null || dashDraggedIndex === index) return;
                const [moved] = dashStagesDraft.splice(dashDraggedIndex, 1);
                dashStagesDraft.splice(index, 0, moved);
                dashDraggedIndex = null;
                dashRenderStageRows();
            });
        }

        wrap.append(item);
    });
}

document.getElementById('editStagesBtn').addEventListener('click', () => {
    dashStagesDraft = dashData.pipelineSteps.map((stage) => Object.assign({}, stage));
    dashExpandedIndex = null;
    dashRenderStageRows();
    dashOpenModal(stagesModalOverlay);
});

document.getElementById('addStageBtn').addEventListener('click', () => {
    const name = window.prompt('Name for the new evaluation round:');
    if (!name || !name.trim()) return;
    dashStagesDraft.push({ label: name.trim(), state: '', startDate: '', endDate: '', startingApplicants: 0 });
    dashExpandedIndex = dashStagesDraft.length - 1;
    dashRenderStageRows();
});

document.getElementById('stagesForm').addEventListener('submit', (event) => {
    event.preventDefault();
    dashData.pipelineSteps = dashStagesDraft.filter((stage) => stage.label.trim());

    if (!dashData.pipelineSteps.some((stage) => stage.label === dashSelectedRound)) {
        const current = dashData.pipelineSteps.find((stage) => stage.state === 'current');
        dashSelectedRound = (current || dashData.pipelineSteps[0]).label;
    }

    dashRenderHeroStepper();
    dashRenderHeroCount();
    dashRenderBoardProgress();
    dashCloseModal(stagesModalOverlay);
});

document.getElementById('closeStagesModal').addEventListener('click', () => dashCloseModal(stagesModalOverlay));
document.getElementById('cancelStages').addEventListener('click', () => dashCloseModal(stagesModalOverlay));

/** Rebuilds the stepper from scratch - only needed after the round list itself changes (reorder/add/remove), not on a plain selection click. */
function dashRenderHeroStepper() {
    const stepper = document.getElementById('heroStepper');
    stepper.innerHTML = '';
    const stepCount = dashData.pipelineSteps.length;

    dashData.pipelineSteps.forEach((stage, index) => {
        const isSelected = stage.label === dashSelectedRound;
        const li = dashEl('li', '', 'dash-hero-step' + (stage.state ? ' is-' + stage.state : '') + (isSelected ? ' is-selected' : ''));
        li.dataset.round = stage.label;

        if (index < stepCount - 1) {
            li.append(dashEl('span', '', 'dash-hero-step-connector' + (stage.state === 'done' ? ' is-done' : '')));
        }

        const btn = dashButton('', 'dash-hero-step-btn', () => {
            dashSelectedRound = stage.label;
            dashRenderStepperSelection();
            dashRenderHeroCount();
            dashRenderBoardProgress();
        });
        btn.setAttribute('aria-pressed', String(isSelected));
        btn.setAttribute('aria-label', 'Show board progress for ' + stage.label);

        const dot = dashEl('span', stage.state === 'done' ? '✓' : String(index + 1), 'dash-hero-step-dot');
        const label = dashEl('span', '', 'dash-hero-step-label');
        label.append(document.createTextNode(stage.label), dashEl('span', stage.startDate + ' – ' + stage.endDate, 'dash-hero-step-dates'));
        btn.append(dot, label);

        li.append(btn);
        stepper.append(li);
    });
}

/* ===== Assign board ===== */

const assignBoardModalOverlay = document.getElementById('assignBoardModalOverlay');

document.getElementById('assignBoardBtn').addEventListener('click', () => {
    document.getElementById('assignBoardRoundNote').textContent = 'Give a board a batch of applications from "' + dashSelectedRound + '" to evaluate.';
    const select = document.getElementById('assignBoardSelect');
    select.innerHTML = '';
    dashData.allBoards.forEach((name) => select.append(new Option(name, name)));
    document.getElementById('assignBoardCount').value = '';
    document.getElementById('assignBoardMessage').textContent = '';
    dashOpenModal(assignBoardModalOverlay);
});

document.getElementById('assignBoardForm').addEventListener('submit', (event) => {
    event.preventDefault();
    const boardName = document.getElementById('assignBoardSelect').value;
    const count = parseInt(document.getElementById('assignBoardCount').value, 10);
    if (!count || count < 1) return;

    if (!dashData.boardProgressByRound[dashSelectedRound]) {
        dashData.boardProgressByRound[dashSelectedRound] = [];
    }
    const roundBoards = dashData.boardProgressByRound[dashSelectedRound];

    if (roundBoards.some((board) => board.name === boardName)) {
        const message = document.getElementById('assignBoardMessage');
        message.textContent = boardName + ' is already assigned to this round.';
        message.style.color = 'var(--color-danger)';
        return;
    }

    roundBoards.push({ name: boardName, reviewed: 0, total: count, completed: false });
    dashCloseModal(assignBoardModalOverlay);
    dashRenderBoardProgress();
});

document.getElementById('closeAssignBoardModal').addEventListener('click', () => dashCloseModal(assignBoardModalOverlay));
document.getElementById('cancelAssignBoard').addEventListener('click', () => dashCloseModal(assignBoardModalOverlay));

/* ===== Shared backdrop / Escape handling ===== */

document.getElementById('dashModalBackdrop').addEventListener('click', () => {
    [stagesModalOverlay, assignBoardModalOverlay].forEach((overlay) => {
        if (overlay.classList.contains('show')) dashCloseModal(overlay);
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    [stagesModalOverlay, assignBoardModalOverlay].forEach((overlay) => {
        if (overlay.classList.contains('show')) dashCloseModal(overlay);
    });
});
