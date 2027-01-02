<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Database.php';

class Institution
{
    public static function findById(int $institutionId): ?array
    {
        $pdo = Database::connect();

        $stmt = $pdo->prepare(
            'SELECT institution_id, name, email, address, phone,
                    applications_editable_period, total_seats,
                    armed_forces_seats, lat, lng
             FROM institution
             WHERE institution_id = :institution_id
               AND is_deleted = 0
             LIMIT 1'
        );

        $stmt->execute([
            'institution_id' => $institutionId,
        ]);

        $institution = $stmt->fetch();

        return $institution ?: null;
    }

    public static function updateProfile(
        int $institutionId,
        array $data
    ): void {
        $pdo = Database::connect();

        $stmt = $pdo->prepare(
            'UPDATE institution
             SET name = :name,
                 email = :email,
                 address = :address,
                 phone = :phone,
                 total_seats = :total_seats,
                 armed_forces_seats = :armed_forces_seats,
                 lat = :lat,
                 lng = :lng,
                 updated_at = NOW()
             WHERE institution_id = :institution_id
               AND is_deleted = 0'
        );

        $stmt->execute([
            'name' => $data['name'],
            'email' => $data['email'],
            'address' => $data['address'],
            'phone' => $data['phone'],
            'total_seats' => $data['total_seats'],
            'armed_forces_seats' => $data['armed_forces_seats'],
            'lat' => $data['lat'],
            'lng' => $data['lng'],
            'institution_id' => $institutionId,
        ]);
    }
}