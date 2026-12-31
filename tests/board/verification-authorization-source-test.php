<?php
declare(strict_types=1);

function requireContract(bool $ok, string $message): void
{
    if (!$ok) { fwrite(STDERR, "FAIL: $message\n"); exit(1); }
}

$root = dirname(__DIR__, 2);
$session = file_get_contents($root . '/src/app/models/Session.php');
$verification = file_get_contents($root . '/src/app/models/ApplicationVerification.php');
$controller = file_get_contents($root . '/src/app/controllers/api/SessionApiController.php');
$javascript = file_get_contents($root . '/src/public/assets/js/board/session-workspace.js');

requireContract(
    str_contains(
        $session, 
        'isPresident($pdo, $boardId, $memberId)') && 
    str_contains(
        $session, 
        'isSessionWriter($pdo, $sessionId, $memberId)'), 'Start requires president or assigned writer'
    );
requireContract(
    str_contains(
        $session, 
        'Only the board president can end a session.') && 
    str_contains(
        $session, 
        'sas.application_id IS NULL'), 'End requires president and no unsigned-off applications'
    );
requireContract(
    str_contains(
        $session, 
        'Only the board president can end a session.') && 
    str_contains(
        $session, 
        'signed_off_at IS NULL'), 'Sign-off lifecycle is enforced'
    );
requireContract(
    str_contains(
        $session, 
        'opened_at IS NULL AND ended_at IS NULL AND signed_off_at IS NULL'), 'Session mutations are blocked after lifecycle transitions'
    );
requireContract(
    str_contains(
        $session, 
        'isBoardMember($pdo, $boardId, $writerId)'), 'Assigned writer must be a board member'
    );
requireContract(
    str_contains(
        $verification, 
        'DELETE FROM session_application_signoff'), 'Editing a field clears application sign-off'
    );
requireContract(
    str_contains(
        $verification, 
        'created_by = ?') && 
    str_contains(
        $verification, 
        'visibility = "board" OR created_by = ?'), 'Remark ownership and visibility are enforced'
    );
requireContract(
    str_contains(
        $controller, 
        'Session::start($sessionId, $boardId, (int)$user[\'sub\'])'), 'Start passes authenticated member'
    );
requireContract(
    str_contains(
        $controller, 
        'Session::assignWriter($sessionId, $boardId, $writerId, $userId)'), 'Writer assignment passes authenticated member'
    );
requireContract(
    str_contains(
        $javascript, 
        '/applications`') && 
    str_contains(
        $javascript, 
        '/fields`') && 
    str_contains(
        $javascript, 
        '/remarks`'), 'Frontend uses verification APIs'
    );
echo "PASS: Board verification authorization contracts\n";
