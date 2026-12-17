<?php
declare(strict_types=1);

// Manage Institutions reuses the transaction and email checks in this model.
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

        $nic = $values['admin_nic'];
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
            $generatedPassword = bin2hex(random_bytes(16));
            $passwordHash = password_hash($generatedPassword, PASSWORD_DEFAULT);

            self::beginAccountChange($pdo);

            $find = $pdo->prepare(
                'SELECT id, is_deleted FROM official_user WHERE nic = :nic FOR UPDATE'
            );
            $find->execute(['nic' => $nic]);
            $existing = $find->fetch();

            if (($existing && (int) $existing['is_deleted'] === 0) || self::emailInUse($pdo, $email)) {
                $pdo->rollBack();
                Response::json(409, false, null, 'NIC, passport number, or email already in use.');
                return;
            }

            $checkName = $pdo->prepare(
                'SELECT 1 FROM institution
                 WHERE is_deleted = 0 AND LOWER(name) = LOWER(:name)
                 LIMIT 1'
            );
            $checkName->execute(['name' => $values['institution_name']]);
            if ($checkName->fetchColumn() !== false) {
                $pdo->rollBack();
                Response::json(409, false, null, 'An institution already uses this name.');
                return;
            }

            $pdo->prepare(
                'INSERT INTO institution (name, is_deleted, created_at, updated_at)
                 VALUES (:name, 0, NOW(), NOW())'
            )->execute([
                'name' => $values['institution_name'],
            ]);
            $institutionId = (int) $pdo->lastInsertId();

            if ($existing) {
                $officialUserId = (int) $existing['id'];

                // Only restore a dedicated institution admin account.
                $reassign = $pdo->prepare(
                    'UPDATE institution_admin
                     SET institution_id = :institution_id
                     WHERE id = :id AND id NOT IN (SELECT id FROM platform_admin)'
                );
                $reassign->execute(['institution_id' => $institutionId, 'id' => $officialUserId]);
                if ($reassign->rowCount() !== 1) {
                    $pdo->rollBack();
                    Response::json(409, false, null, 'This deleted account cannot be restored as an institution admin.');
                    return;
                }

                $pdo->prepare(
                    'UPDATE official_user
                     SET name = :name, email = :email, password_hash = :password_hash,
                         phone = NULL, is_active = 1, is_deleted = 0, deleted_at = NULL, updated_at = NOW()
                     WHERE id = :id'
                )->execute([
                    'name' => $values['admin_name'],
                    'email' => $email,
                    'password_hash' => $passwordHash,
                    'id' => $officialUserId,
                ]);
            } else {
                $pdo->prepare(
                    'INSERT INTO official_user
                         (nic, name, email, role_id, is_active, password_hash, is_deleted, created_at, updated_at)
                     VALUES
                         (:nic, :name, :email, 1, 1, :password_hash, 0, NOW(), NOW())'
                )->execute([
                    'nic' => $nic,
                    'name' => $values['admin_name'],
                    'email' => $email,
                    'password_hash' => $passwordHash,
                ]);

                $pdo->prepare(
                    'INSERT INTO institution_admin (id, role_id, institution_id)
                     VALUES (:id, 1, :institution_id)'
                )->execute([
                    'id' => (int) $pdo->lastInsertId(),
                    'institution_id' => $institutionId,
                ]);
            }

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

        $message = $existing
            ? 'Institution created. The deleted admin account was restored and its details were updated.'
            : 'Institution and admin account created successfully.';
        Response::json(200, true, ['generated_password' => $generatedPassword], $message);
    }

    public static function beginAccountChange(PDO $pdo): void
    {
        $pdo->beginTransaction();
        // Onboarding and Manage serialize account edits and duplicate checks.
        $pdo->query('SELECT role_id FROM role_type WHERE role_id = 1 FOR UPDATE')->fetchColumn();
    }

    public static function emailInUse(PDO $pdo, string $email, ?int $ignoreId = null): bool
    {
        $check = $pdo->prepare(
            'SELECT 1 FROM official_user
             WHERE is_deleted = 0 AND LOWER(email) = LOWER(:email)
               AND id <> COALESCE(:ignore_id, 0)
             LIMIT 1'
        );
        $check->execute(['email' => $email, 'ignore_id' => $ignoreId]);
        return $check->fetchColumn() !== false;
    }
}
