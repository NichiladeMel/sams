<?php
declare(strict_types=1);

class AuthController
{
    public function register(): void
    {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];

        $nic = trim((string)($body['nic'] ?? ''));
        $fullName = trim((string)($body['fullName'] ?? ''));
        $phone = trim((string)($body['phone'] ?? ''));
        $address = trim((string)($body['address'] ?? ''));
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');

        $errors = [];

        if (!preg_match('/^([0-9]{9}[VvXx]|[0-9]{12})$/', $nic)) {
            $errors['nic'] = 'Invalid NIC format.';
        }
        if ($fullName === '') {
            $errors['fullName'] = 'Full name is required.';
        }
        if (!preg_match('/^(07[0-9]{8}$/', $phone)) {
            $errors['phone'] = 'Invalid mobile number format.';
        }
        if ($address === '') {
            $errors['address'] = 'Address is required.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Invalid email format.';
        }
        if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)){
            $errors['password'] = 'Password must be atleast 8 characters including both letters and numbers'
        }

        if (!empty($errors)) {
            Response::json(422, false, null, 'Validation failed.', $errors);
            return;
        }

        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $now = date('Y-m-d H:i:s');

        $pdo = Database::connect();

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO applicant (nic, full_name, phone, address, email, password_hash, is_active, is_deleted, created_at, updated_at)
                VALUES (:nic, :full_name, :phone, :address, :email, :password_hash, TRUE, FALSE, :created_at, :updated_at'
            );
            $stmt->execute([
                'nic' => $nic,
                'full_name' => $fullName,
                'phone' => $phone,
                'address' => $address,
                'email' => $email !== '' ? $email: null,
                'password_hash' => $passwordHash,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                Response::json(409, false, null, 'An account with this NIC already exists.');
                return;
            }
            Response::json(500, false, null, 'Registration failed. Please try again.');
            return;
        }

        Response::json(201, true, null, 'Account created successfully.')
    }
}
?>