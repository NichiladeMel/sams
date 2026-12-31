<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/ValidatesId.php';
require_once __DIR__ . '/../../models/Announcement.php';
require_once __DIR__ . '/../../models/Session.php';

class BoardApiController {
    use ValidatesId;

    public function completeRound(array $params): void {
        $user = Auth::requireApiRole(['board_member']);

        $ids = $this->requireIds($params, ['boardId'], 'Board not found.', 404);
        if ($ids === null) return;
        [$boardId] = $ids;

        $evaluationLevelId = Session::currentLevelForBoard($boardId);
        if ($evaluationLevelId === null) {
            Response::json(404, false, null, 'This board has no current evaluation level.');
            return;
        }

        $completed = Session::completeRound($boardId, $evaluationLevelId, (int) $user['sub']);
        if (!$completed) {
            Response::json(
                403,
                false,
                null,
                'The verification round cannot be completed yet. Every allocated application must be Verified or Rejected.'
            );
            return;
        }

        $record = Session::roundCompletion($boardId, $evaluationLevelId);
        Response::json(200, true, $record, 'Verification round completed.');
    }

    public function createAnnouncement(array $params): void {
        $user = Auth::requireApiRole(['board_member']);
        
        $ids = $this->requireIds($params, ['boardId'], 'Board not found.', 404);
        if ($ids === null) return;
        [$boardId] = $ids;

        $input = json_decode(file_get_contents('php://input'));
        if (!$input instanceof stdClass) {
            Response::json(400, false, null, 'Expected a JSON object.');
            return;
        }

        $title = $input -> title ?? '';
        $body = $input -> body ?? '';

        $errors =[];
        if (!self::isValidText($title, 150)) {
            $errors['title'] = 'Enter a title of 1 to 150 characters.';
        }
        if (!self::isValidText($body, 600)) {
            $errors['body'] = 'Enter a message of 1 to 600 characters.';
        }
        if ($errors !== []) {
            Response::json(422, false, null, 'Validation failed.', $errors);
            return;
        }

        $announcementId = Announcement::createForBoard(
            $boardId,
            (int) $user['sub'],
            trim($title),
            trim($body)
        );

        if ($announcementId === null) {
            Response::json(404, false, null, 'Board not found or unavailable for posting.');
            return;
        }

        Response::json(201, true, ['announcement_id' => $announcementId], 'Announcement created.');
    }

    public function deleteAnnouncement(array $params): void {
        $user = Auth::requireApiRole(['board_member']);
        $ids = $this->ids($params, ['boardId', 'announcementId']);
        [$boardId, $announcementId] = $ids ?? [null, null];

        if ($ids === null
            || !Announcement::deleteForAuthor($boardId, $announcementId, (int) $user['sub'])) {
            Response::json(404, false, null, 'Announcement not found.');
            return;
        }

        Response::json(200, true, null, 'Announcement deleted.');
    }

    public function markAnnouncementRead(array $params): void {
        $user = Auth::requireApiRole(['board_member']);

        $ids = $this->requireIds($params, ['announcementId'], 'Announcement not found.', 404);
        if ($ids === null) return;
        [$announcementId] = $ids;

        Announcement::markRead($announcementId, (int) $user['sub']);

        Response::json(200, true, null, 'Announcement marked as read.');
    }

    private static function isValidText(mixed $value, int $maxLength): bool {
        if (!is_string($value)) {
            return false;
        }

        $length = preg_match_all('/./su', trim($value));
        return $length >= 1 && $length <= $maxLength;
    }
}
