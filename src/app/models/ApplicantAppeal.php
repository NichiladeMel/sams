<?php
declare(strict_types=1);
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/ApplicantAppealError.php';

/** Applicant-specific, legacy-schema-compatible appeals data access. */
final class ApplicantAppeal
{
    /** Retrieve existing appeal records for the signed-in applicant only. */
    public static function listForApplicant(int $applicantId): array
    {
        $pdo = Database::connect();
        $statement = $pdo->prepare(<<<'SQL'
SELECT a.appeal_id, a.list_id, a.type, a.status, a.body, l.list_name
FROM appeal a
JOIN list l ON l.list_id = a.list_id AND l.is_deleted = FALSE
WHERE a.applicant_id = :applicant_id
ORDER BY a.appeal_id DESC
SQL);
        $statement->execute(['applicant_id' => $applicantId]);
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['appeal_id'] = (int)$row['appeal_id'];
            $row['list_id'] = (int)$row['list_id'];
        }
        unset($row);
        return $rows;
    }

    /** Only admission lists containing an active application linked to this applicant. */
    public static function eligibleLists(int $applicantId): array
    {
        $statement = Database::connect()->prepare(<<<'SQL'
    SELECT DISTINCT l.list_id, l.list_name
    FROM list l
    JOIN enlisted_applications ea ON ea.list_id = l.list_id
    JOIN application app ON app.application_id = ea.application_id AND app.is_deleted = FALSE
    JOIN child c ON c.id = app.child_id AND c.is_deleted = FALSE
    JOIN applicant_child ac ON ac.child_id = c.id AND ac.applicant_id = :applicant_id
    WHERE l.is_deleted = FALSE
    ORDER BY l.list_id DESC
    SQL);
        $statement->execute(['applicant_id' => $applicantId]);
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) $row['list_id'] = (int)$row['list_id'];
        unset($row);
        return $rows;
    }


    /** Direct detail read prevents leaking another applicant's appeal. */
    public static function detailsForApplicant(int $applicantId, int $appealId): ?array
    {
        $statement = Database::connect()->prepare(<<<'SQL'
    SELECT a.appeal_id, a.list_id, a.type, a.status, a.body, l.list_name
    FROM appeal a
    JOIN list l ON l.list_id = a.list_id AND l.is_deleted = FALSE
    WHERE a.appeal_id = :appeal_id AND a.applicant_id = :applicant_id
    LIMIT 1
    SQL);
        $statement->execute(['appeal_id' => $appealId, 'applicant_id' => $applicantId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if ($row === false) return null;
        $row['appeal_id'] = (int)$row['appeal_id'];
        $row['list_id'] = (int)$row['list_id'];
        return $row;
    }


    /** Canonical request values exactly match the legacy API's three types. */
    public static function validateSubmission(mixed $listId, mixed $type, mixed $body): array
    {
        if (!is_string($listId) || !ctype_digit($listId)
            || (int)$listId < 1 || (int)$listId > 2147483647) {
            throw new ApplicantAppealError('Choose an eligible admission list.', 422);
        }
        $types = ['Ranking' => 'ranking', 'Information' => 'information', 'Other' => 'other'];
        if (!is_string($type) || !array_key_exists($type, $types)) {
            throw new ApplicantAppealError('Invalid appeal type.', 422);
        }
        if (!is_string($body)) {
            throw new ApplicantAppealError('Provide an appeal reason.', 422);
        }
        if (preg_match('//u', $body) !== 1) {
            throw new ApplicantAppealError('Appeal reason must use valid UTF-8 text.', 422);
        }
        $body = trim($body);
        // strlen checks UTF-8 bytes; the database TEXT and API currently cap at 5000 bytes.
        if ($body === '' || strlen($body) > 5000) {
            throw new ApplicantAppealError('Appeal reason is required and must be at most 5000 UTF-8 bytes.', 422);
        }
        return [(int)$listId, $types[$type], $body];
    }


    /** Recheck list membership inside a transaction before inserting any appeal. */
    public static function submit(int $applicantId, int $listId, string $type, string $body): int
    {
        $pdo = Database::connect();
        try {
            $pdo->beginTransaction();
            $check = $pdo->prepare(<<<'SQL'
    SELECT l.list_id
    FROM list l
    JOIN enlisted_applications ea ON ea.list_id = l.list_id
    JOIN application app ON app.application_id = ea.application_id AND app.is_deleted = FALSE
    JOIN child c ON c.id = app.child_id AND c.is_deleted = FALSE
    JOIN applicant_child ac ON ac.child_id = c.id AND ac.applicant_id = :applicant_id
    WHERE l.list_id = :list_id AND l.is_deleted = FALSE
    LIMIT 1 FOR UPDATE
    SQL);
            $check->execute(['applicant_id' => $applicantId, 'list_id' => $listId]);
            if ($check->fetchColumn() === false) {
                throw new ApplicantAppealError('You are not eligible to appeal this admission list.', 403);
            }
            $insert = $pdo->prepare('INSERT INTO appeal (applicant_id, list_id, type, status, body)
                VALUES (:applicant_id, :list_id, :type, :status, :body)');
            $insert->execute([
                'applicant_id' => $applicantId, 'list_id' => $listId,
                'type' => $type, 'status' => 'pending', 'body' => $body,
            ]);
            $appealId = (int)$pdo->lastInsertId();
            $pdo->commit();
            return $appealId;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

}
