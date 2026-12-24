<?php
declare(strict_types=1);

require_once __DIR__ . '/PaAdmissionRound.php';

class PaGlobalRules
{
    private static function categories(PDO $pdo, int $templateId, bool $lock = false): array
    {
        $sql = 'SELECT c.id, c.name, c.percentage
                FROM category c
                JOIN form f ON f.form_id = c.form_id
                JOIN application_template t ON t.id = f.application_template_id
                WHERE t.id = ? AND t.is_deleted = 0 AND f.is_deleted = 0 AND c.is_deleted = 0
                ORDER BY c.id';
        $stmt = $pdo->prepare($sql . ($lock ? ' FOR UPDATE' : ''));
        $stmt->execute([$templateId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function get(PDO $pdo): void
    {
        try {
            $round = PaAdmissionRound::summary($pdo);
            if (!$round || !$round['application_template_id']) {
                Response::json(409, false, null, 'No application template is assigned to the current round.');
                return;
            }
            Response::json(200, true, [
                'admission_round_id' => $round['admission_round_id'],
                'categories' => self::categories($pdo, (int) $round['application_template_id']),
            ], 'Quotas loaded.');
        } catch (PDOException $error) {
            error_log('SAMS quota load failed: ' . $error->getMessage());
            Response::json(500, false, null, 'Could not load category quotas.');
        }
    }

    // Compare hundredths of a percent so decimal allocations total exactly 100.00.
    private static function percentage(mixed $value): int
    {
        if (!is_string($value) || !preg_match('/\A[0-9]{1,3}(?:\.[0-9]{1,2})?\z/', $value)
            || (float) $value > 100) {
            throw new DomainException('Enter a percentage from 0 to 100 with up to two decimal places.', 422);
        }
        return (int) round((float) $value * 100);
    }

    public static function save(PDO $pdo, array $input): void
    {
        PaAdmissionRound::change($pdo, $input, function (array $round, string $today) use ($pdo, $input): array {
            if (PaAdmissionRound::rulesLocked($round, $today)) {
                throw new DomainException('Quotas are locked because the eligibility cutoff has passed.', 409);
            }

            $templateId = (int) $round['application_template_id'];
            $template = $pdo->prepare('SELECT id FROM application_template WHERE id = ? AND is_deleted = 0 FOR UPDATE');
            $template->execute([$templateId]);
            if (!$template->fetchColumn()) {
                throw new DomainException('The current application template is unavailable.', 409);
            }
            $categories = self::categories($pdo, $templateId, true);
            $quotas = $input['quota'] ?? [];
            if (!is_array($quotas) || count($quotas) !== count($categories)
                || array_diff(array_column($categories, 'id'), array_keys($quotas))) {
                throw new DomainException('The categories have changed. Reload the page and try again.', 409);
            }
            $total = array_sum(array_map([self::class, 'percentage'], $quotas));
            $adding = isset($input['new_name']) || isset($input['new_percentage']);
            if ($adding) {
                $name = is_string($input['new_name'] ?? null) ? trim($input['new_name']) : '';
                if (!preg_match('/\A[^\p{Cc}]{1,100}\z/u', $name) || !preg_match('/\S/u', $name)) {
                    throw new DomainException('Enter a category name of 1 to 100 characters.', 422);
                }
                foreach ($categories as $category) {
                    if (preg_match('/\A' . preg_quote($category['name'], '/') . '\z/iu', $name)) {
                        throw new DomainException('That category already exists.', 422);
                    }
                }
                $total += self::percentage($input['new_percentage'] ?? null);
            }
            if ($total !== 10000) {
                throw new DomainException('Quota percentages must add up to exactly 100%.', 422);
            }

            $update = $pdo->prepare('UPDATE category SET percentage = ?, updated_at = NOW() WHERE id = ?');
            foreach ($quotas as $id => $value) {
                $update->execute([$value, $id]);
            }
            if ($adding) {
                // Each category needs a form in this template, even before questions are added.
                $form = $pdo->prepare('INSERT INTO form (name, application_template_id, created_at, updated_at)
                                       VALUES (?, ?, NOW(), NOW())');
                $form->execute([$name, $templateId]);
                $insert = $pdo->prepare('INSERT INTO category (name, percentage, form_id, created_at, updated_at)
                                         VALUES (?, ?, ?, NOW(), NOW())');
                $insert->execute([$name, $input['new_percentage'], $pdo->lastInsertId()]);
            }
            return ['categories' => self::categories($pdo, $templateId)];
        }, 'Category quotas saved.');
    }
}
