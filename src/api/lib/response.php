<?php
declare(strict_types=1);

class Response
{
    public static function json(
        int $httpStatus, 
        bool $success, 
        mixed $data = null,
        string $message = '',
        array $errors = []
        ): void
    {
        http_response_code($httpStatus);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => $success,
            'data' => $data,
            'message' => $message,
            'errors' => $errors,
        ]);
    }
}
?>