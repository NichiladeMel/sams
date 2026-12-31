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
    /** Server pagination prevents unbounded notification payloads. */
    public static function listForApplicant(int $applicantId, array $filters): array
    {
        [$page, $category, $period, $search] = self::validatedFilters($filters);
        $pdo = Database::connect();
        $where = ['ac.applicant_id = :applicant_id', 'a.is_deleted = FALSE',
                  'c.is_deleted = FALSE', 'ap.is_deleted = FALSE', 'ap.is_active = TRUE'];
        $bind = ['applicant_id' => $applicantId];
        if ($category !== 'all') {
            $where[] = '(' . self::CATEGORY_SQL . ') = :category';
            $bind['category'] = $category;
        }
        if ($period === '7' || $period === '30') {
            $where[] = 'n.timestamp >= DATE_SUB(NOW(), INTERVAL ' . ($period === '7' ? '7' : '30') . ' DAY)';
            $where[] = 'n.timestamp <= NOW()';
        } elseif ($period === 'year') {
            $where[] = 'YEAR(n.timestamp) = YEAR(CURRENT_DATE)';
        }
        if ($search !== '') {
            $where[] = '(n.message LIKE :search1 OR n.event_trigger LIKE :search2 OR c.first_name LIKE :search3 OR c.last_name LIKE :search4)';
            foreach (['search1','search2','search3','search4'] as $key) {
                $bind[$key] = '%' . addcslashes($search, '\\%_') . '%';
            }
        }
        $from = ' FROM notification_log n INNER JOIN application a ON a.application_id = n.application_id
            INNER JOIN child c ON c.id = a.child_id
            INNER JOIN applicant_child ac ON ac.child_id = c.id
            INNER JOIN applicant ap ON ap.id = ac.applicant_id
            WHERE ' . implode(' AND ', $where);
        $count = $pdo->prepare('SELECT COUNT(*)' . $from);
        foreach ($bind as $key => $value) $count->bindValue(':' . $key, $value);
        $count->execute();
        $total = (int)$count->fetchColumn();
        $limit = 20;
        $pages = max(1, (int)ceil($total / $limit));
        if ($page > $pages) $page = $pages;
        $sql = 'SELECT n.id AS notification_id, n.application_id, n.timestamp AS recorded_at,
            n.event_trigger, n.message, c.first_name, c.last_name, ' . self::CATEGORY_SQL . ' AS category'
            . $from . ' ORDER BY n.timestamp DESC, n.id DESC LIMIT :limit OFFSET :offset';
        $stmt = $pdo->prepare($sql);
        foreach ($bind as $key => $value) $stmt->bindValue(':' . $key, $value);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['notification_id'] = (int)$row['notification_id'];
            $row['application_id'] = (int)$row['application_id'];
        }
        unset($row);
        return ['items' => $rows, 'page' => $page, 'page_count' => $pages,
                'total' => $total, 'page_size' => $limit,
                'notice' => 'Messages are recorded events. Read/unread status is not stored.'];
    }

    public static function validatedFilters(array $query): array
    {
        $page = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1,'max_range' => 100000]]);
        $category = $query['category'] ?? 'all';
        $period = $query['period'] ?? 'all';
        $search = $query['search'] ?? '';
        if ($page === false || !is_string($category) || !in_array($category, ['all','applications','admissions','appeals','other'], true)
            || !is_string($period) || !in_array($period, ['all','7','30','year'], true)
            || !is_string($search) || strlen($search) > 100
            || preg_match('//u', $search) !== 1) {
            throw new InvalidArgumentException('Invalid notification filters.');
        }
        return [(int)$page, $category, $period, trim($search)];
    }
}
