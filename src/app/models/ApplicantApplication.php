<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Database.php';

/** Applicant-owned application reads. All database SQL stays in this model. */
final class ApplicantApplication
{
    public static function listForApplicant(int $applicantId): array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT a.application_id, a.created_at, a.submitted_at, a.updated_at,
                    a.enrolled_institution_id, c.first_name, c.last_name,
                    at.title AS round_name, ar.is_admission_round_complete,
                    EXISTS (SELECT 1 FROM enrollment e WHERE e.application_id = a.application_id) AS has_enrollment
             FROM application a
             INNER JOIN child c ON c.id = a.child_id
             INNER JOIN applicant_child ac ON ac.child_id = c.id
             INNER JOIN admission_round ar ON ar.admission_round_id = a.admission_round_id
             INNER JOIN application_template at ON at.id = ar.application_template_id
             WHERE ac.applicant_id = :applicant_id
               AND a.is_deleted = FALSE AND c.is_deleted = FALSE
               AND ar.is_deleted = FALSE AND at.is_deleted = FALSE
             ORDER BY a.created_at DESC, a.application_id DESC'
        );
        $stmt->execute(['applicant_id' => $applicantId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $applications = [];
        foreach ($rows as $row) {
            $applications[] = [
                'application_id' => (int) $row['application_id'],
                'child_name' => trim($row['first_name'] . ' ' . $row['last_name']),
                'round_name' => (string) $row['round_name'],
                'submitted_date' => $row['submitted_at'] ? date('d M Y', strtotime($row['submitted_at'])) : null,
                'last_updated' => ($row['updated_at'] ?: $row['created_at'])
                    ? date('d M Y, h:i A', strtotime($row['updated_at'] ?: $row['created_at'])) : null,
                'status' => self::status($row),
                'preferences' => [],
            ];
        }
        if (!$applications) return [];
        $ids = array_column($applications, 'application_id');
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $preferred = $pdo->prepare(
            "SELECT ip.application_id, i.name
             FROM institution_preference ip
             INNER JOIN institution i ON i.institution_id = ip.institution_id AND i.is_deleted = FALSE
             WHERE ip.application_id IN ($placeholders)
             ORDER BY ip.application_id, ip.preference_number"
        );
        $preferred->execute($ids);
        $namesById = [];
        foreach ($preferred->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $namesById[(int)$row['application_id']][] = (string)$row['name'];
        }
        foreach ($applications as &$application) {
            $application['preferences'] = $namesById[$application['application_id']] ?? [];
        }
        unset($application);
        return $applications;
    }

    private static function status(array $row): string
    {
        if (!$row['submitted_at']) return 'Draft';
        if ($row['enrolled_institution_id'] !== null || (int)($row['has_enrollment'] ?? 0) === 1) return 'Enrolled';
        if ((int)$row['is_admission_round_complete'] === 1) return 'Completed';
        return 'Under Review';
    }
}
