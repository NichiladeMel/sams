<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../core/ValidatesId.php';
require_once __DIR__ . '/../../models/Session.php';

class SessionApiController
{
    use ValidatesId;

    public function index(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);

        $ids = $this->requireIds($params, ['boardId'], 'Invalid board ID.');
        if ($ids === null) return;
        [$boardId] = $ids;

        if (!Session::memberOfBoard($boardId, (int) $user['sub'])) {
            Response::json(403, false, null, 'You are not a member of this board.'); return;
        }

        Response::json(
            200,
            true,
            Session::allForBoard($boardId),
            'Sessions retrieved.'
        );
    }

    public function show(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);

        $ids = $this->requireIds($params, ['boardId', 'sessionId'], 'Invalid ID.');
        if ($ids === null) return;
        [$boardId, $sessionId] = $ids;

        if (!Session::memberOfBoard($boardId, (int) $user['sub'])) {
            Response::json(403, false, null, 'You are not a member of this board.'); return;
        }

        $session = Session::find($sessionId, $boardId);

        if ($session === null) {
            Response::json(404, false, null, 'Session not found.');
            return;
        }

        Response::json(200, true, $session, 'Session retrieved.');
    }

    public function store(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);

        $boardId = $this->positiveId($params['boardId'] ?? null);
        $body = json_decode(file_get_contents('php://input'), true) ?? [];

        if ($boardId !== null) {
            // Sessions are always scheduled for the board's current (earliest incomplete) level —
            // whatever the client sent for evaluation_level_id is ignored.
            $body['evaluation_level_id'] = Session::currentLevelForBoard($boardId);
        }

        $errors = $this->validate($body);

        if ($boardId === null) {
            $errors['boardId'] = 'A valid board ID is required.';
        }
        if ($boardId !== null && !Session::memberOfBoard($boardId, (int) $user['sub'])) {
            Response::json(403, false, null, 'You are not a member of this board.'); return;
        }
        if ($boardId !== null && $body['evaluation_level_id'] === null) {
            Response::json(422, false, null, 'This institution has no current evaluation level to schedule a session for.');
            return;
        }

        if ($errors !== []) {
            Response::json(422, false, null, 'Validation failed.', $errors);
            return;
        }
        if ($boardId !== null && !Session::memberOfBoard($boardId, (int) $user['sub'])) {
            Response::json(403, false, null, 'You are not a member of this board.'); return;
        }

        $sessionId = Session::create(
            $boardId,
            trim($body['title']),
            $body['scheduled_for'],
            (int) $user['sub'],
            (int) $body['evaluation_level_id'],
            isset($body['writer_id']) ? (int) $body['writer_id'] : null
        );

        Response::json(
            201,
            true,
            ['session_id' => $sessionId],
            'Session created.'
        );
    }

    public function update(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);

        $ids = $this->ids($params, ['boardId', 'sessionId']);
        $body = json_decode(file_get_contents('php://input'), true) ?? [];

        $errors = $this->validate($body);

        if ($ids === null) {
            $errors['id'] = 'Valid board and session IDs are required.';
        }

        if ($errors !== []) {
            Response::json(422, false, null, 'Validation failed.', $errors);
            return;
        }

        [$boardId, $sessionId] = $ids;
        $updated = Session::update(
            $sessionId,
            $boardId,
            trim($body['title']),
            $body['scheduled_for'],
            (int) $body['evaluation_level_id'],
            isset($body['writer_id']) ? (int) $body['writer_id'] : null,
            (int) $user['sub']
        );

        if (!$updated) {
            Response::json(404, false, null, 'Session not found.');
            return;
        }

        Response::json(200, true, null, 'Session updated.');
    }

    public function destroy(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);

        $ids = $this->requireIds($params, ['boardId', 'sessionId'], 'Invalid ID.');
        if ($ids === null) return;
        [$boardId, $sessionId] = $ids;

        $deleted = Session::softDelete(
            $sessionId,
            $boardId,
            (int) $user['sub']
        );

        if (!$deleted) {
            Response::json(404, false, null, 'Session not found.');
            return;
        }

        Response::json(200, true, null, 'Session deleted.');
    }

    public function start(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);
        $ids = $this->ids($params, ['boardId', 'sessionId']);
        [$boardId, $sessionId] = $ids ?? [null, null];
        if ($ids === null || !Session::start($sessionId, $boardId, (int) $user['sub'])) {
            Response::json(404, false, null, 'Session cannot be started.'); return;
        }
        Response::json(200, true, null, 'Session started.');
    }

    public function end(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);
        $ids = $this->requireIds($params, ['boardId', 'sessionId'], 'Invalid session or board ID.');
        if ($ids === null) return;
        [$boardId, $sessionId] = $ids;
        $result = Session::end($sessionId, $boardId, (int) $user['sub']);
        if (!$result['ok']) {
            Response::json(409, false, $result['pending'] ?? null, $result['message']); return;
        }
        Response::json(200, true, null, 'Session ended.');
    }

    # Signoff is done one by one for now.
    # bulk sign off will come soon
    public function signoff(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);
        $ids = $this->ids($params, ['boardId', 'sessionId']);
        [$boardId, $sessionId] = $ids ?? [null, null];
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $applicationId = $this->positiveId($body['application_id'] ?? null);
        $decision = $body['decision'] ?? null;
        $lastHistoryId = $this->positiveId($body['last_history_id'] ?? null);
        if ($ids === null || $applicationId === null
            || $lastHistoryId === null
            || !is_string($decision)
            || !Session::signOffApplication($sessionId, $boardId, $applicationId, (int) $user['sub'], $decision, $lastHistoryId)) {
            Response::json(403, false, null, 'Application cannot be signed off.'); return;
        }
        Response::json(200, true, null, 'Application signed off.');
    }

    public function signoffAll(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);
        $ids = $this->requireIds($params, ['boardId', 'sessionId'], 'Invalid session or board ID.');
        if ($ids === null) return;
        [$boardId, $sessionId] = $ids;

        $count = Session::signOffAllVerified($sessionId, $boardId, (int) $user['sub']);

        Response::json(200, true, ['verified' => $count], $count > 0
            ? "Verified {$count} application" . ($count === 1 ? '' : 's') . '.'
            : 'No applications are ready to verify.');
    }

    public function reschedule(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);
        $ids = $this->ids($params, ['boardId', 'sessionId']);
        [$boardId, $sessionId] = $ids ?? [null, null];
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $scheduledFor = trim((string)($body['date'] ?? '')) . ' ' . trim((string)($body['time'] ?? '')) . ':00';
        if ($ids === null || strtotime($scheduledFor) === false || !Session::reschedule($sessionId, $boardId, $scheduledFor, (int) $user['sub'])) {
            Response::json(422, false, null, 'Session cannot be rescheduled.'); return;
        }
        Response::json(200, true, null, 'Session rescheduled.');
    }

    public function writer(array $params): void
    {
        Auth::requireApiRole(['board_member']);
        $ids = $this->ids($params, ['boardId', 'sessionId']);
        [$boardId, $sessionId] = $ids ?? [null, null];
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $writerId = $this->positiveId($body['writer_id'] ?? null);
        $userId = (int)Auth::requireApiRole(['board_member'])['sub'];
        if ($ids === null || $writerId === null || !Session::assignWriter($sessionId, $boardId, $writerId, $userId)) {
            Response::json(422, false, null, 'Writer could not be assigned.'); return;
        }
        Response::json(200, true, null, 'Writer assigned.');
    }

    private function validate(array $body): array
    {
        $errors = [];

        if (
            !isset($body['title']) ||
            !is_string($body['title']) ||
            trim($body['title']) === '' ||
            mb_strlen(trim($body['title'])) > 100
        ) {
            $errors['title'] = 'Title is required and must be under 100 characters.';
        }

        if (
            !isset($body['scheduled_for']) ||
            !is_string($body['scheduled_for']) ||
            strtotime($body['scheduled_for']) === false
        ) {
            $errors['scheduled_for'] = 'A valid scheduled_for datetime is required.';
        }

        if (
            !isset($body['evaluation_level_id']) ||
            filter_var($body['evaluation_level_id'], FILTER_VALIDATE_INT) === false
        ) {
            $errors['evaluation_level_id'] = 'A valid evaluation level is required.';
        }

        return $errors;
    }

}
