document.addEventListener('DOMContentLoaded', () => {
    const tableBody = document.getElementById('session-table-body');
    const searchInput = document.getElementById('session-search');
    const filterToggle = document.getElementById('session-filter-toggle');
    const filterPanel = document.getElementById('session-filter-panel');
    const clearFilters = document.getElementById('session-clear-filters');

    const filterCount = document.getElementById('session-filter-count');
    const activeFilter = document.getElementById('session-active-filter');
    const activeBoardName = document.getElementById('session-active-board-name');
    const clearBoard = document.getElementById('session-clear-board');

    const countLabel = document.getElementById('session-count');
    const emptyState = document.getElementById('session-empty-state');
    const emptyMessage = document.getElementById('session-empty-message');
    const tableWrap = document.getElementById('session-table-wrap');
    const pagination = document.getElementById('session-pagination');
    const pageNumbers = document.getElementById('session-page-numbers');
    const previousButton = document.getElementById('session-previous');
    const nextButton = document.getElementById('session-next');

    const scheduleToggle = document.getElementById('session-schedule-toggle');
    const scheduleForm = document.getElementById('session-scheduler');
    const scheduleClose = document.getElementById('session-scheduler-close');
    const scheduleCancel = document.getElementById('session-scheduler-cancel');
    const scheduleBoard = document.getElementById('schedule-board');
    const scheduleTitle = document.getElementById('schedule-title');
    const scheduleDate = document.getElementById('schedule-date');
    const scheduleTime = document.getElementById('schedule-time');
    const scheduleWriter = document.getElementById('schedule-writer');

    if (!tableBody) return;

    const PAGE_SIZE = Number.MAX_SAFE_INTEGER;
    let currentPage = 1;

    let rows = Array.from(tableBody.querySelectorAll('[data-session-row]'));

    const getSelectedValue = (name) =>
        document.querySelector(`input[name="${name}"]:checked`)?.value || 'all';

    const setSelectedValue = (name, value) => {
        const input = document.querySelector(
            `input[name="${name}"][value="${CSS.escape(value)}"]`
        );

        if (input) input.checked = true;
    };

    const getBoardName = (boardId) => {
        const option = Array.from(scheduleBoard.options)
            .find((item) => item.value === boardId);

        return option ? option.textContent.trim() : boardId;
    };

    const getBoardWriters = (boardId) => {
        const option = Array.from(scheduleBoard.options)
            .find((item) => item.value === boardId);

        if (!option) return [];

        try {
            return JSON.parse(option.dataset.writers || '[]');
        } catch {
            return [];
        }
    };

    const formatDate = (dateValue) => {
        const date = new Date(`${dateValue}T00:00:00`);

        if (Number.isNaN(date.getTime())) return dateValue;

        return new Intl.DateTimeFormat('en', {
            weekday: 'short',
            day: 'numeric',
            month: 'long'
        }).format(date);
    };

    const formatTime = (timeValue) => {
        const [hours, minutes] = timeValue.split(':').map(Number);

        if (!Number.isFinite(hours) || !Number.isFinite(minutes)) {
            return timeValue;
        }

        const date = new Date();
        date.setHours(hours, minutes, 0, 0);

        return new Intl.DateTimeFormat('en', {
            hour: 'numeric',
            minute: '2-digit',
            hour12: true
        }).format(date);
    };

    const getFilteredRows = () => {
        const query = (searchInput.value || '').trim().toLowerCase();
        const board = getSelectedValue('session-board');
        const status = getSelectedValue('session-status');

        return rows
            .filter((row) => row.dataset.status !== 'completed')
            .filter((row) => board === 'all' || row.dataset.boardId === board)
            .filter((row) => status === 'all' || row.dataset.status === status)
            .filter((row) => !query || row.dataset.search.includes(query))
            .sort((a, b) => {
                const aStatus = a.dataset.status;
                const bStatus = b.dataset.status;

                if (aStatus !== bStatus) {
                    return aStatus === 'live' ? -1 : 1;
                }

                const aDate = a.dataset.sortDate || '';
                const bDate = b.dataset.sortDate || '';

                return aDate.localeCompare(bDate);
            });
    };

    const updateActiveBoard = () => {
        const board = getSelectedValue('session-board');

        if (board === 'all') {
            activeFilter.hidden = true;
            return;
        }

        activeBoardName.textContent = getBoardName(board);
        activeFilter.hidden = false;
    };

    const updateFilterCount = () => {
        const board = getSelectedValue('session-board');
        const status = getSelectedValue('session-status');
        const count = (board !== 'all' ? 1 : 0) + (status !== 'all' ? 1 : 0);

        filterCount.textContent = count;
        filterCount.hidden = count === 0;
        updateActiveBoard();
    };

    const renderPagination = (pageCount) => {
        pageNumbers.replaceChildren();

        for (let page = 1; page <= pageCount; page++) {
            const button = document.createElement('button');

            button.type = 'button';
            button.className = 'session-page-number';
            button.textContent = page;

            if (page === currentPage) {
                button.setAttribute('aria-current', 'page');
            }

            button.addEventListener('click', () => {
                currentPage = page;
                render();
            });

            pageNumbers.appendChild(button);
        }

        previousButton.disabled = currentPage <= 1;
        nextButton.disabled = currentPage >= pageCount;
    };

    const render = () => {
        const filteredRows = getFilteredRows();
        const total = filteredRows.length;
        const pageCount = Math.max(1, Math.ceil(total / PAGE_SIZE));

        if (currentPage > pageCount) currentPage = pageCount;

        const start = (currentPage - 1) * PAGE_SIZE;
        const visibleRows = filteredRows.slice(start, start + PAGE_SIZE);

        rows.forEach((row) => {
            row.hidden = true;
        });

        visibleRows.forEach((row) => {
            row.hidden = false;
            tableBody.appendChild(row);
        });

        countLabel.textContent = `${total} ${total === 1 ? 'Session' : 'Sessions'}`;

        const isEmpty = total === 0;

        emptyState.hidden = !isEmpty;
        tableWrap.hidden = isEmpty;
        pagination.hidden = isEmpty;

        if (isEmpty) {
            const hasFilters =
                searchInput.value.trim() !== '' ||
                getSelectedValue('session-board') !== 'all' ||
                getSelectedValue('session-status') !== 'all';

            emptyMessage.textContent = hasFilters
                ? 'Try a different search or clear your filters.'
                : 'Schedule a session to get started.';
        }

        renderPagination(pageCount);
        updateFilterCount();
    };

    // Search
    searchInput.addEventListener('input', () => {
        currentPage = 1;
        render();
    });

    // Filters
    filterToggle.addEventListener('click', () => {
        filterPanel.hidden = !filterPanel.hidden;
        filterToggle.setAttribute('aria-expanded', String(!filterPanel.hidden));
    });

    document.querySelectorAll(
        'input[name="session-board"], input[name="session-status"]'
    ).forEach((input) => {
        input.addEventListener('change', () => {
            currentPage = 1;
            render();

            const board = getSelectedValue('session-board');
            const url = new URL(window.location.href);

            if (board === 'all') {
                url.searchParams.delete('board');
            } else {
                url.searchParams.set('board', board);
            }

            window.history.replaceState({}, '', url);
        });
    });

    clearFilters.addEventListener('click', () => {
        setSelectedValue('session-board', 'all');
        setSelectedValue('session-status', 'all');
        searchInput.value = '';
        currentPage = 1;
        render();
    });

    clearBoard.addEventListener('click', () => {
        setSelectedValue('session-board', 'all');
        currentPage = 1;
        render();

        const url = new URL(window.location.href);
        url.searchParams.delete('board');
        window.history.replaceState({}, '', url);
    });

    // Close the filter panel when clicking outside it.
    document.addEventListener('click', (event) => {
        if (
            !filterPanel.hidden &&
            !filterPanel.contains(event.target) &&
            !filterToggle.contains(event.target)
        ) {
            filterPanel.hidden = true;
            filterToggle.setAttribute('aria-expanded', 'false');
        }
    });

    // Pagination controls
    previousButton.addEventListener('click', () => {
        if (currentPage > 1) {
            currentPage--;
            render();
        }
    });

    nextButton.addEventListener('click', () => {
        const pageCount = Math.max(
            1,
            Math.ceil(getFilteredRows().length / PAGE_SIZE)
        );

        if (currentPage < pageCount) {
            currentPage++;
            render();
        }
    });

    // Scheduling panel
    const populateWriters = () => {
        const writers = getBoardWriters(scheduleBoard.value);

        scheduleWriter.replaceChildren();

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Select a writer';
        scheduleWriter.appendChild(placeholder);

        writers.forEach((writer) => {
            const option = document.createElement('option');
            option.value = writer;
            option.textContent = writer;
            scheduleWriter.appendChild(option);
        });
    };

    const getNextTitle = (boardId) => {
        const count = rows.filter(
            (row) => row.dataset.boardId === boardId
        ).length;

        return `Verification batch ${count + 1}`;
    };

    const openScheduler = () => {
        const selectedBoard = getSelectedValue('session-board');

        if (selectedBoard !== 'all') {
            scheduleBoard.value = selectedBoard;
        }

        populateWriters();
        scheduleTitle.value = getNextTitle(scheduleBoard.value);

        scheduleForm.hidden = false;
        scheduleToggle.hidden = true;
        scheduleDate.min = new Date().toISOString().slice(0, 10);
    };

    const closeScheduler = () => {
        scheduleForm.hidden = true;
        scheduleToggle.hidden = false;
        scheduleForm.reset();
        populateWriters();
    };

    scheduleToggle.addEventListener('click', openScheduler);
    scheduleClose.addEventListener('click', closeScheduler);
    scheduleCancel.addEventListener('click', closeScheduler);

    scheduleBoard.addEventListener('change', () => {
        populateWriters();
        scheduleTitle.value = getNextTitle(scheduleBoard.value);
    });

    // Add a new session to the current page's temporary table.
    scheduleForm.addEventListener('submit', (event) => {
        event.preventDefault();

        if (!scheduleForm.reportValidity()) return;

        const boardId = scheduleBoard.value;
        const title = scheduleTitle.value.trim();
        const date = scheduleDate.value;
        const time = scheduleTime.value;
        const writer = scheduleWriter.value;

        if (!boardId || !title || !date || !time || !writer) return;

        const row = document.createElement('tr');
        const id = `temporary-${Date.now()}`;
        const boardName = getBoardName(boardId);

        row.dataset.sessionRow = '';
        row.dataset.sessionId = id;
        row.dataset.boardId = boardId;
        row.dataset.status = 'scheduled';
        row.dataset.sortDate = `${date}${time}`;
        row.dataset.search = `${title} ${boardName} ${writer}`.toLowerCase();

        const cells = [
            { className: 'session-enter-cell' },
            { className: 'session-title-cell', text: title },
            { text: boardName },
            { text: formatDate(date) },
            { className: 'session-time-cell', text: formatTime(time) },
            { text: writer }
        ];

        cells.forEach((item, index) => {
            const cell = document.createElement('td');

            if (item.className) cell.className = item.className;

            if (index === 0) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'session-enter-button';
                button.disabled = true;
                button.textContent = '›';
                button.setAttribute('aria-label', 'Session opens when it starts');
                cell.appendChild(button);
            } else {
                cell.textContent = item.text;
            }

            row.appendChild(cell);
        });

        const statusCell = document.createElement('td');
        const statusLabel = document.createElement('span');
        const statusDot = document.createElement('span');

        statusLabel.className = 'session-status status-scheduled';
        statusDot.className = 'session-status-dot';

        statusLabel.append(statusDot, document.createTextNode('Scheduled'));
        statusCell.appendChild(statusLabel);
        row.appendChild(statusCell);

        rows.push(row);
        currentPage = 1;

        closeScheduler();
        render();
    });

    // Initialize
    rows.forEach((row) => {
        const dateCell = row.children[3];
        const timeCell = row.children[4];

        if (dateCell && timeCell) {
            row.dataset.sortDate =
                `${dateCell.textContent.trim()} ${timeCell.textContent.trim()}`;
        }
    });

    populateWriters();
    render();
});