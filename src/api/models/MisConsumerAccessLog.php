<?php
declare(strict_types=1);

// Records each authenticated request an MIS consumer's API key makes — the
// institution_admin's audit trail of what an external system has actually
// read. Only requests that got past ApiKeyMiddleware are logged here (an
// invalid key means we don't know which mis_id to attribute it to).
class MisConsumerAccessLog
{
    public static function record(int $misId, string $endpoint, int $responseStatus): void
    {
        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'INSERT INTO mis_consumer_access_log (mis_id, endpoint, requested_at, response_status)
             VALUES (:mis_id, :endpoint, NOW(), :response_status)'
        );
        $stmt->execute([
            'mis_id' => $misId,
            'endpoint' => $endpoint,
            'response_status' => $responseStatus,
        ]);
    }
}
?>
