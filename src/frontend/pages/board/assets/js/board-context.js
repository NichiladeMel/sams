// Shared board/role context for the merged board president + board member frontend.
// A board_member's role (president vs member) is per-board, so it is kept in
// sessionStorage (per tab) rather than the JWT, and re-applied on every page load.

const BOARD_KEY = 'sams_current_board';
const BOARDS_KEY = 'sams_boards';

function getCurrentBoard() {
    try {
        return JSON.parse(sessionStorage.getItem(BOARD_KEY));
    } catch (e) {
        return null;
    }
}

function getBoards() {
    try {
        return JSON.parse(sessionStorage.getItem(BOARDS_KEY)) || [];
    } catch (e) {
        return [];
    }
}

function setCurrentBoard(board) {
    sessionStorage.setItem(BOARD_KEY, JSON.stringify(board));
}

function setBoards(boards) {
    sessionStorage.setItem(BOARDS_KEY, JSON.stringify(boards));
}

function isPresident() {
    const board = getCurrentBoard();
    return !!board && board.role === 'president';
}

function initialsOf(name) {
    if (!name) return '??';
    const parts = name.trim().split(/\s+/);
    return (parts[0][0] + (parts[1] ? parts[1][0] : '')).toUpperCase();
}

// Runs on every board page: redirects back to login if there's no board context,
// fills in the header/sidebar with the active board + role, and hides/disables
// anything marked data-role="president-only" when the viewer isn't the president.
function applyRoleGating(rootBasePath) {
    const board = getCurrentBoard();

    if (!board) {
        window.location.href = (rootBasePath || '../../../') + 'login.html';
        return;
    }

    const president = board.role === 'president';
    const roleLabel = president ? 'Board President' : 'Board member';
    const initials = initialsOf(board.memberName || board.boardName);

    document.querySelectorAll('[data-board-name]').forEach(el => { el.textContent = board.boardName; });
    document.querySelectorAll('[data-role-label]').forEach(el => { el.textContent = roleLabel; });
    document.querySelectorAll('[data-user-avatar]').forEach(el => { el.textContent = initials; });

    document.querySelectorAll('[data-role="president-only"]').forEach(el => {
        if (!president) {
            el.classList.add('locked');
            el.setAttribute('disabled', 'disabled');
            el.querySelectorAll('button, input, select, a').forEach(control => control.setAttribute('disabled', 'disabled'));
        }
    });
}
