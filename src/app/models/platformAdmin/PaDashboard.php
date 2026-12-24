<?php
declare(strict_types=1);

class PaDashboard
{
    public static function get(PDO $pdo, array $adminInfo, array $query): void
    {
        $countAppStmt = $pdo->prepare(
            'SELECT COUNT(DISTINCT c.id) AS total
             FROM child c
             INNER JOIN application a ON a.child_id = c.id
             WHERE c.is_deleted = 0 AND a.is_deleted = 0'
        );
        $countAppStmt->execute();
        $totalApplicants = (int) $countAppStmt->fetch()['total'];

        $countInstStmt = $pdo->prepare('SELECT COUNT(*) AS total FROM institution WHERE is_deleted = 0');
        $countInstStmt->execute();
        $totalInstitutions = (int) $countInstStmt->fetch()['total'];

        $isAllView = ($query['view'] ?? '') === 'all';
        $searchQuery = is_string($query['q'] ?? null) ? trim($query['q']) : '';

        $where = 'WHERE i.is_deleted = 0';
        $params = [];
        if ($isAllView && $searchQuery !== '') {
            $where .= ' AND (i.name LIKE :name OR i.address LIKE :address OR i.phone LIKE :phone)';
            $searchTerm = "%{$searchQuery}%";
            $params = ['name' => $searchTerm, 'address' => $searchTerm, 'phone' => $searchTerm];
        }

        $perPage = $isAllView ? 20 : 5;
        $totalPages = 1;
        if ($isAllView) {
            $count = $pdo->prepare("SELECT COUNT(*) FROM institution i {$where}");
            $count->execute($params);
            $totalPages = max(1, (int) ceil((int) $count->fetchColumn() / $perPage));
        }
        $requestedPage = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT) ?: 1;
        $page = min($totalPages, max(1, $requestedPage));
        $offset = ($page - 1) * $perPage;

        $stmt = $pdo->prepare("
            SELECT i.institution_id, i.name, i.address, i.phone, i.total_seats,
                   COUNT(DISTINCT CASE WHEN a.is_deleted = 0 THEN ip.application_id END) AS applicants_count
            FROM institution i
            LEFT JOIN institution_preference ip ON i.institution_id = ip.institution_id
            LEFT JOIN application a ON a.application_id = ip.application_id
            {$where}
            GROUP BY i.institution_id, i.name, i.address, i.phone, i.total_seats
            ORDER BY applicants_count DESC, i.name ASC, i.institution_id ASC
            LIMIT {$perPage} OFFSET {$offset}
        ");
        $stmt->execute($params);
        $institutions = $stmt->fetchAll();

        Response::json(200, true, [
            'admin' => $adminInfo,
            'total_applicants' => $totalApplicants,
            'total_institutions' => $totalInstitutions,
            'is_all_view' => $isAllView,
            'search_query' => $searchQuery,
            'page' => $page,
            'total_pages' => $totalPages,
            'institutions' => $institutions,
        ], 'Dashboard data retrieved.');
    }
}
