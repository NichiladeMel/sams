document.addEventListener('DOMContentLoaded', () => {
    const body = document.querySelector('#session-table-body, #sessions-table-body');
    const boardId = body.dataset.boardId;
    const columns = boardId ? [0,2,-1,1,1,3,5] : [0,1,2,3,4,5,6];
    const drawer = document.getElementById('session-review-drawer');
    const actionDialog = document.getElementById('session-action-dialog');
    const actionFormSlot = actionDialog.querySelector('[data-action-form]');
    const actionError = actionDialog.querySelector('.session-action-error');
    const formSlot = drawer.querySelector('[data-form]');
    const boards = JSON.parse(document.getElementById('session-board-data').textContent);
    let row;
    const cell = index => row.cells[columns[index]];

    function showToast(message, isError = false) {
        let container = document.getElementById('workspace-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'workspace-toast-container';
            container.setAttribute('role', 'status');
            container.setAttribute('aria-live', 'polite');
            document.body.append(container);
        }
        const toast = document.createElement('div');
        toast.className = 'workspace-toast' + (isError ? ' is-error' : '');
        toast.textContent = message;
        container.append(toast);
        setTimeout(() => toast.remove(), 10000);
    }

    const board = () => {
        const currentBoardId = String(boardId || row.dataset.boardId);
        return boards.find(item => String(item.id) === currentBoardId);
    };

    const text = index => {
        if (boardId && index === 2) return board().name;
        if (boardId && index === 3) return cell(index).querySelector('strong').textContent.trim();
        if (boardId && index === 4) return cell(index).querySelector('span').textContent.trim();
        return cell(index).textContent.trim();
    };
    const search = document.getElementById('session-search');
    const secondaryButton = boardId ? 'board-secondary-button' : 'session-filter-button';
    const primaryButton = boardId ? 'board-primary-button' : 'session-schedule-button';
    drawer.querySelector('[data-close]').className = secondaryButton;
    const button = (label, action, style = secondaryButton) =>
        '<button type="button" class="'+style+'" data-action="'+action+'">'+label+'</button>';
    const statusText = {live:'Live now',scheduled:'Scheduled',completed:'Ended'};
    const canStart = () => board().isPresident || String(row.dataset.writerIds || '').split(',').includes(String(board().currentMemberId));

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            window.location.reload();
        }
    });

    function render() {
        const status = row.dataset.status;
        drawer.querySelector('h2').textContent = text(1);
        const details = drawer.querySelector('[data-details]');
        const pill = cell(6).firstElementChild.cloneNode(true);
        const list = document.createElement('dl');
        
        const currentBoard = board();
        if (!currentBoard) {
            console.error('Board data not found for session row:', row);
            return;
        }

        const saved = (currentBoard.sessions || []).find(
            session => String(session.id) === String(row.dataset.sessionId)
        );
        
        const fields = [
            ['Board', text(2)], ['Your role', board().isPresident ? 'President' : 'Board member'],
            ['Institution', board().institution], ['Admission stage', board().stage],
            ['Scheduled date', text(3)], ['Scheduled start time', text(4)], ['Writers', text(5)],
            ['Applications reviewed', boardId ? row.cells[4].textContent.trim() : saved?.reviewed ?? (status === 'scheduled' ? '—' : 0)]
        ];
        if (row.dataset.opened) fields.push(['Opened at', row.dataset.opened]);
        if (row.dataset.ended) fields.push(['Ended at', row.dataset.ended]);
        fields.forEach(([label, value]) => {
            const term = document.createElement('dt');
            const detail = document.createElement('dd');
            const group = document.createElement('div');
            term.textContent = label;
            detail.textContent = value;
            group.append(term, detail);
            list.append(group);
        });
        details.replaceChildren(pill, list);
        let actions = '';
        if (status === 'live') {
            actions = button('Enter session','enter',primaryButton);
            if (board().isPresident) {
                actions += button('Add writer','writer') + button('End session','end',secondaryButton+' session-drawer-end');
            }
        }
        if (status === 'scheduled' && canStart()) {
            actions = button('Start session','start',primaryButton) + button('Reschedule session','reschedule');
        }
        const actionGroup = drawer.querySelector('.session-drawer-actions');
        actionGroup.innerHTML = actions;
        actionGroup.hidden = !actions;
        formSlot.replaceChildren();
    }

    function enhanceRows() {
        body.querySelectorAll('tr[data-session-row]').forEach(item => {
            const cell = item.cells[0];
            if (cell.querySelector('[data-session-details]')) return;
            const control = document.createElement('button');
            control.type = 'button';
            control.className = boardId ? 'board-session-enter-button' : 'session-enter-button';
            control.dataset.sessionDetails = '';
            control.setAttribute('aria-label','View details for '+item.cells[columns[1]].textContent.trim());
            control.setAttribute('aria-haspopup','dialog');
            control.textContent = '›';
            cell.replaceChildren(control);
        });
    }
    new MutationObserver(enhanceRows).observe(body,{childList:true});
    enhanceRows();
    body.addEventListener('click', event => {
        row = event.target.closest('tr[data-session-row]');
        if (!row) return;
        render();
        drawer.showModal();
    });
    drawer.addEventListener('close', () => {
        (row?.querySelector('[data-session-details]')?.isConnected
            ? row.querySelector('[data-session-details]')
            : search || document.getElementById('show-session-form'))?.focus();
    });
    drawer.querySelector('[data-close]').onclick = () => drawer.close();
    drawer.addEventListener('click', event => {
        const action = event.target.closest('[data-action]')?.dataset.action;
        if (!action) return;
        if (action === 'enter') {
            const params = new URLSearchParams({
                board: String(board().id),
                session_id: String(row.dataset.sessionId)
            });

            location.href = '/board/session-workspace?' + params.toString();
            return;
        }
        if (action === 'cancel') { 
            drawer.close(); 
            return; 
        }
        const form = document.createElement('form');
        form.dataset.action = action;
        const fields = {
            start:'<p>Start this session now?</p>',
            end:'<p>End this session now?</p>',
            reschedule:'<label>New date<input type="date" name="date" required></label><label>New start time<input type="time" name="time" required></label>',
            writer:'<label>Board member<select name="writer" required></select></label>'
        };
        const labels = {start:'Start session',end:'End session',reschedule:'Save new time',writer:'Add writer'};
        form.innerHTML = fields[action]+'<div class="session-drawer-actions"><button class="'+primaryButton+'">'+labels[action]+'</button>'+button('Cancel','cancel')+'</div>';
        
        if (action === 'writer') {
            const available = board().members.filter(member => !text(5).split(', ').includes(member.name));
            if (!available.length) {
                showToast('All board members are already assigned as writers.', true);
                return;
            }
            form.elements.writer.append(...available.map(member => new Option(member.name, member.id)));
        }
        
        if (action === 'reschedule') {
            const original = board().sessions.find(
                item => String(item.id) === String(row.dataset.sessionId)
            );

            form.elements.date.value = row.dataset.date || original?.date || '';
            form.elements.time.value = row.dataset.time || original?.time || '';
        }

        actionFormSlot.replaceChildren(form);
        actionDialog.querySelector('#session-action-title').textContent = labels[action];
        actionError.hidden = true;
        actionDialog.showModal();
        (form.querySelector('input,select') || form.querySelector('button')).focus();
    });

    actionDialog.addEventListener('click', event => {
        const cancelButton = event.target.closest('[data-action="cancel"]');

        if (cancelButton) {
            actionDialog.close();
            actionFormSlot.replaceChildren();
        }
    });

    actionDialog.addEventListener('submit', async event => {
        event.preventDefault();
        const form = event.target;
        const action = form.dataset.action;
        const endpoint = `/api/board/boards/${encodeURIComponent(board().id)}/sessions/${encodeURIComponent(row.dataset.sessionId)}`;
        const urls = {start: `${endpoint}/start`, end: `${endpoint}/end`, reschedule: `${endpoint}/reschedule`, writer: `${endpoint}/writer`};
        const payload = action === 'reschedule'
            ? {date: form.elements.date.value, time: form.elements.time.value}
            : action === 'writer' ? {writer_id: Number(form.elements.writer.value)}
            : {};
        if (urls[action]) {
            const submitButton = form.querySelector('button[type="submit"]');
            if (submitButton) submitButton.disabled = true;
            try {
                const response = await fetch(urls[action], {
                    method: 'POST', credentials: 'same-origin',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                    body: JSON.stringify(payload)
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok || result.success === false) {
                    throw new Error(result.message || 'Could not save the session change.');
                }
            } catch (error) {
                actionError.textContent = error.message;
                actionError.hidden = false;
                if (submitButton) submitButton.disabled = false;
                return;
            }
        }
        const stamp = new Date().toLocaleString('en-LK',{timeZone:'Asia/Colombo',dateStyle:'medium',timeStyle:'short'});
        if (action === 'start' || action === 'end') {
            const status = action === 'start' ? 'live' : 'completed';
            row.dataset.status = status;
            row.dataset[action === 'start' ? 'opened' : 'ended'] = stamp;
            const pill = cell(6).firstElementChild;
            pill.className = boardId ? 'session-status-label is-'+status : 'session-status status-'+status;
            pill.replaceChildren(pill.firstElementChild, document.createTextNode(statusText[status]));
            const filter = document.querySelector('input[name="session-status"]:checked');
            if (filter && filter.value !== 'all' && filter.value !== status) {
                document.querySelector('input[name="session-status"][value="all"]').checked = true;
            }
        }
        if (action === 'writer') cell(5).textContent = [text(5), form.elements.writer.selectedOptions[0].textContent].filter(Boolean).join(', ');
        if (action === 'reschedule') {
            row.dataset.date = form.elements.date.value;
            row.dataset.time = form.elements.time.value;
            const date = new Date(row.dataset.date+'T'+row.dataset.time);
            const dateLabel = boardId ? cell(3).querySelector('strong') : cell(3);
            const timeLabel = boardId ? cell(4).querySelector('span') : cell(4);
            dateLabel.textContent = date.toLocaleDateString('en-GB',{weekday:'short',day:'numeric',month:boardId ? 'short' : 'long'});
            timeLabel.textContent = date.toLocaleTimeString('en-US',{hour:'numeric',minute:'2-digit'});
            row.dataset.sortDate = row.dataset.date+row.dataset.time;
        }
        row.dataset.search = [text(1),text(2),text(5)].join(' ').toLowerCase();
        search?.dispatchEvent(new Event('input'));
        render();
        showToast({start:'Session started.',end:'Session ended.',writer:'Writer added.',reschedule:'Session rescheduled.'}[action]);
        actionDialog.close();
        drawer.querySelector('[data-close]').focus();
    });
});
