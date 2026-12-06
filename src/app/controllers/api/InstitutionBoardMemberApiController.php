<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../models/InstitutionAdmin.php';
require_once __DIR__ . '/../../models/BoardMember.php';

class InstitutionBoardMemberApiController
{
    public function store(array $params): void
    {
        header('Cache-Control: no-store');

        $user = Auth::requireApiRole(['institution_admin']);

        // Require the custom header sent by our same-origin JavaScript.
        if (
            ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')
            !== 'XMLHttpRequest'
        ) {
            Response::json(
                403,
                false,
                null,
                'Invalid request.'
            );
            return;
        }

        $fetchSite = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';

        if ($fetchSite !== '' && $fetchSite !== 'same-origin') {
            Response::json(
                403,
                false,
                null,
                'Cross-site requests are not allowed.'
            );
            return;
        }

        $contentType = strtolower(
            trim(explode(
                ';',
                $_SERVER['CONTENT_TYPE'] ?? ''
            )[0])
        );

        if ($contentType !== 'application/json') {
            Response::json(
                415,
                false,
                null,
                'Send the request as JSON.'
            );
            return;
        }

        try {
            $input = json_decode(
                file_get_contents('php://input'),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException $exception) {
            Response::json(
                400,
                false,
                null,
                'Invalid JSON request.'
            );
            return;
        }

        if (!is_array($input)) {
            Response::json(
                400,
                false,
                null,
                'Invalid request data.'
            );
            return;
        }

        $errors = [];
        $data = [];

        foreach (['name', 'nic', 'email', 'phone'] as $field) {
            $value = $input[$field] ?? '';

            if (!is_string($value)) {
                $errors[$field] = 'Enter a text value.';
                $data[$field] = '';
                continue;
            }

            $data[$field] = trim($value);
        }

        if (
            !isset($errors['name'])
            && preg_match('/^.{1,100}$/us', $data['name']) !== 1
        ) {
            $errors['name'] =
                'Name is required and must not exceed 100 characters.';
        }

        $data['nic'] = strtoupper($data['nic']);

        if (
            !isset($errors['nic'])
            && preg_match('/^[A-Z0-9]{5,15}$/D', $data['nic']) !== 1
        ) {
            $errors['nic'] =
                'Enter a NIC or passport number using 5–15 letters or digits.';
        }

        if (
            !isset($errors['email'])
            && (
                strlen($data['email']) > 150
                || !filter_var(
                    $data['email'],
                    FILTER_VALIDATE_EMAIL
                )
            )
        ) {
            $errors['email'] = 'Enter a valid email address.';
        }

        if (
            !isset($errors['phone'])
            && $data['phone'] !== ''
            && preg_match('/^0[0-9]{9}$/D', $data['phone']) !== 1
        ) {
            $errors['phone'] =
                'Phone must contain 10 digits starting with 0.';
        }

        if ($errors !== []) {
            Response::json(
                422,
                false,
                null,
                'Please correct the form fields.',
                $errors
            );
            return;
        }

        $data['phone'] = $data['phone'] === ''
            ? null
            : $data['phone'];

        try {
            // Use the institution assigned to the signed-in admin.
            $institutionId = InstitutionAdmin::findInstitutionId(
                (int) $user['sub']
            );

            if ($institutionId === null) {
                Response::json(
                    403,
                    false,
                    null,
                    'Your account has no assigned institution.'
                );
                return;
            }

            $temporaryPassword = bin2hex(random_bytes(12));

            $passwordHash = password_hash(
                $temporaryPassword,
                PASSWORD_DEFAULT
            );

            $member = BoardMember::createForInstitution(
                $institutionId,
                $data,
                $passwordHash
            );

            Response::json(
                201,
                true,
                [
                    'member' => $member,
                    'temporary_password' => $temporaryPassword,
                ],
                'Board member created successfully.'
            );
        } catch (\PDOException $exception) {
            // MySQL duplicate-key error.
            if (
                (int) ($exception->errorInfo[1] ?? 0) === 1062
            ) {
                Response::json(
                    409,
                    false,
                    null,
                    'An account already uses these unique details. Check the NIC/passport number.'
                );
                return;
            }

            error_log(
                'Board member creation failed: '
                . $exception->getMessage()
            );

            Response::json(
                500,
                false,
                null,
                'Unable to create the board member.'
            );
        } catch (\Throwable $exception) {
            error_log(
                'Board member creation failed: '
                . $exception->getMessage()
            );

            Response::json(
                500,
                false,
                null,
                'Unable to create the board member.'
            );
        }
    }
}
