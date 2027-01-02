<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/Session.php';

/** Database CRUD for the board application-verification workspace. */
class ApplicationVerification
{
    public static function queue(int $boardId, int $sessionId, int $memberId): ?array
    {
        $pdo = Database::connect();
        if (!self::sessionAccess($pdo, $boardId, $sessionId, $memberId)) return null;
        $stmt = $pdo->prepare(
            'SELECT DISTINCT a.application_id, ac.applicant_id,
                    COALESCE(ap.full_name, CONCAT("Applicant #", ac.applicant_id))
                        AS applicant_name,
                    COUNT(DISTINCT r.field_id) AS response_count,
                    COUNT(DISTINCT r.field_id) AS verified_field_count
             FROM session s
             JOIN application_board_allocation aba
               ON aba.board_id = s.board_id AND aba.evaluation_level_id = s.evaluation_level_id
             JOIN application a
               ON a.application_id = aba.application_id
             LEFT JOIN applicant_child ac
               ON ac.child_id = a.child_id AND ac.is_primary_guardian = TRUE
             LEFT JOIN applicant ap
               ON ap.id = ac.applicant_id
             LEFT JOIN response r
               ON r.application_id = a.application_id
             LEFT JOIN review_history rh
               ON rh.session_id = s.session_id
              AND rh.application_id = a.application_id
              AND rh.field_id = r.field_id
             WHERE s.session_id = ? AND s.board_id = ? AND s.is_deleted = FALSE AND a.is_deleted = FALSE
             GROUP BY a.application_id, ac.applicant_id, ap.full_name
             ORDER BY applicant_name, a.application_id'
        );
        $stmt->execute([$sessionId, $boardId]);
        $applications = $stmt->fetchAll();

        $level = Session::find($sessionId, $boardId)['evaluation_level_id'] ?? null;
        foreach ($applications as &$application) {
            $lane = $level === null
                ? ['lane' => 'not_reviewed', 'flag_count' => 0]
                : Session::applicationLane($boardId, (int) $level, (int) $application['application_id']);
            $application['lane'] = $lane['lane'];
            $application['flag_count'] = $lane['flag_count'];
            $application['signed_off'] = in_array($lane['lane'], ['verified', 'rejected'], true);
        }
        unset($application);

        return $applications;
    }
    public static function workspace(int $boardId, int $sessionId, int $applicationId, int $memberId): ?array
    {
        $pdo = Database::connect();
        if (!self::canRead($pdo, $boardId, $sessionId, $applicationId, $memberId)) return null;

        $app = $pdo->prepare(
            'SELECT a.application_id,
                    ac.applicant_id,
                    COALESCE(ap.full_name, CONCAT("Applicant #", ac.applicant_id)) AS applicant_name,
                    ac.house_lat, ac.house_lng,
                    inst.lat AS institution_lat, inst.lng AS institution_lng,
                    (SELECT MAX(h.history_id)
                     FROM review_history h
                     JOIN session hs ON hs.session_id = h.session_id
                     WHERE h.application_id = a.application_id
                       AND hs.board_id = s.board_id
                       AND hs.evaluation_level_id = s.evaluation_level_id) AS last_history_id,
                    EXISTS (
                        SELECT 1 FROM review_history rh
                        JOIN session rs ON rs.session_id = rh.session_id
                        WHERE rh.application_id = a.application_id
                          AND rh.action = "review_completed"
                          AND rs.board_id = s.board_id
                          AND rs.evaluation_level_id = s.evaluation_level_id
                    ) AS review_completed,
                    EXISTS (
                        SELECT 1 FROM review_board_assignment rba
                        WHERE rba.board_id = s.board_id
                          AND rba.evaluation_level_id = s.evaluation_level_id
                          AND rba.completed_at IS NOT NULL
                    ) AS round_completed
             FROM application a
             LEFT JOIN applicant_child ac
               ON ac.child_id = a.child_id AND ac.is_primary_guardian = TRUE
             LEFT JOIN applicant ap
               ON ap.id = ac.applicant_id
             JOIN application_board_allocation aba
               ON aba.application_id = a.application_id
             JOIN session s
               ON s.board_id = aba.board_id AND s.evaluation_level_id = aba.evaluation_level_id
             LEFT JOIN review_board rb
               ON rb.board_id = s.board_id
             LEFT JOIN institution_admission_round iar
               ON iar.institution_admission_round_id = rb.institution_admission_round_id
             LEFT JOIN institution inst
               ON inst.institution_id = iar.institution_id
             WHERE a.application_id = :application_id
               AND s.session_id = :session_id
               AND aba.board_id = :board_id
               AND s.is_deleted = FALSE
             LIMIT 1'
        );
        $app->execute(['application_id' => $applicationId, 'session_id' => $sessionId, 'board_id' => $boardId]);
        $application = $app->fetch();
        if (!$application) return null;

        $fields = $pdo->prepare(
            'SELECT r.field_id, f.label, f.field_type, f.value_prompt, dr.value, doc.file_path, doc.mime_type,
                    latest.action AS verification, latest.reason AS note,
                    latest.entered_value AS entered_value,
                    COALESCE(rfs.distance_mode, "assist") AS distance_mode,
                    NULL AS note_visibility
             FROM response r
             JOIN field f
               ON f.field_id = r.field_id
             LEFT JOIN data_response dr
               ON dr.application_id = r.application_id AND dr.field_id = r.field_id
             LEFT JOIN document_response doc
               ON doc.application_id = r.application_id AND doc.field_id = r.field_id
             LEFT JOIN review_history latest
               ON latest.history_id = (
                   SELECT h.history_id
                   FROM review_history h
                   JOIN session hs ON hs.session_id = h.session_id
                   WHERE h.application_id = r.application_id
                     AND h.field_id = r.field_id
                     AND hs.board_id = :board_id
                     AND hs.evaluation_level_id = (
                         SELECT evaluation_level_id FROM session WHERE session_id = :session_id
                     )
                   ORDER BY h.history_id DESC
                   LIMIT 1
               )
             LEFT JOIN review_board rb2
               ON rb2.board_id = :board_id_rfs
             LEFT JOIN round_field_settings rfs
               ON rfs.field_id = f.field_id
              AND rfs.institution_admission_round_id = rb2.institution_admission_round_id
             WHERE r.application_id = :application_id
             ORDER BY f.field_order, r.field_id'
        );
        $fields->execute([
            'board_id' => $boardId,
            'board_id_rfs' => $boardId,
            'session_id' => $sessionId,
            'application_id' => $applicationId,
        ]);
        $fieldRows = $fields->fetchAll();

        $history = $pdo->prepare(
            'SELECT h.field_id, h.action, h.reason, h.actor_id, ou.name AS actor_name, h.created_at
             FROM review_history h
             JOIN session hs ON hs.session_id = h.session_id
             LEFT JOIN official_user ou ON ou.id = h.actor_id
             WHERE hs.board_id = :board_id
               AND hs.evaluation_level_id = (
                   SELECT evaluation_level_id FROM session WHERE session_id = :session_id
               )
               AND h.application_id = :application_id
               AND h.field_id IS NOT NULL
             ORDER BY h.created_at ASC, h.history_id ASC'
        );
        $history->execute([
            'board_id' => $boardId,
            'session_id' => $sessionId,
            'application_id' => $applicationId,
        ]);
        $historyByField = [];
        foreach ($history->fetchAll() as $entry) {
            $historyByField[(int) $entry['field_id']][] = $entry;
        }

        foreach ($fieldRows as &$fieldRow) {
            $fieldRow['history'] = $historyByField[(int) $fieldRow['field_id']] ?? [];
            if (
                $fieldRow['field_type'] === 'document'
                && self::documentPath($boardId, $sessionId, $applicationId, (int) $fieldRow['field_id'], $memberId) === null
            ) {
                $fieldRow['file_path'] = null;
            }
        }
        unset($fieldRow);

        return [
            'application' => $application,
            'fields' => $fieldRows,
            'remarks' => self::remarksFor($pdo, $boardId, $applicationId, $memberId),
            'earlier_levels' => self::earlierLevelRead($pdo, $boardId, $sessionId, $applicationId, $memberId),
        ];
    }

    public static function documentPath(
        int $boardId,
        int $sessionId,
        int $applicationId,
        int $fieldId,
        int $memberId
    ): ?array {
        $pdo = Database::connect();

        $stmt = $pdo->prepare(
            'SELECT dr.file_path, dr.mime_type
             FROM document_response dr
             JOIN field f ON f.field_id = dr.field_id AND f.field_type = "document"
             JOIN session s ON s.session_id = :session_id
             JOIN review_board_members rbm
               ON rbm.board_id = s.board_id
              AND rbm.board_member_id = :member_id
              AND rbm.removed_at IS NULL
             JOIN application_board_allocation aba
               ON aba.board_id = s.board_id
              AND aba.evaluation_level_id = s.evaluation_level_id
              AND aba.application_id = dr.application_id
             WHERE s.session_id = :session_id_2
               AND s.board_id = :board_id
               AND dr.application_id = :application_id
               AND dr.field_id = :field_id
             LIMIT 1'
        );
        $stmt->execute([
            'session_id' => $sessionId,
            'member_id' => $memberId,
            'session_id_2' => $sessionId,
            'board_id' => $boardId,
            'application_id' => $applicationId,
            'field_id' => $fieldId,
        ]);
        $document = $stmt->fetch();

        if (!$document || empty($document['file_path'])) {
            return null;
        }

        $root = dirname(__DIR__, 2);
        $relative = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $document['file_path']), DIRECTORY_SEPARATOR);
        $uploadsRoot = realpath($root . DIRECTORY_SEPARATOR . 'uploads');
        $absolute = realpath($root . DIRECTORY_SEPARATOR . $relative);
        $prefix = $uploadsRoot ? rtrim($uploadsRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR : '';

        if (!$absolute || !$uploadsRoot || !is_file($absolute) || !str_starts_with($absolute, $prefix)) {
            return null;
        }

        return ['path' => $absolute, 'mime_type' => $document['mime_type']];
    }

    private static function earlierLevelRead(
        PDO $pdo,
        int $boardId,
        int $sessionId,
        int $applicationId,
        int $memberId
    ): array {
        $context = $pdo->prepare(
            'SELECT s.evaluation_level_id, iar.institution_id
             FROM session s
             JOIN review_board rb
               ON rb.board_id = s.board_id
             JOIN institution_admission_round iar
               ON iar.institution_admission_round_id = rb.institution_admission_round_id
             WHERE s.session_id = :session_id
               AND s.board_id = :board_id
             LIMIT 1'
        );
        $context->execute([
            'session_id' => $sessionId,
            'board_id' => $boardId,
        ]);
        $current = $context->fetch();

        if (!$current) {
            return ['entries' => [], 'comments' => []];
        }

        $entries = $pdo->prepare(
            'SELECT h.history_id, h.session_id, h.application_id, h.field_id,
                    h.action, h.reason, h.entered_value, h.actor_id, h.created_at,
                    s.evaluation_level_id, el.name AS evaluation_level_name,
                    s.board_id, rb.name AS board_name
             FROM review_history h
             JOIN session s
               ON s.session_id = h.session_id
             JOIN review_board rb
               ON rb.board_id = s.board_id
             JOIN institution_admission_round iar
               ON iar.institution_admission_round_id = rb.institution_admission_round_id
             JOIN evaluation_level el
               ON el.evaluation_level_id = s.evaluation_level_id
             WHERE h.application_id = :application_id
               AND iar.institution_id = :institution_id
               AND el.admission_round_id = (
                   SELECT admission_round_id
                   FROM evaluation_level
                   WHERE evaluation_level_id = :current_level_id
               )
               AND s.evaluation_level_id < :current_level_id_2
               AND s.is_deleted = FALSE
             ORDER BY h.created_at ASC, h.history_id ASC'
        );
        $entries->execute([
            'application_id' => $applicationId,
            'institution_id' => $current['institution_id'],
            'current_level_id' => $current['evaluation_level_id'],
            'current_level_id_2' => $current['evaluation_level_id'],
        ]);

        $comments = $pdo->prepare(
            'SELECT DISTINCT c.id, c.application_id, c.created_by, c.comment,
                    c.visibility, c.created_at, c.updated_at,
                    c.board_id, rb.name AS board_name,
                    s.evaluation_level_id, el.name AS evaluation_level_name
             FROM comments c
             JOIN review_board rb
               ON rb.board_id = c.board_id
             JOIN institution_admission_round iar
               ON iar.institution_admission_round_id = rb.institution_admission_round_id
             JOIN session s
               ON s.board_id = c.board_id
             JOIN evaluation_level el
               ON el.evaluation_level_id = s.evaluation_level_id
             WHERE c.application_id = :application_id
               AND c.is_deleted = FALSE
               AND iar.institution_id = :institution_id
               AND el.admission_round_id = (
                   SELECT admission_round_id
                   FROM evaluation_level
                   WHERE evaluation_level_id = :current_level_id
               )
               AND s.evaluation_level_id < :current_level_id_2
               AND (c.visibility <> "hidden" OR c.created_by = :member_id)
             ORDER BY c.created_at ASC, c.id ASC'
        );
        $comments->execute([
            'application_id' => $applicationId,
            'institution_id' => $current['institution_id'],
            'current_level_id' => $current['evaluation_level_id'],
            'current_level_id_2' => $current['evaluation_level_id'],
            'member_id' => $memberId,
        ]);

        return [
            'entries' => $entries->fetchAll(),
            'comments' => $comments->fetchAll(),
        ];
    }

    public static function saveField(int $boardId, int $sessionId, int $applicationId, int $fieldId, int $memberId, string $verification, ?string $note, string $visibility): bool
    {
        $pdo = Database::connect();
        $note = $note !== null ? trim($note) : null;
        if (!in_array($verification, ['pending', 'verified', 'rejected', 'fraud'], true)
            || !in_array($visibility, ['private', 'board'], true)
            || (in_array($verification, ['rejected', 'fraud'], true) && $note === '')) {
            return false;
        }
        if (!self::canWrite($pdo, $boardId, $sessionId, $applicationId, $memberId)) return false;

        $isPresident = Session::isPresident($pdo, $boardId, $memberId);
        $isFlagged = self::isFieldFlagged($pdo, $boardId, $sessionId, $applicationId, $fieldId);
        $action = $verification === 'verified'
            ? ($isPresident && $isFlagged ? 'dismissed' : 'flag_removed')
            : 'flagged';

        if ($action === 'dismissed' && $note === null) return false;
        $stmt = $pdo->prepare(
            'INSERT INTO review_history
                (session_id, application_id, field_id, action, reason, actor_id)
             VALUES
                (:session_id, :application_id, :field_id, :action, :reason, :actor_id)'
        );
        $saved = $stmt->execute([
            'session_id' => $sessionId,
            'application_id' => $applicationId,
            'field_id' => $fieldId,
            'action' => $action,
            'reason' => $note,
            'actor_id' => $memberId,
        ]);
        return $saved;
    }

    public static function saveDistance(
        int $boardId,
        int $sessionId,
        int $applicationId,
        int $fieldId,
        int $memberId,
        ?float $distance,
        ?float $lat,
        ?float $lng
    ): bool {
        $pdo = Database::connect();
        if (!self::canWrite($pdo, $boardId, $sessionId, $applicationId, $memberId)) return false;

        $hasPin = $lat !== null && $lng !== null;
        $mode = self::distanceModeFor($pdo, $boardId, $fieldId);

        if ($mode === 'authoritative') {
            // The map is the only source of truth: a bare typed number is never accepted.
            if (!$hasPin) return false;
            $institution = self::institutionLocation($pdo, $boardId);
            if ($institution === null) return false;
            $distance = self::haversineKm($institution['lat'], $institution['lng'], $lat, $lng);
            $source = 'map';
        } elseif ($hasPin) {
            $institution = self::institutionLocation($pdo, $boardId);
            $distance = $institution !== null
                ? self::haversineKm($institution['lat'], $institution['lng'], $lat, $lng)
                : $distance;
            $source = 'map';
        } else {
            $source = 'manual';
        }

        if ($distance === null || $distance < 0) return false;

        if ($hasPin) {
            self::saveHousePin($pdo, $applicationId, $lat, $lng);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO review_history
                (session_id, application_id, field_id, action, entered_value, source, actor_id)
             VALUES
                (:session_id, :application_id, :field_id, "value_entered", :entered_value, :source, :actor_id)'
        );
        return $stmt->execute([
            'session_id' => $sessionId,
            'application_id' => $applicationId,
            'field_id' => $fieldId,
            'entered_value' => $distance,
            'source' => $source,
            'actor_id' => $memberId,
        ]);
    }

    private static function distanceModeFor(PDO $pdo, int $boardId, int $fieldId): string
    {
        $stmt = $pdo->prepare(
            'SELECT rfs.distance_mode
             FROM review_board rb
             LEFT JOIN round_field_settings rfs
               ON rfs.institution_admission_round_id = rb.institution_admission_round_id
              AND rfs.field_id = :field_id
             WHERE rb.board_id = :board_id
             LIMIT 1'
        );
        $stmt->execute(['board_id' => $boardId, 'field_id' => $fieldId]);
        return (string) ($stmt->fetchColumn() ?: 'assist');
    }

    private static function institutionLocation(PDO $pdo, int $boardId): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT inst.lat, inst.lng
             FROM review_board rb
             JOIN institution_admission_round iar
               ON iar.institution_admission_round_id = rb.institution_admission_round_id
             JOIN institution inst
               ON inst.institution_id = iar.institution_id
             WHERE rb.board_id = :board_id
             LIMIT 1'
        );
        $stmt->execute(['board_id' => $boardId]);
        $row = $stmt->fetch();
        if (!$row || $row['lat'] === null || $row['lng'] === null) return null;
        return ['lat' => (float) $row['lat'], 'lng' => (float) $row['lng']];
    }

    private static function saveHousePin(PDO $pdo, int $applicationId, float $lat, float $lng): void
    {
        $stmt = $pdo->prepare(
            'UPDATE applicant_child ac
             JOIN application a ON a.child_id = ac.child_id
             SET ac.house_lat = :lat, ac.house_lng = :lng
             WHERE a.application_id = :application_id'
        );
        $stmt->execute(['lat' => $lat, 'lng' => $lng, 'application_id' => $applicationId]);
    }

    private static function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return $earthRadiusKm * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public static function remarks(int $boardId, int $sessionId, int $applicationId, int $memberId): array
    {
        $pdo = Database::connect();
        if (!self::sessionAccess($pdo, $boardId, $sessionId, $memberId)
            || !self::sessionApplication($pdo, $boardId, $sessionId, $applicationId)) return [];
        return self::remarksFor($pdo, $boardId, $applicationId, $memberId);
    }

    public static function completeReview(
        int $boardId,
        int $sessionId,
        int $applicationId,
        int $memberId
    ): bool {
        $pdo = Database::connect();

        if (!self::canWrite($pdo, $boardId, $sessionId, $applicationId, $memberId)) {
            return false;
        }

        if (self::valuePromptFieldsMissingValue($pdo, $boardId, $sessionId, $applicationId)) {
            return false;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO review_history
                (session_id, application_id, field_id, action, actor_id)
             VALUES
                (?, ?, NULL, "review_completed", ?)'
        );

        return $stmt->execute([$sessionId, $applicationId, $memberId]);
    }

    private static function valuePromptFieldsMissingValue(PDO $pdo, int $boardId, int $sessionId, int $applicationId): bool
    {
        $level = Session::find($sessionId, $boardId)['evaluation_level_id'] ?? null;
        if ($level === null) return false;
        $level = (int) $level;

        $stmt = $pdo->prepare(
            'SELECT r.field_id
             FROM response r
             JOIN field f ON f.field_id = r.field_id
             WHERE r.application_id = ? AND f.value_prompt IS NOT NULL AND f.value_prompt <> ""'
        );
        $stmt->execute([$applicationId]);
        $fieldIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($fieldIds as $fieldId) {
            $fieldId = (int) $fieldId;
            $latest = Session::latestFieldHistory($pdo, $boardId, $level, $applicationId, $fieldId);
            if (($latest['action'] ?? null) === 'flagged') {
                continue;
            }
            $check = $pdo->prepare(
                'SELECT 1 FROM review_history h
                 JOIN session hs ON hs.session_id = h.session_id
                 WHERE h.application_id = ? AND h.field_id = ? AND h.action = "value_entered"
                   AND hs.board_id = ?
                   AND hs.evaluation_level_id = ?
                 LIMIT 1'
            );
            $check->execute([$applicationId, $fieldId, $boardId, $level]);
            if (!$check->fetchColumn()) {
                return true;
            }
        }
        return false;
    }

    public static function createRemark(int $boardId, int $sessionId, int $applicationId, int $memberId, string $text, string $visibility): ?int
    {
        $pdo = Database::connect();
        if (!self::sessionAccess($pdo, $boardId, $sessionId, $memberId, true)
            || !self::sessionApplication($pdo, $boardId, $sessionId, $applicationId)) return null;
        $visibility = 'board';
        $stmt = $pdo->prepare(
            'INSERT INTO comments
                (board_id, application_id, created_by, comment, visibility, created_at, updated_at)
             VALUES
                (?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->execute([$boardId, $applicationId, $memberId, $text, $visibility]);
        $id = (int) $pdo->lastInsertId();
        self::recordCommentChange($pdo, $sessionId, $applicationId, $memberId);
        return $id;
    }

    public static function updateRemark(int $id, int $boardId, int $sessionId, int $applicationId, int $memberId, string $text, string $visibility): bool
    {
        $pdo = Database::connect();
        if (!self::sessionAccess($pdo, $boardId, $sessionId, $memberId, true)
            || !self::sessionApplication($pdo, $boardId, $sessionId, $applicationId)) return false;
        $stmt = $pdo->prepare(
            'UPDATE comments
             SET comment = ?,
                 visibility = ?,
                 updated_at = NOW()
             WHERE id = ?
               AND board_id = ?
               AND application_id = ?
               AND created_by = ?
               AND is_deleted = FALSE'
        );
        $stmt->execute([$text, 'board', $id, $boardId, $applicationId, $memberId]);
        $changed = $stmt->rowCount() > 0;
        if ($changed) self::recordCommentChange($pdo, $sessionId, $applicationId, $memberId);
        return $changed;
    }

    public static function deleteRemark(int $id, int $boardId, int $sessionId, int $applicationId, int $memberId): bool
    {
        $pdo = Database::connect();
        if (!self::sessionAccess($pdo, $boardId, $sessionId, $memberId, true)
            || !self::sessionApplication($pdo, $boardId, $sessionId, $applicationId)) return false;
        $stmt = $pdo->prepare(
            'UPDATE comments
             SET is_deleted = TRUE,
                 deleted_at = NOW()
             WHERE id = ?
               AND board_id = ?
               AND application_id = ?
               AND created_by = ?
               AND is_deleted = FALSE'
        );
        $stmt->execute([$id, $boardId, $applicationId, $memberId]);
        $changed = $stmt->rowCount() > 0;
        if ($changed) self::recordCommentChange($pdo, $sessionId, $applicationId, $memberId);
        return $changed;
    }

    private static function recordCommentChange(PDO $pdo, int $sessionId, int $applicationId, int $memberId): void
    {
        $stmt = $pdo->prepare(
            'INSERT INTO review_history (session_id, application_id, field_id, action, actor_id)
             VALUES (?, ?, NULL, "comment_changed", ?)'
        );
        $stmt->execute([$sessionId, $applicationId, $memberId]);
    }

    private static function isFieldFlagged(PDO $pdo, int $boardId, int $sessionId, int $applicationId, int $fieldId): bool
    {
        $level = Session::find($sessionId, $boardId)['evaluation_level_id'] ?? null;
        if ($level === null) return false;
        $latest = Session::latestFieldHistory($pdo, $boardId, (int) $level, $applicationId, $fieldId);
        return ($latest['action'] ?? null) === 'flagged';
    }

    public static function fieldLabel(int $fieldId): string
    {
        $stmt = Database::connect()->prepare('SELECT label FROM field WHERE field_id = ? LIMIT 1');
        $stmt->execute([$fieldId]);
        return (string) ($stmt->fetchColumn() ?: "Field {$fieldId}");
    }

    private static function remarksFor(PDO $pdo, int $boardId, int $applicationId, int $memberId): array
    {
        $stmt = $pdo->prepare(
            'SELECT c.id, c.application_id, c.created_by, ou.name AS author_name,
                    c.comment, c.visibility, c.created_at, c.updated_at
             FROM comments c
             LEFT JOIN official_user ou ON ou.id = c.created_by
             WHERE c.board_id = ?
               AND c.application_id = ?
               AND c.is_deleted = FALSE
               AND (c.visibility = "board" OR c.created_by = ?)
             ORDER BY c.created_at ASC, c.id ASC'
        );
        $stmt->execute([$boardId, $applicationId, $memberId]);
        return $stmt->fetchAll();
    }
    private static function canRead(PDO $pdo, int $boardId, int $sessionId, int $applicationId, int $memberId): bool
    {
        return self::sessionAccess($pdo, $boardId, $sessionId, $memberId)
            && self::sessionApplication($pdo, $boardId, $sessionId, $applicationId);
    }
    private static function canWrite(PDO $pdo, int $boardId, int $sessionId, int $applicationId, int $memberId): bool
    {
        return self::canRead($pdo, $boardId, $sessionId, $applicationId, $memberId)
            && self::sessionAccess($pdo, $boardId, $sessionId, $memberId, true);
    }
    private static function sessionAccess(PDO $pdo, int $boardId, int $sessionId, int $memberId, bool $writerOnly = false): bool
    {
        $sql = 'SELECT 1 FROM session s JOIN review_board_members rbm
                    ON rbm.board_id = s.board_id AND rbm.board_member_id = :member_id
                    AND rbm.removed_at IS NULL
                WHERE s.session_id = :session_id AND s.board_id = :board_id
                  AND s.opened_at IS NOT NULL AND s.ended_at IS NULL
                  AND s.signed_off_at IS NULL AND s.is_deleted = FALSE';
        if ($writerOnly) {
            $sql .= ' AND (EXISTS (SELECT 1 FROM session_writers sw
                                  WHERE sw.session_id = s.session_id
                                    AND sw.board_member_id = :session_writer_id)
                       OR EXISTS (SELECT 1 FROM review_board rb
                                  WHERE rb.board_id = s.board_id
                                    AND rb.president_id = :board_president_id))
                       AND NOT EXISTS (SELECT 1 FROM review_board_assignment rba
                                        WHERE rba.board_id = s.board_id
                                          AND rba.evaluation_level_id = s.evaluation_level_id
                                          AND rba.completed_at IS NOT NULL)';
        }
        $statement = $pdo->prepare($sql);
        $params = ['member_id' => $memberId, 'session_id' => $sessionId, 'board_id' => $boardId];
        if ($writerOnly) {
            $params['session_writer_id'] = $memberId;
            $params['board_president_id'] = $memberId;
        }
        $statement->execute($params);
        return (bool) $statement->fetchColumn();
    }
    private static function sessionApplication(PDO $pdo, int $boardId, int $sessionId, int $applicationId): bool
    {
        $statement = $pdo->prepare(
            'SELECT 1 FROM session s
             JOIN application_board_allocation a
               ON a.board_id = s.board_id
              AND a.evaluation_level_id = s.evaluation_level_id
             WHERE s.session_id = ? AND s.board_id = ?
               AND a.application_id = ? AND s.is_deleted = FALSE'
        );
        $statement->execute([$sessionId, $boardId, $applicationId]);
        return (bool) $statement->fetchColumn();
    }
}
