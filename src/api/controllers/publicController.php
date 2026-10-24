<?php
declare(strict_types=1);

/**
 * PublicController
 *
 * Public read-only endpoints used by pages that are intentionally
 * accessible before login, such as the public school directory.
 *
 * IMPORTANT:
 * - No Applicant authentication is required for this endpoint.
 * - Only non-deleted institution/admission-round information is exposed.
 * - PDO + Database::connect() are used as required by the SAMS architecture.
 */
class PublicController
{
    /**
     * Return the public institution directory.
     */
    public function getInstitutions(): void
    {
        try {
            $pdo = Database::connect();

            // ========================================================
            // 1. PUBLIC INSTITUTION INFORMATION
            // ========================================================
            $institutionStmt = $pdo->prepare(
                'SELECT
                    institution_id,
                    name,
                    email,
                    address,
                    phone,
                    applications_editable_period,
                    total_seats,
                    armed_forces_seats
                 FROM institution
                 WHERE is_deleted = 0
                 ORDER BY name ASC'
            );

            $institutionStmt->execute();

            $institutions =
                $institutionStmt->fetchAll(PDO::FETCH_ASSOC);

            // ========================================================
            // 2. ADMISSION ROUND INFORMATION FOR EACH INSTITUTION
            // ========================================================
            $roundStmt = $pdo->prepare(
                'SELECT
                    iar.institution_id,
                    iar.institution_admission_round_id,
                    iar.status AS institution_round_status,
                    ar.admission_round_id,
                    ar.max_school_preferences,
                    ar.applications_open_date,
                    ar.applications_close_date,
                    ar.is_admission_round_complete
                 FROM institution_admission_round iar
                 INNER JOIN admission_round ar
                    ON iar.admission_round_id = ar.admission_round_id
                 WHERE iar.is_deleted = 0
                   AND ar.is_deleted = 0
                 ORDER BY
                    ar.applications_open_date DESC,
                    ar.admission_round_id DESC'
            );

            $roundStmt->execute();

            $roundsByInstitution = [];

            foreach (
                $roundStmt->fetchAll(PDO::FETCH_ASSOC)
                as $round
            ) {
                $institutionId =
                    (int) $round['institution_id'];

                $roundsByInstitution[$institutionId][] = [
                    'institution_admission_round_id' =>
                        (int) $round['institution_admission_round_id'],

                    'admission_round_id' =>
                        (int) $round['admission_round_id'],

                    'institution_round_status' =>
                        $round['institution_round_status'],

                    'max_school_preferences' =>
                        $round['max_school_preferences'] !== null
                            ? (int) $round['max_school_preferences']
                            : null,

                    'applications_open_date' =>
                        $round['applications_open_date'],

                    'applications_close_date' =>
                        $round['applications_close_date'],

                    'is_admission_round_complete' =>
                        (bool) $round['is_admission_round_complete'],
                ];
            }

            // ========================================================
            // 3. NORMALIZE RESPONSE TYPES
            // ========================================================
            $data = [];

            foreach ($institutions as $institution) {
                $institutionId =
                    (int) $institution['institution_id'];

                $data[] = [
                    'institution_id' => $institutionId,
                    'name' => (string) $institution['name'],
                    'email' => $institution['email'],
                    'address' => $institution['address'],
                    'phone' => $institution['phone'],

                    'applications_editable_period' =>
                        $institution['applications_editable_period'] !== null
                            ? (int) $institution['applications_editable_period']
                            : null,

                    'total_seats' =>
                        $institution['total_seats'] !== null
                            ? (int) $institution['total_seats']
                            : null,

                    'armed_forces_seats' =>
                        $institution['armed_forces_seats'] !== null
                            ? (int) $institution['armed_forces_seats']
                            : null,

                    'rounds' =>
                        $roundsByInstitution[$institutionId] ?? [],
                ];
            }

            Response::json(
                200,
                true,
                $data,
                'Public institutions retrieved successfully.'
            );

        } catch (PDOException $e) {
            error_log(
                'Public institution directory database error: ' .
                $e->getMessage()
            );

            Response::json(
                500,
                false,
                null,
                'Unable to load school information.'
            );
        }
    }
}
