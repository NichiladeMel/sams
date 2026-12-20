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
    'admission_dates_save' => 'POST', 'admission_cycle_rollover' => 'POST',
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
            require_once __DIR__ . '/../../models/platformAdmin/PaDashboard.php';
            PaDashboard::get($pdo, $adminInfo, $_GET);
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
    case 'admission_dates_save':
        require_once __DIR__ . '/../../models/platformAdmin/PaAdmissionCycle.php';
        PaAdmissionCycle::saveDates($pdo, $_POST);
        break;

    case 'admission_cycle_rollover':
        require_once __DIR__ . '/../../models/platformAdmin/PaAdmissionCycle.php';
        PaAdmissionCycle::rollOver($pdo, $_POST);
        break;

    case 'global_rules_get':
        require_once __DIR__ . '/../../models/platformAdmin/PaGlobalRules.php';
        PaGlobalRules::get($pdo);
        break;

    case 'global_rules_save':
        require_once __DIR__ . '/../../models/platformAdmin/PaGlobalRules.php';
        PaGlobalRules::save($pdo, $_POST);
        break;

    // --------------------------------------------------------
    // Deduplication
    // --------------------------------------------------------
    case 'run_deduplication':
        Response::json(501, false, null, 'Deduplication is not available yet. No process was started.');
        break;

    default:
        Response::json(404, false, null, 'Unknown action.');
        break;
}
