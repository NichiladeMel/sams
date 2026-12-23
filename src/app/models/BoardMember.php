<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Database.php';

class BoardMember
{
    public static function findInstitutionId(int $officialUserId): ?int
    {
        $pdo = Database::connect();

        $stmt = $pdo->prepare(
            'SELECT institution_id
             FROM board_member
             WHERE id = :id'
        );

        $stmt->execute(['id' => $officialUserId]);
        $row = $stmt->fetch();

        return $row ? (int) $row['institution_id'] : null;
    }

    public static function listForInstitution(
        int $institutionId,
        int $page = 1,
        int $pageSize = 20
    ): array {
        $pdo = Database::connect();

        $countStmt = $pdo->prepare(
            'SELECT COUNT(*)
             FROM board_member bm
             INNER JOIN official_user ou ON ou.id = bm.id
             WHERE bm.institution_id = :institution_id
               AND ou.role_id = 2
               AND ou.is_deleted = 0'
        );

        $countStmt->execute([
            'institution_id' => $institutionId,
        ]);

        $total = (int) $countStmt->fetchColumn();
        $offset = ($page - 1) * $pageSize;

        $stmt = $pdo->prepare(
            'SELECT ou.id, ou.name, ou.nic, ou.email,
                    ou.phone, ou.is_active
             FROM board_member bm
             INNER JOIN official_user ou ON ou.id = bm.id
             WHERE bm.institution_id = :institution_id
               AND ou.role_id = 2
               AND ou.is_deleted = 0
             ORDER BY ou.name ASC, ou.id ASC
             LIMIT :page_size OFFSET :offset'
        );

        $stmt->bindValue(
            ':institution_id',
            $institutionId,
            PDO::PARAM_INT
        );
        $stmt->bindValue(':page_size', $pageSize, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'members' => $stmt->fetchAll(),
            'pagination' => [
                'page' => $page,
                'page_size' => $pageSize,
                'total' => $total,
                'total_pages' => (int) ceil($total / $pageSize),
            ],
        ];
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
        public static function updateForInstitution(
        int $institutionId,
        int $memberId,
        array $data
    ): ?array {
        $pdo = Database::connect();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'SELECT ou.id
                 FROM official_user ou
                 INNER JOIN board_member bm ON bm.id = ou.id
                 WHERE ou.id = :id
                   AND bm.institution_id = :institution_id
                   AND ou.role_id = 2
                   AND ou.is_deleted = 0
                 FOR UPDATE'
            );

            $stmt->execute([
                'id' => $memberId,
                'institution_id' => $institutionId,
            ]);

            if (!$stmt->fetch()) {
                $pdo->rollBack();
                return null;
            }

            $stmt = $pdo->prepare(
                'UPDATE official_user
                 SET name = :name,
                     email = :email,
                     phone = :phone,
                     updated_at = NOW()
                 WHERE id = :id
                   AND role_id = 2
                   AND is_deleted = 0'
            );

            $stmt->execute([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'id' => $memberId,
            ]);

            $stmt = $pdo->prepare(
                'SELECT id, name, nic, email, phone, is_active
                 FROM official_user
                 WHERE id = :id'
            );

            $stmt->execute(['id' => $memberId]);
            $member = $stmt->fetch(PDO::FETCH_ASSOC);

            $pdo->commit();

            return $member;
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }
    public static function removeForInstitution(
        int $institutionId,
        int $memberId
    ): bool {
        $pdo = Database::connect();

        $stmt = $pdo->prepare(
            'UPDATE official_user ou
             INNER JOIN board_member bm ON bm.id = ou.id
             SET ou.is_deleted = 1,
                 ou.is_active = 0,
                 ou.deleted_at = NOW(),
                 ou.updated_at = NOW()
             WHERE ou.id = :id
               AND bm.institution_id = :institution_id
               AND ou.role_id = 2
               AND ou.is_deleted = 0'
        );

        $stmt->execute([
            'id' => $memberId,
            'institution_id' => $institutionId,
        ]);

        return $stmt->rowCount() > 0;
    }
    }