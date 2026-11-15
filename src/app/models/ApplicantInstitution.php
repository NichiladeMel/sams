<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Database.php';

/** Read-only school and admission-round data for the Applicant directory. */
final class ApplicantInstitution
{
    public static function all(): array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT
                i.institution_id,
                i.name,
                i.email,
                i.address,
                i.phone,
                i.applications_editable_period,
                i.total_seats,
                i.armed_forces_seats,
                iar.institution_admission_round_id,
                iar.status AS institution_round_status,
                ar.admission_round_id,
                ar.applications_open_date,
                ar.applications_close_date,
                ar.is_admission_round_complete,
                at.title AS round_name
             FROM institution i
             LEFT JOIN institution_admission_round iar
                ON i.institution_id = iar.institution_id
                AND iar.is_deleted = 0
             LEFT JOIN admission_round ar
                ON iar.admission_round_id = ar.admission_round_id
                AND ar.is_deleted = 0
             LEFT JOIN application_template at
                ON ar.application_template_id = at.id
                AND at.is_deleted = 0
             WHERE i.is_deleted = 0
             ORDER BY i.name ASC, ar.applications_open_date DESC,
                      ar.admission_round_id DESC'
        );
        $stmt->execute();

        $schools = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $id = (int) $row['institution_id'];
            if (!isset($schools[$id])) {
                $schools[$id] = [
                    'institution_id' => $id,
                    'name' => (string) $row['name'],
                    'email' => $row['email'],
                    'address' => $row['address'],
                    'phone' => $row['phone'],
                    'applications_editable_period' => $row['applications_editable_period'] !== null
                        ? (int) $row['applications_editable_period'] : null,
                    'total_seats' => $row['total_seats'] !== null
                        ? (int) $row['total_seats'] : null,
                    'armed_forces_seats' => $row['armed_forces_seats'] !== null
                        ? (int) $row['armed_forces_seats'] : null,
                    'admission_rounds' => [],
                ];
            }

            // No phantom round when the join has a deleted/missing admission round.
            if ($row['institution_admission_round_id'] !== null
                && $row['admission_round_id'] !== null) {
                $schools[$id]['admission_rounds'][] = [
                    'institution_admission_round_id' => (int) $row['institution_admission_round_id'],
                    'admission_round_id' => (int) $row['admission_round_id'],
                    'round_name' => $row['round_name'],
                    'status' => $row['institution_round_status'],
                    'applications_open_date' => $row['applications_open_date'],
                    'applications_close_date' => $row['applications_close_date'],
                    'is_complete' => (bool) $row['is_admission_round_complete'],
                ];
            }
        }

        return array_values($schools);
    }
}
