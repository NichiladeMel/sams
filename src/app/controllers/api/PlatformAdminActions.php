<?php
/**
 * JSON action handlers used by PlatformAdminApiController.
 * The PHP page views contain only UI markup.
 *
 * All requests come in as:
 *   /api/platform/admin?action=xxxx
 *
 * and always respond with JSON in the shape:
 *   { "success": true|false, "data": ..., "message": "..." }
 */

declare(strict_types=1);

require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../core/Response.php';

//
// AUTHENTICATION — must be logged in as a platform admin
//

function paRequireAdmin(PDO $pdo, int $officialUserId): array
{
    $stmt = $pdo->prepare(
        'SELECT ou.name
         FROM official_user ou
         JOIN platform_admin pa ON pa.id = ou.id AND pa.role_id = ou.role_id
         WHERE ou.id = :id AND ou.is_deleted = 0 AND ou.is_active = 1'
    );
    $stmt->execute(['id' => $officialUserId]);
    $admin = $stmt->fetch();

    if (!$admin) {
        Response::json(403, false, null, 'Active platform admin access is required.');
        exit;
    }

    return $admin;
}

function paAvatarInitials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $initials = '';
    foreach ($parts as $part) {
        if ($part !== '') {
            $characters = preg_split('//u', $part, -1, PREG_SPLIT_NO_EMPTY);
            $initials .= strtoupper($characters[0] ?? '');
        }
    }
    return implode('', array_slice(preg_split('//u', $initials, -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 2)) ?: 'PA';
}

$pdo = Database::connect();
header('Cache-Control: no-store');
$admin = paRequireAdmin($pdo, (int) $payload['sub']);

//
// ROUTE ON action
//

$action = $_GET['action'] ?? $_POST['action'] ?? '';
if (!is_string($action)) {
    Response::json(400, false, null, 'Invalid action.');
    return;
}
$methods = [
    'whoami' => 'GET', 'dashboard' => 'GET', 'global_rules_get' => 'GET',
    'onboard_institution' => 'POST', 'manage_search' => 'POST',
    'manage_update' => 'POST', 'manage_delete' => 'POST',
    'global_rules_save' => 'POST', 'run_deduplication' => 'POST',
];
if (isset($methods[$action]) && $_SERVER['REQUEST_METHOD'] !== $methods[$action]) {
    Response::json(405, false, null, 'Method not allowed.');
    return;
}


switch ($action) {

    case 'whoami':
    case 'dashboard':
        $adminInfo = [
            'name' => $admin['name'],
            'role_label' => 'Platform Admin',
            'avatar_initials' => paAvatarInitials($admin['name']),
        ];

        if ($action === 'whoami') {
            Response::json(200, true, $adminInfo, 'OK');
        } else {
            paHandleDashboard($pdo, $adminInfo);
        }
        break;

    // --------------------------------------------------------
    // Onboard Institution
    // --------------------------------------------------------
    case 'onboard_institution':
        require_once __DIR__ . '/../../models/platformAdmin/PaOnboardInstitution.php';
        PaOnboardInstitution::onboard($pdo, $_POST);
        break;

    // --------------------------------------------------------
    // Manage Institutions
    // --------------------------------------------------------
    case 'manage_search':
    case 'manage_update':
    case 'manage_delete':
        require_once __DIR__ . '/../../models/platformAdmin/PaManageInstitutions.php';
        $manageMethods = [
            'manage_search' => 'search',
            'manage_update' => 'update',
            'manage_delete' => 'delete',
        ];
        PaManageInstitutions::{$manageMethods[$action]}($pdo, $_POST);
        break;

    // --------------------------------------------------------
    // Global Rules
    // --------------------------------------------------------
    case 'global_rules_get':
        paHandleGlobalRulesGet();
        break;

    case 'global_rules_save':
        paHandleGlobalRulesSave();
        break;

    // --------------------------------------------------------
    // Deduplication
    // --------------------------------------------------------
    case 'run_deduplication':
        paHandleRunDeduplication();
        break;

    default:
        Response::json(404, false, null, 'Unknown action.');
        break;
}

//
//     ACTION HANDLERS
//

function paHandleDashboard(PDO $pdo, array $adminInfo): void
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

    $isAllView = isset($_GET['view']) && $_GET['view'] === 'all';
    $searchQuery = isset($_GET['q']) ? trim((string) $_GET['q']) : '';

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
    $page = min($totalPages, max(1, (int) ($_GET['page'] ?? 1)));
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

function paHandleGlobalRulesGet(): void
{
    // !! STUDY NOTE !!
    // No global_rules table exists yet in schema.sql, so these are
    // fixed defaults matching the original static form. Once a
    // table is added, replace this with a real SELECT.
    Response::json(200, true, [
        'quota_proximity' => 50,
        'quota_past_pupils' => 25,
        'quota_siblings' => 15,
        'quota_staff' => 5,
        'quota_transferred' => 4,
        'quota_returnee' => 1,
    ], 'OK');
}

function paHandleGlobalRulesSave(): void
{
    $fields = [
        'quota_proximity',
        'quota_past_pupils',
        'quota_siblings',
        'quota_staff',
        'quota_transferred',
        'quota_returnee',
    ];

    $values = [];
    $sum = 0;
    foreach ($fields as $field) {
        $value = (int) ($_POST[$field] ?? 0);
        $values[$field] = $value;
        $sum += $value;
    }

    if ($sum !== 100) {
        Response::json(422, false, null, 'Quota percentages must add up to exactly 100%.');
        return;
    }

    // The schema has no global rules table, so report the missing backend honestly.
    Response::json(501, false, $values, 'Global rules cannot be saved yet. No global rules storage exists.');
}

function paHandleRunDeduplication(): void
{
    // No deduplication routine exists yet. Do not claim that work was queued.
    Response::json(501, false, null, 'Deduplication is not available yet. No process was started.');
}
