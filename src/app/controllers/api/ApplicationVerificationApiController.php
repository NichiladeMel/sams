<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../core/ValidatesId.php';
require_once __DIR__ . '/../../models/ApplicationVerification.php';

class ApplicationVerificationApiController
{
    use ValidatesId;

    public function queue(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);
        $ids = $this->ids($params, ['boardId', 'sessionId']);

        if ($ids === null) {
            Response::json(422, false, null, 'Invalid board or session ID.');
            return;
        }

        [$boardId, $sessionId] = $ids;
        $data = ApplicationVerification::queue($boardId, $sessionId, (int) $user['sub']);
        if ($data === null) {
            Response::json(403, false, null, 'You are not a member of this board.');
            return;
        }

        Response::json(200, true, $data, 'Application queue retrieved.');
    }

    public function workspace(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);
        $ids = $this->ids($params, ['boardId', 'sessionId', 'applicationId']);

        if ($ids === null) {
            Response::json(422, false, null, 'Invalid board, session, or application ID.');
            return;
        }

        [$boardId, $sessionId, $applicationId] = $ids;
        $data = ApplicationVerification::workspace(
            $boardId,
            $sessionId,
            $applicationId,
            (int) $user['sub']
        );
        if ($data === null) {
            Response::json(404, false, null, 'Application is not assigned to this session.');
            return;
        }

        Response::json(200, true, $data, 'Application workspace retrieved.');
    }

    public function document(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);
        $ids = $this->ids($params, ['boardId', 'sessionId', 'applicationId', 'fieldId']);

        if ($ids === null) {
            Response::json(422, false, null, 'Invalid document address.');
            return;
        }

        [$boardId, $sessionId, $applicationId, $fieldId] = $ids;
        $document = ApplicationVerification::documentPath(
            $boardId,
            $sessionId,
            $applicationId,
            $fieldId,
            (int) $user['sub']
        );

        if ($document === null) {
            Response::json(404, false, null, 'Document not found.');
            return;
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($document['path']);
        if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            Response::json(415, false, null, 'Document type is not supported.');
            return;
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($document['path']));
        header('Content-Disposition: inline');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($document['path']);
        exit;
    }

    public function saveField(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);
        $ids = $this->ids($params, ['boardId', 'sessionId', 'applicationId']);
        $body = $this->body();
        $fieldId = $this->positiveId($body['field_id'] ?? null);

        if ($ids === null || $fieldId === null) {
            Response::json(422, false, null, 'Field verification data is invalid.');
            return;
        }
        [$boardId, $sessionId, $applicationId] = $ids;

        $hasManualValue = array_key_exists('entered_value', $body) && is_numeric($body['entered_value']);
        $hasMapPin = is_numeric($body['house_lat'] ?? null) && is_numeric($body['house_lng'] ?? null);

        if ($hasManualValue || $hasMapPin) {
            $distance = $hasManualValue ? (float) $body['entered_value'] : null;
            $lat = $hasMapPin ? (float) $body['house_lat'] : null;
            $lng = $hasMapPin ? (float) $body['house_lng'] : null;

            $saved = ApplicationVerification::saveDistance(
                $boardId, $sessionId, $applicationId, $fieldId, (int) $user['sub'], $distance, $lat, $lng
            );
            Response::json(
                $saved ? 200 : 403,
                $saved,
                null,
                $saved ? 'Displacement saved.' : 'Cannot save the displacement value.'
            );
            return;
        }

        $verification = (string) ($body['verification'] ?? '');
        $visibility = (string) ($body['note_visibility'] ?? 'private');
        $note = trim((string) ($body['note'] ?? ''));

        if (!in_array($verification, ['pending', 'verified', 'rejected', 'fraud'], true)
            || !in_array($visibility, ['private', 'board'], true)
            || (in_array($verification, ['rejected', 'fraud'], true) && $note === '')) {
            Response::json(422, false, null, 'Field verification data is invalid.');
            return;
        }

        $saved = ApplicationVerification::saveField(
            $boardId,
            $sessionId,
            $applicationId,
            $fieldId,
            (int) $user['sub'],
            $verification,
            $note !== '' ? $note : null,
            $visibility
        );

        Response::json(
            $saved ? 200 : 403,
            $saved,
            null,
            $saved
                ? 'Field verification saved.'
                : 'Cannot save “' . ApplicationVerification::fieldLabel($fieldId) . '”: you are not allowed to edit this field right now.'
        );
    }

    public function remarks(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);
        $ids = $this->ids($params, ['boardId', 'sessionId', 'applicationId']);

        if ($ids === null) {
            Response::json(422, false, null, 'Invalid ID.');
            return;
        }

        [$boardId, $sessionId, $applicationId] = $ids;
        Response::json(200, true, ApplicationVerification::remarks($boardId, $sessionId, $applicationId, (int) $user['sub']), 'Remarks retrieved.');
    }

    public function completeReview(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);
        $ids = $this->ids($params, ['boardId', 'sessionId', 'applicationId']);

        if ($ids === null) {
            Response::json(422, false, null, 'Invalid board, session, or application ID.');
            return;
        }

        [$boardId, $sessionId, $applicationId] = $ids;
        $completed = ApplicationVerification::completeReview(
            $boardId,
            $sessionId,
            $applicationId,
            (int) $user['sub']
        );

        Response::json(
            $completed ? 200 : 403,
            $completed,
            null,
            $completed ? 'Review marked complete.' : 'Review cannot be completed: enter the requested value for each field that asks for one, or flag that field, before completing.'
        );
    }

    public function createRemark(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);
        $ids = $this->ids($params, ['boardId', 'sessionId', 'applicationId']);
        $remark = $this->remarkBody();

        if ($ids === null || $remark === null) {
            Response::json(422, false, null, 'Invalid ID or remark.');
            return;
        }

        [$boardId, $sessionId, $applicationId] = $ids;
        [$text, $visibility] = $remark;
        $id = ApplicationVerification::createRemark(
            $boardId,
            $sessionId,
            $applicationId,
            (int) $user['sub'],
            $text,
            $visibility
        );
        Response::json($id ? 201 : 403, $id !== null, $id ? ['id' => $id] : null, $id ? 'Remark created.' : 'Remark cannot be created.');
    }

    public function updateRemark(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);
        $ids = $this->ids($params, ['remarkId', 'boardId', 'sessionId', 'applicationId']);
        $remark = $this->remarkBody();

        if ($ids === null || $remark === null) {
            Response::json(422, false, null, 'Invalid ID or remark.');
            return;
        }

        [$remarkId, $boardId, $sessionId, $applicationId] = $ids;
        [$text, $visibility] = $remark;
        $updated = ApplicationVerification::updateRemark(
            $remarkId,
            $boardId,
            $sessionId,
            $applicationId,
            (int) $user['sub'],
            $text,
            $visibility
        );
        Response::json($updated ? 200 : 404, $updated, null, $updated ? 'Remark updated.' : 'Remark not found.');
    }

    public function deleteRemark(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);
        $ids = $this->ids($params, ['remarkId', 'boardId', 'sessionId', 'applicationId']);
        $deleted = $ids !== null
            && ApplicationVerification::deleteRemark($ids[0], $ids[1], $ids[2], $ids[3], (int) $user['sub']);

        Response::json($deleted ? 200 : 404, (bool) $deleted, null, $deleted ? 'Remark deleted.' : 'Remark not found.');
    }

    private function body(): array
    {
        return json_decode(file_get_contents('php://input'), true) ?? [];
    }

    private function remarkBody(): ?array
    {
        $body = $this->body();
        $text = trim((string) ($body['comment'] ?? ''));
        $visibility = (string) ($body['visibility'] ?? 'private');
        return $text !== '' && mb_strlen($text) <= 5000 && in_array($visibility, ['private', 'board'], true)
            ? [$text, $visibility]
            : null;
    }
}
