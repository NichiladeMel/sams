<?php
declare(strict_types=1);

// Read-only from the MIS consumer's side: enrolment records are written by
// SAMS's own admission logic (list generation / enrollment flow), never by
// an external consumer, so this model exposes no create/update/delete.
class Enrollment
{
    private const SELECT_FIELDS = '
        e.id,
        e.application_id,
        c.first_name AS child_first_name,
        c.last_name AS child_last_name,
        c.birth_certificate_no,
        iar.institution_admission_round_id,
        iar.admission_round_id,
        e.enrollment_timestamp
    ';

    private const JOINS = '
        FROM enrollment e
        INNER JOIN application a ON a.application_id = e.application_id
        INNER JOIN child c ON c.id = a.child_id
        INNER JOIN institution_admission_round iar ON iar.institution_admission_round_id = e.institution_admission_round_id
    ';

    // Incremental sync: enrolment rows are never updated after creation (no
    // Update is exposed anywhere), so enrollment_timestamp alone is a safe
    // cursor — a client can pass back the last timestamp it saw and get only
    // what's new. Capped at 500 rows per call rather than unbounded.
    public static function listForInstitution(int $institutionId, ?string $since): array
    {
        $pdo = Database::connect();
        $sql = 'SELECT ' . self::SELECT_FIELDS . self::JOINS . '
                WHERE iar.institution_id = :institution_id';
        $params = ['institution_id' => $institutionId];

        if ($since !== null) {
            $sql .= ' AND e.enrollment_timestamp > :since';
            $params['since'] = $since;
        }

        $sql .= ' ORDER BY e.enrollment_timestamp ASC, e.id ASC LIMIT 500';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Scoped to the calling consumer's own institution — an MIS system can't
    // read another institution's enrolment by guessing an id.
    public static function findByIdForInstitution(int $id, int $institutionId): ?array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT ' . self::SELECT_FIELDS . self::JOINS . '
             WHERE e.id = :id AND iar.institution_id = :institution_id'
        );
        $stmt->execute(['id' => $id, 'institution_id' => $institutionId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
?>
