<?php
declare(strict_types=1);
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/Applicant.php';
require_once __DIR__ . '/ApplicantContactVerification.php';
/** Applicant account data: personal fields only; no shared official-user mutations. */
final class ApplicantProfile
{
    /** Mirrors Applicant registration constraints, not user-controllable identity status. */
    public static function validateUpdate(array $input): array
    {
        $name = $input['full_name'] ?? null;
        $address = $input['address'] ?? null;
        $email = $input['email'] ?? '';
        $phone = $input['phone'] ?? '';
        if (!is_string($name) || !is_string($address) || !is_string($email) || !is_string($phone)) {
            throw new InvalidArgumentException('Invalid profile field types.');
        }
        foreach ([$name, $address, $phone, $email] as $value) {
            if (preg_match('//u', $value) !== 1) {
                throw new InvalidArgumentException('Profile details must use valid UTF-8 text.');
            }
        }
        $name = trim($name); $address = trim($address);
        $phone = trim($phone); $email = trim($email);
        if ($name === '' || strlen($name) > 150 || $address === '' || strlen($address) > 255) {
            throw new InvalidArgumentException('Full name and address are required and must fit database limits.');
        }
        if ($phone !== '' && !preg_match('/^07[0-9]{8}$/D', $phone)) {
            throw new InvalidArgumentException('Enter a valid 10-digit Sri Lankan mobile number.');
        }
        if ($email === '' || strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Enter a valid email address (up to 150 bytes).');
        }
        return [$name, $phone !== '' ? $phone : null, $email, $address];
    }

    /**
     * Updates name/phone/address immediately. An email change is never written directly: a
     * confirmation OTP is sent to the new address, and the applicant row keeps the old,
     * already-verified email until confirmEmailChange() succeeds.
     */
    public static function update(int $applicantId, array $input): ?array
    {
        [$name, $phone, $email, $address] = self::validateUpdate($input);
        $pdo = Database::connect();
        try {
            $pdo->beginTransaction();
            $locked = $pdo->prepare('SELECT email, phone FROM applicant
                WHERE id = :id AND is_deleted = FALSE AND is_active = TRUE LIMIT 1 FOR UPDATE');
            $locked->execute(['id' => $applicantId]);
            $old = $locked->fetch(PDO::FETCH_ASSOC);
            if ($old === false) { $pdo->rollBack(); return null; }

            $emailChangeRequested = ($old['email'] ?? null) !== $email;
            $changedPhone = ($old['phone'] ?? null) !== $phone;

            $query = $pdo->prepare('UPDATE applicant SET full_name = :name, phone = :phone, address = :address,
                phone_verified_at = CASE WHEN :changed_phone = 1 THEN NULL ELSE phone_verified_at END,
                updated_at = NOW() WHERE id = :id AND is_deleted = FALSE AND is_active = TRUE');
            $query->execute(['name' => $name, 'phone' => $phone,
                'address' => $address, 'changed_phone' => (int)$changedPhone, 'id' => $applicantId]);

            if ($changedPhone) {
                $expire = $pdo->prepare("UPDATE applicant_contact_verification
                    SET expires_at = DATE_SUB(NOW(), INTERVAL 1 SECOND)
                    WHERE applicant_id = :id AND contact_type = 'phone'
                      AND verified_at IS NULL AND expires_at > NOW()");
                $expire->execute(['id' => $applicantId]);
            }

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }

        if ($emailChangeRequested) {
            if (Applicant::emailExists($email)) {
                throw new InvalidArgumentException('An account with this email address already exists.');
            }
            // Avoid re-sending a code for a double-submit of the same still-pending new address;
            // any unrelated older code (e.g. the registration OTP) must not block a fresh request.
            if (ApplicantContactVerification::pendingValue($applicantId, 'email') !== $email) {
                ApplicantContactVerification::issue($applicantId, 'email', $email, $email);
            }
        }

        return self::find($applicantId);
    }

    /** Confirms a pending email change with its OTP and writes the new email as already verified. */
    public static function confirmEmailChange(int $applicantId, string $code): ?array
    {
        $result = ApplicantContactVerification::attemptVerify($applicantId, 'email', $code);
        if (!$result['ok']) {
            throw new InvalidArgumentException(
                $result['reason'] === 'expired'
                    ? 'This code has expired or is no longer valid. Request a new one.'
                    : 'Incorrect verification code.'
            );
        }

        $pendingEmail = $result['pendingValue'];
        if ($pendingEmail === null) {
            throw new InvalidArgumentException('No pending email change to confirm.');
        }

        $pdo = Database::connect();
        try {
            $stmt = $pdo->prepare('UPDATE applicant SET email = :email, email_verified_at = NOW(), updated_at = NOW()
                WHERE id = :id AND is_deleted = FALSE AND is_active = TRUE');
            $stmt->execute(['email' => $pendingEmail, 'id' => $applicantId]);
        } catch (\PDOException $exception) {
            if ($exception->getCode() === '23000') {
                throw new InvalidArgumentException('An account with this email address already exists.');
            }
            throw $exception;
        }

        return self::find($applicantId);
    }

    public static function find(int $applicantId): ?array
    {
        $pdo = Database::connect();
        $query = $pdo->prepare('SELECT id, nic, full_name, phone, email, address,
            verification_status, email_verified_at, phone_verified_at,
            is_active, created_at, updated_at FROM applicant
            WHERE id = :id AND is_deleted = FALSE AND is_active = TRUE LIMIT 1');
        $query->execute(['id' => $applicantId]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        if ($row === false) return null;
        $row['id'] = (int)$row['id'];
        $row['is_active'] = (bool)$row['is_active'];
        $row['pending_email'] = ApplicantContactVerification::pendingValue($applicantId, 'email');
        $row['email_change_pending'] = $row['pending_email'] !== null;
        return $row;
    }
}
