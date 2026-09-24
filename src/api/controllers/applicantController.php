<?php
declare(strict_types=1);

class ApplicantController
{
    public function me(): void
    {
        $payload = AuthMiddleware::check();
        if ($payload === null) {
            return; // AuthMiddleware sends the error response
        }

        $pdo = Database::connect();
        $stmt = $pdo->prepare(
            'SELECT id, nic, full_name, phone, address, email
             FROM applicant
             WHERE id = :id AND is_deleted = FALSE'
        );
        $stmt->execute(['id' => $payload['sub']]);
        $applicant = $stmt->fetch();

        if (!$applicant) {
            // Token was valid, but the account behind it no longer exists — deleted after the token was issued.
            Response::json(404, false, null, 'Applicant not found.');
            return;
        }

        Response::json(200, true, $applicant, 'Applicant profile retrieved.');
    }
}