<?php
/**
 * SAMS Applicant Profile API
 *
 * Handles:
 * - retrieving profile information
 * - updating editable profile fields
 * - changing the password
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';
require_once ROOT_PATH . '/api.php';
require_once ROOT_PATH . '/db.php';

try {
    $conn = samsDbConnect();
    require_once ROOT_PATH . '/auth.php';

    $action = $_GET['action'] ?? $_POST['action'] ?? '';

    // ========================================================
    // GET PROFILE
    // ========================================================
    if (
        $_SERVER['REQUEST_METHOD'] === 'GET' &&
        $action === 'get_profile'
    ) {
        $sql = "
            SELECT
                nic,
                full_name,
                phone,
                address,
                email,
                is_active,
                created_at,
                updated_at
            FROM applicant
            WHERE id = ?
              AND is_deleted = 0
            LIMIT 1
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $applicantId);
        $stmt->execute();

        $row = $stmt
            ->get_result()
            ->fetch_assoc();

        $stmt->close();

        if (!$row) {
            samsJsonError('Profile not found.', 404);
        }

        $row['is_active'] = (int) $row['is_active'];

        $row['created_at'] = $row['created_at']
            ? date(
                'd F Y',
                strtotime((string) $row['created_at'])
            )
            : '-';

        $row['updated_at'] = $row['updated_at']
            ? date(
                'd F Y',
                strtotime((string) $row['updated_at'])
            )
            : 'Never updated';

        samsJsonSuccess($row);
    }

    // ========================================================
    // UPDATE PROFILE
    // ========================================================
    if (
        $_SERVER['REQUEST_METHOD'] === 'POST' &&
        $action === 'update_profile'
    ) {
        $fullName = trim(
            (string) ($_POST['full_name'] ?? '')
        );
        $phone = trim(
            (string) ($_POST['phone'] ?? '')
        );
        $email = trim(
            (string) ($_POST['email'] ?? '')
        );
        $address = trim(
            (string) ($_POST['address'] ?? '')
        );

        if (
            $fullName === '' ||
            $phone === '' ||
            $email === '' ||
            $address === ''
        ) {
            samsJsonError('All fields are required.', 422);
        }

        if (strlen($fullName) > 150) {
            samsJsonError('Full name is too long.', 422);
        }

        if (!preg_match('/^[0-9]{10}$/', $phone)) {
            samsJsonError(
                'Phone number must contain exactly 10 digits.',
                422
            );
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            samsJsonError('Invalid email format.', 422);
        }

        if (strlen($email) > 150 || strlen($address) > 255) {
            samsJsonError(
                'Email or address is longer than the database allows.',
                422
            );
        }

        $stmt = $conn->prepare("
            UPDATE applicant
            SET
                full_name = ?,
                phone = ?,
                email = ?,
                address = ?,
                updated_at = NOW()
            WHERE id = ?
              AND is_deleted = 0
        ");

        $stmt->bind_param(
            'ssssi',
            $fullName,
            $phone,
            $email,
            $address,
            $applicantId
        );

        $stmt->execute();
        $stmt->close();

        // Keep common session display values synchronized if login
        // stores them in the session.
        if (isset($_SESSION['applicant_name'])) {
            $_SESSION['applicant_name'] = $fullName;
        }

        if (isset($_SESSION['applicant_email'])) {
            $_SESSION['applicant_email'] = $email;
        }

        samsJsonSuccess(
            null,
            'Profile updated successfully.'
        );
    }

    // ========================================================
    // CHANGE PASSWORD
    // ========================================================
    if (
        $_SERVER['REQUEST_METHOD'] === 'POST' &&
        $action === 'change_password'
    ) {
        $currentPassword =
            (string) ($_POST['current_password'] ?? '');
        $newPassword =
            (string) ($_POST['new_password'] ?? '');
        $confirmPassword =
            (string) ($_POST['confirm_password'] ?? '');

        if (
            $currentPassword === '' ||
            $newPassword === '' ||
            $confirmPassword === ''
        ) {
            samsJsonError(
                'Passwords cannot be empty.',
                422
            );
        }

        if ($newPassword !== $confirmPassword) {
            samsJsonError(
                'New passwords do not match.',
                422
            );
        }

        if (strlen($newPassword) < 8) {
            samsJsonError(
                'New password must be at least 8 characters.',
                422
            );
        }

        $stmt = $conn->prepare("
            SELECT password_hash
            FROM applicant
            WHERE id = ?
              AND is_deleted = 0
            LIMIT 1
        ");

        $stmt->bind_param('i', $applicantId);
        $stmt->execute();

        $user = $stmt
            ->get_result()
            ->fetch_assoc();

        $stmt->close();

        if (
            !$user ||
            !password_verify(
                $currentPassword,
                (string) $user['password_hash']
            )
        ) {
            samsJsonError(
                'Incorrect current password.',
                403
            );
        }

        $newHash = password_hash(
            $newPassword,
            PASSWORD_DEFAULT
        );

        $stmt = $conn->prepare("
            UPDATE applicant
            SET
                password_hash = ?,
                updated_at = NOW()
            WHERE id = ?
        ");

        $stmt->bind_param(
            'si',
            $newHash,
            $applicantId
        );

        $stmt->execute();
        $stmt->close();

        samsJsonSuccess(
            null,
            'Password changed successfully.'
        );
    }

    samsJsonError('Invalid request action.', 400);

} catch (mysqli_sql_exception $e) {
    error_log('Profile database error: ' . $e->getMessage());
    samsJsonError('Unable to process profile data.', 500);

} catch (Throwable $e) {
    error_log('Profile error: ' . $e->getMessage());
    samsJsonError('An unexpected error occurred.', 500);
}
