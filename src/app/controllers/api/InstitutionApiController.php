<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../models/InstitutionAdmin.php';
require_once __DIR__ . '/../../models/Institution.php';

class InstitutionApiController
{
    public function profile(array $params): void
    {
        header('Cache-Control: no-store');

        $user = Auth::requireApiRole(['institution_admin']);

        try {
            // Resolve ownership on the server.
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

            $institution = Institution::findById($institutionId);

            if ($institution === null) {
                Response::json(
                    404,
                    false,
                    null,
                    'Institution not found.'
                );
                return;
            }

            Response::json(
                200,
                true,
                $institution,
                'Institution profile loaded.'
            );
        } catch (\PDOException $exception) {
            error_log(
                'Institution profile read failed: '
                . $exception->getMessage()
            );

            Response::json(
                500,
                false,
                null,
                'Unable to load the institution profile.'
            );
        }
    }      
    
          public function updateProfile(array $params): void
            {
                header('Cache-Control: no-store');

                $user = Auth::requireApiRole(['institution_admin']);

                // Require a JSON request from our JavaScript.
                $contentType = strtolower(trim(
                    explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]
                ));

                if (
                    $contentType !== 'application/json'
                    || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest'
                ) {
                    Response::json(415, false, null, 'A JSON request is required.');
                    return;
                }

                if (
                    isset($_SERVER['HTTP_SEC_FETCH_SITE'])
                    && $_SERVER['HTTP_SEC_FETCH_SITE'] !== 'same-origin'
                ) {
                    Response::json(403, false, null, 'Request not allowed.');
                    return;
                }

                $body = json_decode(file_get_contents('php://input'), true);

                if (!is_array($body)) {
                    Response::json(400, false, null, 'Invalid JSON request.');
                    return;
                }

                $data = [];
                $errors = [];

                $textLimits = [
                    'name' => 150,
                    'email' => 150,
                    'address' => 255,
                    'phone' => 10,
                ];

                foreach ($textLimits as $field => $limit) {
                    $value = $body[$field] ?? '';

                    if (!is_string($value)) {
                        $errors[$field] = 'Enter a valid text value.';
                        $data[$field] = '';
                        continue;
                    }

                    $value = trim($value);
                    $data[$field] = $value;

                    if (preg_match('/\A.{0,' . $limit . '}\z/us', $value) !== 1) {
                        $errors[$field] = "Use at most {$limit} characters.";
                    }
                }

                if ($data['name'] === '') {
                    $errors['name'] = 'Institution name is required.';
                }

                if (
                    $data['email'] !== ''
                    && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)
                ) {
                    $errors['email'] = 'Enter a valid email address.';
                }

                if (
                    $data['phone'] !== ''
                    && !preg_match('/^0[0-9]{9}$/', $data['phone'])
                ) {
                    $errors['phone'] = 'Enter 10 digits starting with 0.';
                }

                foreach (['total_seats', 'armed_forces_seats'] as $field) {
                    $value = $body[$field] ?? null;

                    if ($value === '' || $value === null) {
                        $data[$field] = null;
                        continue;
                    }

                    if (!is_string($value) && !is_int($value)) {
                        $errors[$field] = 'Enter a non-negative whole number.';
                        $data[$field] = null;
                        continue;
                    }

                    $number = filter_var(
                        $value,
                        FILTER_VALIDATE_INT,
                        ['options' => [
                            'min_range' => 0,
                            'max_range' => 2147483647,
                        ]]
                    );

                    if ($number === false) {
                        $errors[$field] = 'Enter a non-negative whole number.';
                        $data[$field] = null;
                    } else {
                        $data[$field] = $number;
                    }
                }

                if (
                    $data['armed_forces_seats'] !== null
                    && (
                        $data['total_seats'] === null
                        || $data['armed_forces_seats'] > $data['total_seats']
                    )
                ) {
                    $errors['armed_forces_seats'] =
                        'Armed Forces seats require a total and cannot exceed it.';
                }

                foreach (['lat', 'lng'] as $field) {
                    $value = $body[$field] ?? null;

                    if ($value === '' || $value === null) {
                        $data[$field] = null;
                        continue;
                    }

                    if (!is_numeric($value)) {
                        $errors[$field] = 'Pin the school location on the map.';
                        $data[$field] = null;
                        continue;
                    }

                    $data[$field] = (float) $value;
                }

                if (
                    ($data['lat'] !== null && abs($data['lat']) > 90)
                    || ($data['lng'] !== null && abs($data['lng']) > 180)
                ) {
                    $errors['lat'] = 'Pin the school location on the map.';
                }

                if (($data['lat'] === null) !== ($data['lng'] === null)) {
                    $errors['lat'] = 'Pin the school location on the map.';
                }

                if ($errors !== []) {
                    Response::json(
                        422,
                        false,
                        null,
                        'Please correct the form.',
                        $errors
                    );
                    return;
                }

                foreach (['email', 'address', 'phone'] as $field) {
                    if ($data[$field] === '') {
                        $data[$field] = null;
                    }
                }

                try {
                    // Never accept an institution ID from the browser.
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

                    if (Institution::findById($institutionId) === null) {
                        Response::json(404, false, null, 'Institution not found.');
                        return;
                    }

                    Institution::updateProfile($institutionId, $data);

                    $institution = Institution::findById($institutionId);

                    if ($institution === null) {
                        Response::json(404, false, null, 'Institution not found.');
                        return;
                    }

                    Response::json(
                        200,
                        true,
                        $institution,
                        'Institution details updated.'
                    );
                } catch (\PDOException $exception) {
                    error_log('Institution update failed: ' . $exception->getMessage());

                    Response::json(
                        500,
                        false,
                        null,
                        'Unable to save institution details. Please try again.'
                    );
                }
            }
}
