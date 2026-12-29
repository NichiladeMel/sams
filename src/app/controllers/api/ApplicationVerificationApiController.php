<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../models/ApplicationVerification.php';

class ApplicationVerificationApiController
{
    public function queue(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);
        $boardId = $this->id($params['boardId'] ?? null);
        $sessionId = $this->id($params['sessionId'] ?? null);

        if (!$boardId || !$sessionId) {
            Response::json(422, false, null, 'Invalid board or session ID.');
            return;
        }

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
        $ids = $this->ids($params);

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
        $boardId = $this->id($params['boardId'] ?? null);
        $sessionId = $this->id($params['sessionId'] ?? null);
        $applicationId = $this->id($params['applicationId'] ?? null);
        $fieldId = $this->id($params['fieldId'] ?? null);

        if ($boardId === null || $sessionId === null || $applicationId === null || $fieldId === null) {
            Response::json(422, false, null, 'Invalid document address.');
            return;
        }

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
        $ids = $this->ids($params);
        $body = $this->body();
        $fieldId = $this->id($body['field_id'] ?? null);

        if ($ids === null || $fieldId === null) {
            Response::json(422, false, null, 'Field verification data is invalid.');
            return;
        }
        [$boardId, $sessionId, $applicationId] = $ids;

        if (array_key_exists('entered_value', $body)) {
            $distance = is_numeric($body['entered_value']) ? (float) $body['entered_value'] : null;
            $saved = $distance !== null && $distance >= 0
                && ApplicationVerification::saveDistance($boardId, $sessionId, $applicationId, $fieldId, (int) $user['sub'], $distance);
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
        [$boardId, $sessionId, $applicationId] = $this->remarkIds($params);

        if (!$boardId || !$sessionId || !$applicationId) {
            Response::json(422, false, null, 'Invalid ID.');
            return;
        }

        Response::json(200, true, ApplicationVerification::remarks($boardId, $sessionId, $applicationId, (int) $user['sub']), 'Remarks retrieved.');
    }

    public function completeReview(array $params): void
    {
        $user = Auth::requireApiRole(['board_member']);
        $ids = $this->ids($params);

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
        [$boardId, $sessionId, $applicationId] = $this->remarkIds($params);
        $remark = $this->remarkBody();

        if (!$boardId || !$sessionId || !$applicationId || $remark === null) {
            Response::json(422, false, null, 'Invalid ID or remark.');
            return;
        }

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
        $remarkId = $this->id($params['remarkId'] ?? null);
        [$boardId, $sessionId, $applicationId] = $this->remarkIds($params);
        $remark = $this->remarkBody();

        if (!$remarkId || !$boardId || !$sessionId || !$applicationId || $remark === null) {
            Response::json(422, false, null, 'Invalid ID or remark.');
            return;
        }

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
        $remarkId = $this->id($params['remarkId'] ?? null);
        [$boardId, $sessionId, $applicationId] = $this->remarkIds($params);
        $deleted = $remarkId && $boardId && $sessionId && $applicationId
            && ApplicationVerification::deleteRemark($remarkId, $boardId, $sessionId, $applicationId, (int) $user['sub']);

        Response::json($deleted ? 200 : 404, (bool) $deleted, null, $deleted ? 'Remark deleted.' : 'Remark not found.');
    }

    private function body(): array
    {
        return json_decode(file_get_contents('php://input'), true) ?? [];
    }

    private function ids(array $params): ?array
    {
        $ids = [
            $this->id($params['boardId'] ?? null),
            $this->id($params['sessionId'] ?? null),
            $this->id($params['applicationId'] ?? null),
        ];
        return in_array(null, $ids, true) ? null : $ids;
    }

    private function remarkIds(array $params): array
    {
        return [
            $this->id($params['boardId'] ?? null),
            $this->id($params['sessionId'] ?? null),
            $this->id($params['applicationId'] ?? null),
        ];
    }

    private function id(mixed $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        return $id !== false && $id > 0 ? $id : null;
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
