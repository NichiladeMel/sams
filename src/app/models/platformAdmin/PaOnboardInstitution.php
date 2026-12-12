<?php
declare(strict_types=1);

class PaOnboardInstitution
{
    public static function onboard(PDO $pdo, array $input): void
    {
        // Required fields
        $fields = [
            'institution_name' => ['Institution name', 100],
            'admin_name' => ['Institution admin name', 100],
            'admin_nic' => ['NIC or passport number', 12],
            'admin_email' => ['Institution admin email', 100],
        ];
        $values = [];

        // Validate fields
        foreach ($fields as $field => [$label, $limit]) {
            $value = $input[$field] ?? null;
            $value = is_string($value) ? trim($value) : '';
            if ($value === '') {
                Response::json(422, false, null, "$label is required.");
                return;
            }

            if (preg_match('/\A.{1,' . $limit . '}\z/us', $value) !== 1) {
                Response::json(422, false, null, "$label must be valid text with at most $limit characters.");
                return;
            }

            $values[$field] = $value;
        }

        $email = $values['admin_email'];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::json(422, false, null, 'Please enter a valid email address.');
            return;
        }

        if (!preg_match('/@[A-Za-z0-9.-]+\.(com|org|edu|lk)$/i', $email)) {
            Response::json(422, false, null, 'Email must end with .com, .org, .edu, .lk');
            return;
        }       

        try {
            $check = $pdo->prepare(
                'SELECT 1 FROM official_user
                 WHERE is_deleted = 0 AND (nic = :nic OR LOWER(email) = LOWER(:email))
                 LIMIT 1'
            );
            $check->execute(['nic' => $values['admin_nic'], 'email' => $email]);

            if ($check->fetchColumn() !== false) {
                Response::json(409, false, null, 'NIC, passport number, or email already in use.');
                return;
            }

            $generatedPassword = bin2hex(random_bytes(16));
            $passwordHash = password_hash($generatedPassword, PASSWORD_DEFAULT);

            $pdo->beginTransaction();

            $pdo->prepare(
                'INSERT INTO institution (name, is_deleted, created_at, updated_at)
                 VALUES (:name, 0, NOW(), NOW())'
            )->execute([
                'name' => $values['institution_name'],
            ]);
            $institutionId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                'INSERT INTO official_user
                     (nic, name, email, role_id, is_active, password_hash, is_deleted, created_at, updated_at)
                 VALUES
                     (:nic, :name, :email, 1, 1, :password_hash, 0, NOW(), NOW())'
            )->execute([
                'nic' => $values['admin_nic'],
                'name' => $values['admin_name'],
                'email' => $email,
                'password_hash' => $passwordHash,
            ]);
            $officialUserId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                'INSERT INTO institution_admin (id, role_id, institution_id)
                 VALUES (:id, 1, :institution_id)'
            )->execute([
                'id' => $officialUserId,
                'institution_id' => $institutionId,
            ]);

            $pdo->commit();
        } catch (Exception $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($error instanceof PDOException && (int) ($error->errorInfo[1] ?? 0) === 1062) {
                Response::json(409, false, null, 'NIC, passport number, or email already in use.');
                return;
            }
            error_log('SAMS onboarding failed: ' . $error->getMessage());
            Response::json(500, false, null, 'Something went wrong while saving. Please try again.');
            return;
        }

        Response::json(200, true, [
            'generated_password' => $generatedPassword,
        ], 'Institution and admin account created successfully.');
    }
}
