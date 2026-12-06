<?php
declare(strict_types=1);

class BoardMember
{
    public static function findInstitutionId(int $officialUserId): ?int
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare('SELECT institution_id FROM board_member WHERE id = :id');
        $stmt->execute(['id' => $officialUserId]);
        $row = $stmt->fetch();
        return $row ? (int) $row['institution_id'] : null; // null if the ID doesn't belong to a board/ not found.
    }

        public static function createForInstitution(
        int $institutionId,
        array $data,
        string $passwordHash
    ): array {
        $pdo = Database::connect();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO official_user
                    (name, nic, email, phone, role_id,
                     password_hash, is_active, is_deleted)
                 VALUES
                    (:name, :nic, :email, :phone, 2,
                     :password_hash, 1, 0)'
            );

            $stmt->execute([
                'name' => $data['name'],
                'nic' => $data['nic'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password_hash' => $passwordHash,
            ]);

            $memberId = (int) $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                'INSERT INTO board_member
                    (id, role_id, institution_id)
                 VALUES
                    (:id, 2, :institution_id)'
            );

            $stmt->execute([
                'id' => $memberId,
                'institution_id' => $institutionId,
            ]);

            $pdo->commit();

            return [
                'id' => $memberId,
                'name' => $data['name'],
                'nic' => $data['nic'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'is_active' => 1,
            ];
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }
}
?>
