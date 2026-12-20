<?php
declare(strict_types=1);

require_once __DIR__ . '/PaAdmissionCycle.php';

class PaGlobalRules
{
    private const FIELDS = [
        'quota_proximity',
        'quota_past_pupils',
        'quota_siblings',
        'quota_staff',
        'quota_transferred',
        'quota_abroad_returnee',
    ];

    public static function get(PDO $pdo): void
    {
        try {
            $columns = implode(', ', self::FIELDS);
            $rules = $pdo->query("SELECT $columns FROM global_rules WHERE id = 1")->fetch();
        } catch (PDOException $error) {
            error_log('SAMS global rules load failed: ' . $error->getMessage());
            Response::json(500, false, null, 'Could not load global rules.');
            return;
        }

        if (!$rules) {
            Response::json(500, false, null, 'The default global rules are missing from the database.');
            return;
        }

        Response::json(200, true, array_map('intval', $rules), 'Global rules loaded.');
    }

    public static function save(PDO $pdo, array $input): void
    {
        $values = [];
        foreach (self::FIELDS as $field) {
            $value = $input[$field] ?? '';
            if (!is_string($value) || !ctype_digit($value) || (int) $value > 100) {
                Response::json(422, false, null, 'Enter a whole number from 0 to 100 for each quota.');
                return;
            }
            $values[$field] = (int) $value;
        }

        if (array_sum($values) !== 100) {
            Response::json(422, false, null, 'Quota percentages must add up to exactly 100%.');
            return;
        }

        PaAdmissionCycle::change($pdo, $input, function (array $cycle, string $today) use ($pdo, $values): array {
            if (PaAdmissionCycle::quotaLocked($cycle, $today)) {
                throw new DomainException('Quotas are locked because the eligibility cut-off has passed.', 409);
            }

            $assignments = [];
            foreach (self::FIELDS as $field) {
                $assignments[] = "$field = :$field";
            }
            $update = $pdo->prepare('UPDATE global_rules SET ' . implode(', ', $assignments) . ' WHERE id = 1');
            $update->execute($values);
            if ($update->rowCount() === 0 && !$pdo->query('SELECT id FROM global_rules WHERE id = 1')->fetchColumn()) {
                throw new DomainException('The default global rules are missing from the database.', 500);
            }

            return $values;
        }, 'Global rules saved.');
    }
}
