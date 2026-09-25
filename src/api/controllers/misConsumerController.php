<?php
declare (strict_types=1);

class MisConsumerController
{
    public function create(): void {
        $payload = AuthMiddleware::requireRole('institution_admin');
        if ($payload === null) return;

        $institutionId = $payload['institutionId'] ?? null;
        if ($institutionId === null) {
            Response::json(403, false, null, 'No institution associated with this account.');
            return;
        }

        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $webhookUrl = isset($body['webhook_url']) ? trim((string)$body['webhook_url']) : null;

        $rawKey = 'sams_' . bin2hex(random_bytes(24));
        $keyPrefix = substr($rawKey, 0, 12);
        $keyHash = hash('sha256', $rawKey);

        try {
            $pdo = Database::connect();
            $stmt = $pdo->prepare(
                'INSERT INTO mis_consumer (institution_id, is_active, webhook_url, key_prefix, key_hash, is_deleted, created_at, updated_at)
                VALUES (:institution_id, TRUE, :webhook_url, :key_prefix, :key_hash, FALSE, NOW(), NOW())'
            );
            $stmt->execute([
                'institution_id' => $institutionId,
                'webhook_url' => $webhookUrl,
                'key_prefix' => $keyPrefix,
                'key_hash' => $keyHash,
            ]);
            
            $misId = (int)$pdo->lastInsertId();
        }
        catch (\PDOException $e) {
            error_log($e->getMessage());
            Response::json(500, false, null, 'Failed to create API key.');
            return;
        }

        Response::json(201, true, [
            'mis_id' => $misId,
            'api_key' => $rawKey,
            'key_prefix' => $keyPrefix,
        ], 'API key created. Store it now - it will not be shown again.');
    }

    public function list(): void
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
                'SELECT mis_id, key_prefix, webhook_url, is_active, last_used_at, created_at
                FROM mis_consumer
                WHERE institution_id = :institution_id AND is_deleted = FALSE
                ORDER BY created_at DESC'
            );
            $stmt->execute(['institution_id' => $institutionId]);
            $keys = $stmt->fetchAll();
        } catch (\PDOException $e) {
            error_log($e->getMessage());
            Response::json(500, false, null, 'Failed to list API keys.');
            return;
        }

        Response::json(200, true, $keys, 'API keys retrieved.');
    }

    public function revoke(): void
    {
        $payload = AuthMiddleware::requireRole('institution_admin');
        if ($payload === null) return;

        $institutionId = $payload['institutionId'] ?? null;
        if ($institutionId === null) {
            Response::json(403, false, null, 'No institution associated with this account.');
            return;
        }

        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $misId = isset($body['mis_id']) ? (int)$body['mis_id'] : 0;
        if ($misId <= 0) {
            Response::json(422, false, null, 'Validation failed.', ['mis_id' => 'mis_id is required.']);
            return;
        }

        try {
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

            if ($stmt->rowCount() === 0) {
                Response::json(404, false, null, 'API key not found.');
                return;
            }
        } 
        catch (\PDOException $e) {
            error_log($e->getMessage());
            Response::json(500, false, null, 'Failed to revoke API key.');
            return;
        }

        Response::json(200, true, null, 'API key revoked.');
    }
}
?>