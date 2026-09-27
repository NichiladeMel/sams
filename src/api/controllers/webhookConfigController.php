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
            $webhookConfigId = WebhookConfig::create($institutionId, $webhookUrl);
        }
        catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->reviveIfInactive($institutionId, $webhookUrl);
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
    private function reviveIfInactive(int $institutionId, string $webhookUrl): void
    {
        $existing = WebhookConfig::findForInstitution($institutionId);

        if (!$existing || (bool)$existing['is_active']) {
            Response::json(409, false, null, 'A webhook is already configured for this institution. Use update instead.');
            return;
        }

        try {
            WebhookConfig::reviveInactive((int)$existing['id'], $webhookUrl);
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
            $config = WebhookConfig::findForInstitution($institutionId);

            if (!$config) {
                Response::json(404, false, null, 'No webhook configured for this institution.');
                return;
            }

            $deliveryLog = WebhookConfig::findDeliveryLog((int)$config['id']);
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
            $updated = WebhookConfig::update($institutionId, $webhookUrl);
        } catch (\PDOException $e) {
            error_log($e->getMessage());
            Response::json(500, false, null, 'Failed to update webhook configuration.');
            return;
        }

        if (!$updated) {
            Response::json(404, false, null, 'No webhook configured for this institution.');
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
            $deactivated = WebhookConfig::deactivate($institutionId);
        } catch (\PDOException $e) {
            error_log($e->getMessage());
            Response::json(500, false, null, 'Failed to deactivate webhook configuration.');
            return;
        }

        if (!$deactivated) {
            Response::json(404, false, null, 'No active webhook configured for this institution.');
            return;
        }

        Response::json(200, true, null, 'Webhook deactivated.');
    }
}
?>
