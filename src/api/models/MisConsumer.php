<?php
declare(strict_types=1);

// Wraps all reads/writes against the mis_consumer table (institution-scoped
// API keys used by MIS systems to authenticate with SAMS).
class MisConsumer
{
    public static function create(int $institutionId, string $keyPrefix, string $keyHash): int
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'INSERT INTO mis_consumer (institution_id, is_active, key_prefix, key_hash, is_deleted, created_at, updated_at)
             VALUES (:institution_id, TRUE, :key_prefix, :key_hash, FALSE, NOW(), NOW())'
        );
        $stmt->execute([
            'institution_id' => $institutionId,
            'key_prefix' => $keyPrefix,
            'key_hash' => $keyHash,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function listForInstitution(int $institutionId): array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT mis_id, key_prefix, is_active, last_used_at, created_at
             FROM mis_consumer
             WHERE institution_id = :institution_id AND is_deleted = FALSE
             ORDER BY created_at DESC'
        );
        $stmt->execute(['institution_id' => $institutionId]);
        return $stmt->fetchAll();
    }

    // Returns true if a row matched and was revoked.
    public static function revoke(int $misId, int $institutionId): bool
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'UPDATE mis_consumer
             SET is_active = FALSE, updated_at = NOW()
             WHERE mis_id = :mis_id AND institution_id = :institution_id AND is_deleted = FALSE'
        );
        $stmt->execute([
            'mis_id' => $misId,
            'institution_id' => $institutionId,
        ]);
        return $stmt->rowCount() > 0;
    }

    // Returns true if a revoked row matched and was reactivated.
    public static function reactivate(int $misId, int $institutionId): bool
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'UPDATE mis_consumer
             SET is_active = TRUE, updated_at = NOW()
             WHERE mis_id = :mis_id AND institution_id = :institution_id AND is_deleted = FALSE AND is_active = FALSE'
        );
        $stmt->execute([
            'mis_id' => $misId,
            'institution_id' => $institutionId,
        ]);
        return $stmt->rowCount() > 0;
    }

    // Returns true if a revoked row matched and was soft-deleted. Never a
    // hard DELETE FROM — is_deleted=TRUE is permanent from the admin's
    // perspective (no un-delete endpoint exists), but the row stays in place.
    public static function softDelete(int $misId, int $institutionId): bool
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'UPDATE mis_consumer
             SET is_deleted = TRUE, deleted_at = NOW(), updated_at = NOW()
             WHERE mis_id = :mis_id AND institution_id = :institution_id AND is_deleted = FALSE AND is_active = FALSE'
        );
        $stmt->execute([
            'mis_id' => $misId,
            'institution_id' => $institutionId,
        ]);
        return $stmt->rowCount() > 0;
    }

    // Looks up an active, non-deleted key by its hash — the actual
    // authentication check for the MIS consumer's own requests (via
    // ApiKeyMiddleware), as opposed to everything else in this model, which
    // is called by the institution_admin's JWT-authenticated endpoints.
    public static function findActiveByKeyHash(string $keyHash): ?array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT mis_id, institution_id
             FROM mis_consumer
             WHERE key_hash = :key_hash AND is_active = TRUE AND is_deleted = FALSE'
        );
        $stmt->execute(['key_hash' => $keyHash]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function touchLastUsed(int $misId): void
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare('UPDATE mis_consumer SET last_used_at = NOW() WHERE mis_id = :mis_id');
        $stmt->execute(['mis_id' => $misId]);
    }
}
?>
