<?php
/**
 * SAMS JSON API Helpers
 *
 * Small reusable helpers used by Applicant-facing PHP endpoints.
 */

declare(strict_types=1);

/**
 * Send a JSON response and stop execution.
 *
 * !! STUDY NOTE !!
 * HTTP status codes describe the request result while the JSON body
 * gives the frontend a simple status/message/payload structure.
 */
function samsJsonResponse(array $data, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

/**
 * Send a standard success response.
 */
function samsJsonSuccess(
    mixed $payload = null,
    ?string $message = null,
    array $extra = []
): never {
    $response = ['status' => 'success'];

    if ($payload !== null) {
        $response['payload'] = $payload;
    }

    if ($message !== null) {
        $response['message'] = $message;
    }

    samsJsonResponse(array_merge($response, $extra), 200);
}

/**
 * Send a standard error response.
 */
function samsJsonError(
    string $message,
    int $statusCode = 400,
    array $extra = []
): never {
    samsJsonResponse(
        array_merge(
            [
                'status' => 'error',
                'message' => $message
            ],
            $extra
        ),
        $statusCode
    );
}
