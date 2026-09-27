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

        $rawKey = 'sams_' . bin2hex(random_bytes(24));
        $keyPrefix = substr($rawKey, 0, 12);
        $keyHash = hash('sha256', $rawKey);

        try {
            $misId = MisConsumer::create($institutionId, $keyPrefix, $keyHash);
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
            $keys = MisConsumer::listForInstitution($institutionId);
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
            $revoked = MisConsumer::revoke($misId, $institutionId);
        }
        catch (\PDOException $e) {
            error_log($e->getMessage());
            Response::json(500, false, null, 'Failed to revoke API key.');
            return;
        }

        if (!$revoked) {
            Response::json(404, false, null, 'API key not found.');
            return;
        }

        Response::json(200, true, null, 'API key revoked.');
    }

    public function reactivate(): void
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
            $reactivated = MisConsumer::reactivate($misId, $institutionId);
        }
        catch (\PDOException $e) {
            error_log($e->getMessage());
            Response::json(500, false, null, 'Failed to reactivate API key.');
            return;
        }

        if (!$reactivated) {
            Response::json(404, false, null, 'No revoked key found to reactivate.');
            return;
        }

        Response::json(200, true, null, 'API key reactivated.');
    }

    // Soft-deletes a revoked key permanently — presented to the admin as
    // irreversible, but is_deleted=TRUE under the hood (never DELETE FROM).
    // Since mis_consumer has no per-institution uniqueness constraint, unlike
    // webhook_config, there's no lockout risk to work around here: create()
    // can always mint a brand new key regardless of how many past keys this
    // institution has deleted. Requires the caller's current password as
    // reauthentication for a destructive, permanent action — same pattern as
    // AuthController::changePassword().
    public function delete(): void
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
        $password = (string)($body['password'] ?? '');

        $errors = [];
        if ($misId <= 0) {
            $errors['mis_id'] = 'mis_id is required.';
        }
        if ($password === '') {
            $errors['password'] = 'Your current password is required to confirm this action.';
        }
        if (!empty($errors)) {
            Response::json(422, false, null, 'Validation failed.', $errors);
            return;
        }

        $user = OfficialUser::findById((int)$payload['sub']);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            Response::json(401, false, null, 'Incorrect password.');
            return;
        }

        try {
            $deleted = MisConsumer::softDelete($misId, $institutionId);
        }
        catch (\PDOException $e) {
            error_log($e->getMessage());
            Response::json(500, false, null, 'Failed to delete API key.');
            return;
        }

        if (!$deleted) {
            Response::json(404, false, null, 'No revoked key found to delete. Revoke it first.');
            return;
        }

        Response::json(200, true, null, 'API key permanently deleted.');
    }
}
?>
