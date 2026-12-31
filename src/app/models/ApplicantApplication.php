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

    /** Read one application's summary, only if its child belongs to the logged-in applicant. */
    public static function detailsForApplicant(int $applicantId, int $applicationId): ?array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT a.application_id, a.created_at, a.submitted_at, a.updated_at,
                    a.enrolled_institution_id, ar.admission_round_id,
                    ar.applications_open_date, ar.applications_close_date,
                    ar.is_admission_round_complete, at.title AS round_name,
                    c.first_name, c.last_name, c.dob, c.gender, c.birth_certificate_no,
                    r.code AS religion_code, r.label AS religion_label,
                    EXISTS (SELECT 1 FROM enrollment e WHERE e.application_id = a.application_id) AS has_enrollment
             FROM application a
             INNER JOIN child c ON c.id = a.child_id AND c.is_deleted = FALSE
             INNER JOIN applicant_child ac ON ac.child_id = c.id AND ac.applicant_id = :applicant_id
             INNER JOIN admission_round ar ON ar.admission_round_id = a.admission_round_id AND ar.is_deleted = FALSE
             LEFT JOIN application_template at ON at.id = ar.application_template_id AND at.is_deleted = FALSE
             LEFT JOIN religion r ON r.code = c.religion
             WHERE a.application_id = :application_id AND a.is_deleted = FALSE
             LIMIT 1'
        );
        $stmt->execute(['applicant_id' => $applicantId, 'application_id' => $applicationId]);
        $info = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$info) return null;
        $gender = $info['gender'] === 'M' ? 'Male' : ($info['gender'] === 'F' ? 'Female' : $info['gender']);
        $result = [
            'summary' => [
                'application_id' => (int)$info['application_id'],
                'admission_round_id' => (int)$info['admission_round_id'],
                'round_name' => (string)($info['round_name'] ?? ''),
                'status' => self::status($info),
                'created_at' => $info['created_at'],
                'submitted_at' => $info['submitted_at'],
                'updated_at' => $info['updated_at'],
                'applications_open_date' => $info['applications_open_date'],
                'applications_close_date' => $info['applications_close_date'],
            ],
            'child' => [
                'first_name' => $info['first_name'],
                'last_name' => $info['last_name'],
                'full_name' => trim($info['first_name'] . ' ' . $info['last_name']),
                'dob' => $info['dob'], 'gender' => $gender,
                'religion_code' => $info['religion_code'],
                'religion' => $info['religion_label'],
                'birth_certificate_no' => $info['birth_certificate_no'],
            ],
            'preferences' => [], 'categories' => [],
            'responses' => ['data_fields' => [], 'document_fields' => []],
        ];
        $prefs = $pdo->prepare(
            'SELECT ip.institution_id, ip.preference_number, ip.status, i.name AS institution_name
             FROM institution_preference ip
             INNER JOIN institution i ON i.institution_id = ip.institution_id AND i.is_deleted = FALSE
             WHERE ip.application_id = :id ORDER BY ip.preference_number ASC'
        );
        $prefs->execute(['id' => $applicationId]);
        foreach ($prefs->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $result['preferences'][] = [
                'institution_id' => (int)$row['institution_id'],
                'preference_number' => (int)$row['preference_number'],
                'institution_name' => $row['institution_name'], 'status' => $row['status'],
            ];
        }
        $categories = $pdo->prepare(
            'SELECT c.id AS category_id, c.name, c.description, ac.score
             FROM application_category ac
             INNER JOIN category c ON c.id = ac.category_id AND c.is_deleted = FALSE
             WHERE ac.application_id = :id ORDER BY c.id ASC'
        );
        $categories->execute(['id' => $applicationId]);
        foreach ($categories->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $result['categories'][] = [
                'category_id' => (int)$row['category_id'], 'name' => $row['name'],
                'description' => $row['description'], 'score' => $row['score'],
            ];
        }
        $answers = $pdo->prepare(
            'SELECT f.field_id, f.field_type, f.label, f.description, f.field_order,
                    dr.value AS data_value, doc.file_path, doc.mime_type, doc.uploaded_at
             FROM response res
             INNER JOIN field f ON f.field_id = res.field_id AND f.is_deleted = FALSE
             LEFT JOIN data_response dr ON dr.application_id = res.application_id AND dr.field_id = res.field_id
             LEFT JOIN document_response doc ON doc.application_id = res.application_id AND doc.field_id = res.field_id
             WHERE res.application_id = :id ORDER BY f.field_order, f.field_id'
        );
        $answers->execute(['id' => $applicationId]);
        foreach ($answers->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if ($row['field_type'] === 'data') {
                $result['responses']['data_fields'][] = [
                    'field_id' => (int)$row['field_id'], 'label' => $row['label'],
                    'description' => $row['description'], 'value' => $row['data_value'],
                ];
            } elseif ($row['field_type'] === 'document') {
                $hasFile = !empty($row['file_path']);
                $result['responses']['document_fields'][] = [
                    'field_id' => (int)$row['field_id'], 'label' => $row['label'],
                    'description' => $row['description'], 'has_file' => $hasFile,
                    'mime_type' => $hasFile ? $row['mime_type'] : null,
                    'uploaded_at' => $hasFile ? $row['uploaded_at'] : null,
                ];
            }
        }
        return $result;
    }

    /** Return a private document path only for a file linked to this applicant's application. */
    public static function documentForApplicant(int $applicantId, int $applicationId, int $fieldId): ?array
    {
        $stmt = Database::connect()->prepare(
            'SELECT dr.file_path, dr.mime_type, f.label
             FROM document_response dr
             INNER JOIN field f ON f.field_id = dr.field_id AND f.field_type = \'document\' AND f.is_deleted = FALSE
             INNER JOIN application a ON a.application_id = dr.application_id AND a.is_deleted = FALSE
             INNER JOIN child c ON c.id = a.child_id AND c.is_deleted = FALSE
             INNER JOIN applicant_child ac ON ac.child_id = c.id AND ac.applicant_id = :applicant_id
             WHERE dr.application_id = :application_id AND dr.field_id = :field_id LIMIT 1'
        );
        $stmt->execute(['applicant_id' => $applicantId, 'application_id' => $applicationId, 'field_id' => $fieldId]);
        $file = $stmt->fetch(PDO::FETCH_ASSOC);
        return $file ?: null;
    }

    private static function status(array $row): string
    {
        if (!$row['submitted_at']) return 'Draft';
        if ($row['enrolled_institution_id'] !== null || (int)($row['has_enrollment'] ?? 0) === 1) return 'Enrolled';
        if ((int)$row['is_admission_round_complete'] === 1) return 'Completed';
        return 'Under Review';
    }
}
