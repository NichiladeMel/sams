<?php
declare(strict_types=1);

// Wraps all reads/writes against the webhook_config and webhook_delivery_log
// tables (one webhook URL per institution, plus its delivery attempt history).
class WebhookConfig
{
    public static function create(int $institutionId, string $webhookUrl): int
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'INSERT INTO webhook_config (institution_id, webhook_url, is_active, is_deleted, created_at, updated_at)
             VALUES (:institution_id, :webhook_url, TRUE, FALSE, NOW(), NOW())'
        );
        $stmt->execute([
            'institution_id' => $institutionId,
            'webhook_url' => $webhookUrl,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function findForInstitution(int $institutionId): ?array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT id, webhook_url, is_active, created_at, updated_at
             FROM webhook_config
             WHERE institution_id = :institution_id AND is_deleted = FALSE'
        );
        $stmt->execute(['institution_id' => $institutionId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findDeliveryLog(int $webhookConfigId): array
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT attempted_at, success, response_code, response_message
             FROM webhook_delivery_log
             WHERE webhook_config_id = :webhook_config_id
             ORDER BY attempted_at DESC
             LIMIT 20'
        );
        $stmt->execute(['webhook_config_id' => $webhookConfigId]);
        return $stmt->fetchAll();
    }

    // Returns true if a row matched and its URL was updated.
    public static function update(int $institutionId, string $webhookUrl): bool
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'UPDATE webhook_config
             SET webhook_url = :webhook_url, updated_at = NOW()
             WHERE institution_id = :institution_id AND is_deleted = FALSE'
        );
        $stmt->execute([
            'webhook_url' => $webhookUrl,
            'institution_id' => $institutionId,
        ]);
        return $stmt->rowCount() > 0;
    }

    // Returns true if an active row matched and was switched off.
    public static function deactivate(int $institutionId): bool
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'UPDATE webhook_config
             SET is_active = FALSE, updated_at = NOW()
             WHERE institution_id = :institution_id AND is_deleted = FALSE AND is_active = TRUE'
        );
        $stmt->execute(['institution_id' => $institutionId]);
        return $stmt->rowCount() > 0;
    }

    // Re-provisions an inactive row in place (new URL, is_active back to
    // TRUE) — how create() doubles as "the way back on" without a separate
    // reactivate endpoint. See webhookConfigController::reviveIfInactive().
    public static function reviveInactive(int $id, string $webhookUrl): void
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'UPDATE webhook_config
             SET webhook_url = :webhook_url, is_active = TRUE, updated_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute([
            'webhook_url' => $webhookUrl,
            'id' => $id,
        ]);
    }
}
?>
