<?php
declare(strict_types=1);

// Reuses PaOnboardInstitution for the shared account transaction and email check.
require_once __DIR__ . '/PaOnboardInstitution.php';

class PaManageInstitutions
{
    private const INSTITUTION_ADMIN_QUERY = 'SELECT i.institution_id, i.name AS inst_name, i.address, i.phone, i.total_seats,
                    ou.id AS admin_id, ou.name AS admin_name, ou.email AS admin_email, ou.nic AS admin_nic
             FROM institution i
             JOIN institution_admin ia ON i.institution_id = ia.institution_id
             JOIN official_user ou ON ia.id = ou.id
             WHERE i.is_deleted = 0 AND ou.is_deleted = 0';

    public static function search(PDO $pdo, array $input): void
    {
        $searchInstName = self::text($input, 'search_inst_name');
        $searchAdminNic = self::text($input, 'search_admin_nic');

        if ($searchInstName === '' || $searchAdminNic === '') {
            Response::json(422, false, null, 'Enter the institution name and the admin NIC or passport number.');
            return;
        }

        $stmt = $pdo->prepare(
            self::INSTITUTION_ADMIN_QUERY . '
               AND i.name = :exact_inst
               AND ou.nic = :exact_nic
             LIMIT 1'
        );
        $stmt->execute([
            ':exact_inst' => $searchInstName,
            ':exact_nic' => $searchAdminNic,
        ]);
        $result = $stmt->fetch();

        if (!$result) {
            Response::json(404, false, null, 'No institution and admin match the name and NIC or passport number.');
            return;
        }

        Response::json(200, true, $result, 'Match found.');
    }

    public static function update(PDO $pdo, array $input): void
    {
        $instId = self::id($input, 'inst_id');
        $adminId = self::id($input, 'admin_id');
        $instName = self::text($input, 'inst_name');
        $adminNameInput = self::text($input, 'admin_name');
        $adminNic = self::text($input, 'admin_nic');
        $adminEmail = self::text($input, 'admin_email');

        if ($instId <= 0 || $adminId <= 0 || $instName === '' || $adminNameInput === '' || $adminNic === '' || $adminEmail === '') {
            Response::json(422, false, null, 'All fields are required.');
            return;
        }

        $fields = [
            'Institution name' => [$instName, 150],
            'Institution admin name' => [$adminNameInput, 100],
            'NIC or passport number' => [$adminNic, 15],
            'Institution admin email' => [$adminEmail, 150],
        ];
        foreach ($fields as $label => [$value, $limit]) {
            if (preg_match('/\A.{1,' . $limit . '}\z/us', $value) !== 1) {
                Response::json(422, false, null, "$label must be valid text with at most $limit characters.");
                return;
            }
        }

        if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            Response::json(422, false, null, 'Please enter a valid email address.');
            return;
        }

        try {
            PaOnboardInstitution::beginAccountChange($pdo);

            $current = self::findInstitutionAdmin($pdo, $instId, $adminId);
            if (!$current) {
                $pdo->rollBack();
                Response::json(404, false, null, 'The institution and admin assignment could not be found.');
                return;
            }

            if (PaOnboardInstitution::emailInUse($pdo, $adminEmail, $adminId)) {
                $pdo->rollBack();
                Response::json(409, false, null, 'An official account already uses this email address.');
                return;
            }

            $passwordUpdateSql = '';
            $updateParams = [
                ':name' => $adminNameInput,
                ':nic' => $adminNic,
                ':email' => $adminEmail,
                ':id' => $adminId,
            ];

            $generatedPassword = '';
            if ($current['admin_email'] !== $adminEmail) {
                $generatedPassword = bin2hex(random_bytes(8));
                $passwordUpdateSql = ', password_hash = :hash';
                $updateParams[':hash'] = password_hash($generatedPassword, PASSWORD_DEFAULT);
            }

            $pdo->prepare('UPDATE institution SET name = :name, updated_at = NOW() WHERE institution_id = :id')
                ->execute([':name' => $instName, ':id' => $instId]);

            $pdo->prepare("UPDATE official_user SET name = :name, nic = :nic, email = :email {$passwordUpdateSql}, updated_at = NOW() WHERE id = :id")
                ->execute($updateParams);

            $current['inst_name'] = $instName;
            $current['admin_name'] = $adminNameInput;
            $current['admin_nic'] = $adminNic;
            $current['admin_email'] = $adminEmail;
            $pdo->commit();

            Response::json(200, true, [
                'record' => $current,
                'generated_password' => $generatedPassword,
            ], 'Institution and admin details updated successfully.');
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e instanceof PDOException && (int) ($e->errorInfo[1] ?? 0) === 1062) {
                Response::json(409, false, null, 'An official account already uses this NIC or passport number.');
                return;
            }
            error_log('SAMS manage-update failed: ' . $e->getMessage());
            Response::json(500, false, null, 'Failed to update the institution and admin account.');
        }
    }

    // Lock the assignment and both records for the duration of a management write.
    private static function findInstitutionAdmin(PDO $pdo, int $instId, int $adminId): array|false
    {
        $stmt = $pdo->prepare(
            self::INSTITUTION_ADMIN_QUERY . '
               AND i.institution_id = :inst_id AND ou.id = :admin_id
             FOR UPDATE'
        );
        $stmt->execute(['inst_id' => $instId, 'admin_id' => $adminId]);
        return $stmt->fetch();
    }

    public static function delete(PDO $pdo, array $input): void
    {
        $instId = self::id($input, 'inst_id');
        $adminId = self::id($input, 'admin_id');

        if ($instId <= 0 || $adminId <= 0) {
            Response::json(422, false, null, 'Missing institution or admin id.');
            return;
        }

        try {
            $pdo->beginTransaction();
            if (!self::findInstitutionAdmin($pdo, $instId, $adminId)) {
                $pdo->rollBack();
                Response::json(404, false, null, 'The institution and admin assignment could not be found.');
                return;
            }

            $pdo->prepare('UPDATE institution SET is_deleted = 1, updated_at = NOW(), deleted_at = NOW() WHERE institution_id = :id')
                ->execute([':id' => $instId]);
            $pdo->prepare('UPDATE official_user SET is_deleted = 1, is_active = 0, updated_at = NOW(), deleted_at = NOW() WHERE id = :id')
                ->execute([':id' => $adminId]);
            $pdo->commit();

            Response::json(200, true, null, 'Institution and associated admin account have been successfully deleted.');
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('SAMS manage-delete failed: ' . $e->getMessage());
            Response::json(500, false, null, 'Failed to delete the institution.');
        }
    }

    private static function text(array $input, string $field): string
    {
        $value = $input[$field] ?? null;
        return is_string($value) ? trim($value) : '';
    }

    private static function id(array $input, string $field): int
    {
        $value = $input[$field] ?? null;
        if (!is_int($value) && !is_string($value)) {
            return 0;
        }
        return filter_var($value, FILTER_VALIDATE_INT) ?: 0;
    }
}
