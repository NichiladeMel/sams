<?php
declare(strict_types=1);

/** All Child CRUD SQL lives here; the authenticated applicant ID comes from JWT. */
final class ApplicantChild
{
    public static function listForApplicant(int $applicantId): array
    {
        $stmt = Database::connect()->prepare(
            'SELECT c.id, c.first_name, c.last_name,
                    CASE c.gender WHEN \'M\' THEN \'Male\' WHEN \'F\' THEN \'Female\' ELSE c.gender END AS gender,
                    c.religion, c.birth_certificate_no, c.dob,
                    CASE ac.relationship WHEN \'M\' THEN \'Mother\' WHEN \'F\' THEN \'Father\' WHEN \'G\' THEN \'Guardian\' ELSE ac.relationship END AS relationship,
                    ac.is_primary_guardian,
                    a.application_id, a.submitted_at, a.enrolled_institution_id,
                    EXISTS(SELECT 1 FROM enrollment en
                           WHERE en.application_id = a.application_id) AS has_enrollment,
                    EXISTS(SELECT 1 FROM admission_round ar
                           WHERE ar.admission_round_id = a.admission_round_id
                             AND ar.is_admission_round_complete = TRUE) AS round_complete
             FROM child c
             INNER JOIN applicant_child ac ON ac.child_id = c.id
             LEFT JOIN application a ON a.application_id = (
                 SELECT a2.application_id FROM application a2
                 WHERE a2.child_id = c.id AND a2.is_deleted = FALSE
                 ORDER BY a2.created_at DESC, a2.application_id DESC LIMIT 1
             )
             WHERE ac.applicant_id = :applicant_id AND c.is_deleted = FALSE
             ORDER BY c.created_at DESC, c.id DESC'
        );
        $stmt->execute(['applicant_id' => $applicantId]);
        $children = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $row['id'] = (int) $row['id'];
            $row['is_primary_guardian'] = (int) $row['is_primary_guardian'];
            $row['application_id'] = $row['application_id'] === null ? null : (int) $row['application_id'];
            $row['application_status'] = self::applicationStatusFromFacts($row);
            $children[] = $row;
        }
        return $children;
    }

    /** Keep Child card status aligned with ApplicantApplication::status(). */
    private static function applicationStatusFromFacts(array $row): string
    {
        if ($row['application_id'] === null) return 'No Application';
        if ($row['submitted_at'] === null) return 'Application Draft';
        if ($row['enrolled_institution_id'] !== null || (int)$row['has_enrollment'] === 1) return 'Enrolled';
        if ((int)$row['round_complete'] === 1) return 'Completed';
        return 'Under Review';
    }

    /** Register a child and guardian relation as one atomic operation. */
    public static function create(int $applicantId, array $fields): int
    {
        $pdo = Database::connect();
        $pdo->beginTransaction();
        try {
            $child = $pdo->prepare(
                'INSERT INTO child (first_name, last_name, gender, religion, birth_certificate_no, dob, is_deleted, created_at)
                 VALUES (:first_name, :last_name, :gender, :religion, :birth_certificate_no, :dob, FALSE, NOW())'
            );
            $child->execute([
                'first_name' => $fields['first_name'], 'last_name' => $fields['last_name'],
                'gender' => $fields['gender'], 'religion' => $fields['religion'],
                'birth_certificate_no' => $fields['birth_certificate_no'], 'dob' => $fields['dob'],
            ]);
            $id = (int) $pdo->lastInsertId();
            $relation = $pdo->prepare(
                'INSERT INTO applicant_child (child_id, applicant_id, relationship, is_primary_guardian)
                 VALUES (:child_id, :applicant_id, :relationship, :is_primary_guardian)'
            );
            $relation->execute([
                'child_id' => $id, 'applicant_id' => $applicantId,
                'relationship' => $fields['relationship'], 'is_primary_guardian' => $fields['is_primary_guardian'],
            ]);
            $pdo->commit();
            return $id;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    /** Returns false when the child is not linked to this applicant. */
    public static function update(int $applicantId, int $childId, array $fields): bool
    {
        $pdo = Database::connect();
        $pdo->beginTransaction();
        try {
            if (!self::lockOwnedChild($pdo, $applicantId, $childId)) {
                $pdo->rollBack();
                return false;
            }
            $child = $pdo->prepare(
                'UPDATE child SET first_name = :first_name, last_name = :last_name,
                    gender = :gender, religion = :religion, birth_certificate_no = :birth_certificate_no,
                    dob = :dob, updated_at = NOW() WHERE id = :child_id AND is_deleted = FALSE'
            );
            $child->execute([
                'first_name' => $fields['first_name'], 'last_name' => $fields['last_name'],
                'gender' => $fields['gender'], 'religion' => $fields['religion'],
                'birth_certificate_no' => $fields['birth_certificate_no'], 'dob' => $fields['dob'],
                'child_id' => $childId,
            ]);
            $relation = $pdo->prepare(
                'UPDATE applicant_child SET relationship = :relationship,
                    is_primary_guardian = :is_primary_guardian
                 WHERE child_id = :child_id AND applicant_id = :applicant_id'
            );
            $relation->execute([
                'relationship' => $fields['relationship'], 'is_primary_guardian' => $fields['is_primary_guardian'],
                'child_id' => $childId, 'applicant_id' => $applicantId,
            ]);
            $pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    /** Soft-delete only when no active application or other guardian depends on the child. */
    public static function remove(int $applicantId, int $childId): string
    {
        $pdo = Database::connect();
        $pdo->beginTransaction();
        try {
            if (!self::lockOwnedChild($pdo, $applicantId, $childId)) {
                $pdo->rollBack();
                return 'forbidden';
            }
            $application = $pdo->prepare(
                'SELECT 1 FROM application WHERE child_id = :child_id AND is_deleted = FALSE LIMIT 1'
            );
            $application->execute(['child_id' => $childId]);
            if ($application->fetchColumn()) {
                $pdo->rollBack();
                return 'has_application';
            }
            $linked = $pdo->prepare('SELECT COUNT(*) FROM applicant_child WHERE child_id = :child_id');
            $linked->execute(['child_id' => $childId]);
            if ((int) $linked->fetchColumn() > 1) {
                $pdo->rollBack();
                return 'shared_child';
            }
            $delete = $pdo->prepare(
                'UPDATE child SET is_deleted = TRUE, deleted_at = NOW(), updated_at = NOW()
                 WHERE id = :child_id AND is_deleted = FALSE'
            );
            $delete->execute(['child_id' => $childId]);
            $pdo->commit();
            return 'removed';
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    private static function lockOwnedChild(PDO $pdo, int $applicantId, int $childId): bool
    {
        $owner = $pdo->prepare(
            'SELECT c.id FROM child c
             INNER JOIN applicant_child ac ON ac.child_id = c.id
             WHERE c.id = :child_id AND ac.applicant_id = :applicant_id
               AND c.is_deleted = FALSE FOR UPDATE'
        );
        $owner->execute(['child_id' => $childId, 'applicant_id' => $applicantId]);
        return (bool) $owner->fetchColumn();
    }

}
