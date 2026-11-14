<?php
declare(strict_types=1);
require_once __DIR__ . '/../core/Database.php';
/** Read-only notifications belonging to applications of the authenticated applicant. */
final class ApplicantNotification
{
    /** Categorisation is a UI convenience, not an official admission state. */
    private const CATEGORY_SQL = <<<'SQL'
CASE
  WHEN LOWER(COALESCE(n.event_trigger, '')) LIKE '%appeal%' THEN 'appeals'
  WHEN LOWER(COALESCE(n.event_trigger, '')) REGEXP 'interview|result|enroll|admission|offer' THEN 'admissions'
  WHEN LOWER(COALESCE(n.event_trigger, '')) REGEXP 'application|submit|document|verify' THEN 'applications'
  ELSE 'other'
END
SQL;
    public static function validatedFilters(array $query): array
    {
        $page = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1,'max_range' => 100000]]);
        $category = $query['category'] ?? 'all';
        $period = $query['period'] ?? 'all';
        $search = $query['search'] ?? '';
        if ($page === false || !is_string($category) || !in_array($category, ['all','applications','admissions','appeals','other'], true)
            || !is_string($period) || !in_array($period, ['all','7','30','year'], true)
            || !is_string($search) || strlen($search) > 100) {
            throw new InvalidArgumentException('Invalid notification filters.');
        }
        return [(int)$page, $category, $period, trim($search)];
    }
}
