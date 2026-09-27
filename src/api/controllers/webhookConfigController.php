<?php
declare(strict_types=1);

class WebhookConfigController
{
    public function create(): void
    {
        $payload = AuthMiddleware::requireRole('institution_admin');
        if ($payload === null) return;

        $institutionId = $payload['institutionId'] ?? null;
        if ($institutionId === null) {
            Response::json(403, false, null, 'No institution associated with this account.');
            return;
        }

        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $webhookUrl = trim((string)($body['webhook_url'] ?? ''));

        if ($webhookUrl === '' || !filter_var($webhookUrl, FILTER_VALIDATE_URL)) {
            Response::json(422, false, null, 'Validation failed.', ['webhook_url' => 'A valid webhook_url is required.']);
            return;
        }

        try {
            $pdo = Database::connect();
            $stmt = $pdo->prepare(
                'INSERT INTO webhook_config (institution_id, webhook_url, is_active, is_deleted, created_at, updated_at)
                VALUES (:institution_id, :webhook_url, TRUE, FALSE, NOW(), NOW())'
            );
            $stmt->execute([
                'institution_id' => $institutionId,
                'webhook_url' => $webhookUrl,
            ]);
            $webhookConfigId = (int)$pdo->lastInsertId();
        }
        catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->reviveIfInactive($pdo, $institutionId, $webhookUrl);
                return;
            }
            error_log($e->getMessage());
            Response::json(500, false, null, 'Failed to create webhook configuration.');
            return;
        }

        Response::json(201, true, [
            'id' => $webhookConfigId,
            'webhook_url' => $webhookUrl,
        ], 'Webhook configured.');
    }

    // Deactivate is a genuine off switch (mirrors Entity 1's revoke) — there's
    // no separate "reactivate" endpoint. Instead, calling create() again on an
    // institution that already has a row re-provisions it if that row is
    // currently inactive, and only refuses (409) if it's still active.
    private function reviveIfInactive(PDO $pdo, int $institutionId, string $webhookUrl): void
    {
        $stmt = $pdo->prepare(
            'SELECT id, is_active FROM webhook_config
            WHERE institution_id = :institution_id AND is_deleted = FALSE'
        );
        $stmt->execute(['institution_id' => $institutionId]);
        $existing = $stmt->fetch();

        if (!$existing || (bool)$existing['is_active']) {
            Response::json(409, false, null, 'A webhook is already configured for this institution. Use update instead.');
            return;
        }

        try {
            $stmt = $pdo->prepare(
                'UPDATE webhook_config
                SET webhook_url = :webhook_url, is_active = TRUE, updated_at = NOW()
                WHERE id = :id'
            );
            $stmt->execute([
                'webhook_url' => $webhookUrl,
                'id' => $existing['id'],
            ]);
        } catch (\PDOException $e) {
            error_log($e->getMessage());
            Response::json(500, false, null, 'Failed to create webhook configuration.');
            return;
        }

        Response::json(200, true, [
            'id' => (int)$existing['id'],
            'webhook_url' => $webhookUrl,
        ], 'Webhook reconfigured and reactivated.');
    }

    public function view(): void
    {
        $payload = AuthMiddleware::requireRole('institution_admin');
        if ($payload === null) return;

        $institutionId = $payload['institutionId'] ?? null;
        if ($institutionId === null) {
            Response::json(403, false, null, 'No institution associated with this account.');
            return;
        }

        try {
            $pdo = Database::connect();
            $stmt = $pdo->prepare(
                'SELECT id, webhook_url, is_active, created_at, updated_at
                FROM webhook_config
                WHERE institution_id = :institution_id AND is_deleted = FALSE'
            );
            $stmt->execute(['institution_id' => $institutionId]);
            $config = $stmt->fetch();

            if (!$config) {
                Response::json(404, false, null, 'No webhook configured for this institution.');
                return;
            }

            $stmt = $pdo->prepare(
                'SELECT attempted_at, success, response_code, response_message
                FROM webhook_delivery_log
                WHERE webhook_config_id = :webhook_config_id
                ORDER BY attempted_at DESC
                LIMIT 20'
            );
            $stmt->execute(['webhook_config_id' => $config['id']]);
            $deliveryLog = $stmt->fetchAll();
        } catch (\PDOException $e) {
            error_log($e->getMessage());
            Response::json(500, false, null, 'Failed to retrieve webhook configuration.');
            return;
        }

        $config['delivery_log'] = $deliveryLog;
        Response::json(200, true, $config, 'Webhook configuration retrieved.');
    }

    public function update(): void
    {
        $payload = AuthMiddleware::requireRole('institution_admin');
        if ($payload === null) return;

        $institutionId = $payload['institutionId'] ?? null;
        if ($institutionId === null) {
            Response::json(403, false, null, 'No institution associated with this account.');
            return;
        }

        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $webhookUrl = trim((string)($body['webhook_url'] ?? ''));

        if ($webhookUrl === '' || !filter_var($webhookUrl, FILTER_VALIDATE_URL)) {
            Response::json(422, false, null, 'Validation failed.', ['webhook_url' => 'A valid webhook_url is required.']);
            return;
        }

        try {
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

            if ($stmt->rowCount() === 0) {
                Response::json(404, false, null, 'No webhook configured for this institution.');
                return;
            }
        } catch (\PDOException $e) {
            error_log($e->getMessage());
            Response::json(500, false, null, 'Failed to update webhook configuration.');
            return;
        }

        Response::json(200, true, ['webhook_url' => $webhookUrl], 'Webhook configuration updated.');
    }

    public function deactivate(): void
    {
        $payload = AuthMiddleware::requireRole('institution_admin');
        if ($payload === null) return;

        $institutionId = $payload['institutionId'] ?? null;
        if ($institutionId === null) {
            Response::json(403, false, null, 'No institution associated with this account.');
            return;
        }

        try {
            $pdo = Database::connect();
            $stmt = $pdo->prepare(
                'UPDATE webhook_config
                SET is_active = FALSE, updated_at = NOW()
                WHERE institution_id = :institution_id AND is_deleted = FALSE AND is_active = TRUE'
            );
            $stmt->execute(['institution_id' => $institutionId]);

            if ($stmt->rowCount() === 0) {
                Response::json(404, false, null, 'No active webhook configured for this institution.');
                return;
            }
        } catch (\PDOException $e) {
            error_log($e->getMessage());
            Response::json(500, false, null, 'Failed to deactivate webhook configuration.');
            return;
        }

        Response::json(200, true, null, 'Webhook deactivated.');
    }
}
?>
