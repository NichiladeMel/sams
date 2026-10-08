<?php
/**
 * ============================================================
 * SAMS - Platform Admin Controller
 * ============================================================
 *
 * This is the ONLY file in the platform-admin folder that talks
 * to the database or contains business logic. The .html files
 * are UI-only, and platform-admin.js only calls the actions
 * below over fetch() and paints the response into the page.
 *
 * All requests come in as:
 *   platform-admin-controller.php?action=xxxx
 *
 * and always respond with JSON in the shape:
 *   { "success": true|false, "data": ..., "message": "..." }
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../api/lib/response.php';
require_once __DIR__ . '/../../../api/lib/jwt.php';

header('Content-Type: application/json');

// ============================================================
// 1. AUTHENTICATION — must be logged in as a platform_admin
// ============================================================

/**
 * !! DEVELOPMENT ONLY !!
 * Flip this to false once real platform_admin accounts are
 * seeded and every request goes through the login page first.
 * When true, request 1 (id = 1) is used instead of reading the
 * auth_token cookie, mirroring how the applicant guard's
 * SAMS_DEV_AUTH_BYPASS flag works.
 */
define('PA_DEV_AUTH_BYPASS', true);

function paRequireAdmin(PDO $pdo): array
{
    if (PA_DEV_AUTH_BYPASS === true) {
        $stmt = $pdo->prepare(
            'SELECT id, name, email, phone
             FROM official_user
             WHERE id = 1 AND is_deleted = 0 AND is_active = 1
             LIMIT 1'
        );
        $stmt->execute();
        $admin = $stmt->fetch();

        if (!$admin) {
            Response::json(500, false, null, 'No platform admin account found. Check your seed data.');
            exit;
        }

        return $admin;
    }

    // Real path: verify the JWT cookie set by AuthController::login()
    // and confirm the "platform_admin" role is present, exactly like
    // the applicant frontend checks its session before rendering data.
    $token = $_COOKIE['auth_token'] ?? null;
    if ($token === null) {
        Response::json(401, false, null, 'Not authenticated.');
        exit;
    }

    $jwtSecret = getenv('JWT_SECRET');
    if ($jwtSecret === false) {
        Response::json(500, false, null, 'Server misconfiguration.');
        exit;
    }

    $payload = Jwt::decode($token, $jwtSecret);
    if ($payload === null) {
        Response::json(401, false, null, 'Invalid or expired session.');
        exit;
    }

    $roles = $payload['roles'] ?? [];
    if (!in_array('platform_admin', $roles, true)) {
        Response::json(403, false, null, 'Platform admin access required.');
        exit;
    }

    $stmt = $pdo->prepare(
        'SELECT id, name, email, phone
         FROM official_user
         WHERE id = :id AND is_deleted = 0 AND is_active = 1
         LIMIT 1'
    );
    $stmt->execute(['id' => $payload['sub']]);
    $admin = $stmt->fetch();

    if (!$admin) {
        Response::json(401, false, null, 'Account could not be found. Please log in again.');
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
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }
    }
    return mb_substr($initials, 0, 2) ?: 'PA';
}

$pdo = Database::connect();
$admin = paRequireAdmin($pdo);

$adminInfo = [
    'name' => $admin['name'],
    'role_label' => 'Platform Admin',
    'avatar_initials' => paAvatarInitials($admin['name']),
];

// ============================================================
// 2. ROUTE ON action
// ============================================================

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {

    // --------------------------------------------------------
    // Shared: who's logged in (used by every page's topbar)
    // --------------------------------------------------------
    case 'whoami':
        Response::json(200, true, $adminInfo, 'OK');
        break;

    // --------------------------------------------------------
    // Dashboard
    // --------------------------------------------------------
    case 'dashboard':
        paHandleDashboard($pdo, $adminInfo);
        break;

    // --------------------------------------------------------
    // Onboard Institution
    // --------------------------------------------------------
    case 'onboard_institution':
        paHandleOnboardInstitution($pdo, $adminInfo);
        break;

    // --------------------------------------------------------
    // Manage Institutions
    // --------------------------------------------------------
    case 'manage_search':
        paHandleManageSearch($pdo);
        break;

    case 'manage_update':
        paHandleManageUpdate($pdo);
        break;

    case 'manage_delete':
        paHandleManageDelete($pdo);
        break;

    // --------------------------------------------------------
    // Global Rules
    // --------------------------------------------------------
    case 'global_rules_get':
        paHandleGlobalRulesGet();
        break;

    case 'global_rules_save':
        paHandleGlobalRulesSave($pdo);
        break;

    // --------------------------------------------------------
    // Deduplication
    // --------------------------------------------------------
    case 'run_deduplication':
        paHandleRunDeduplication($pdo);
        break;

    default:
        Response::json(404, false, null, 'Unknown action.');
        break;
}

// ============================================================
// 3. ACTION HANDLERS
// ============================================================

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

    $perPage = 20;
    $page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
    $offset = ($page - 1) * $perPage;

    $sql = "
        SELECT
            i.institution_id,
            i.name,
            i.address,
            i.phone,
            i.total_seats,
            COUNT(DISTINCT CASE WHEN a.is_deleted = 0 THEN ip.application_id END) AS applicants_count
        FROM institution i
        LEFT JOIN institution_preference ip ON i.institution_id = ip.institution_id
        LEFT JOIN application a ON a.application_id = ip.application_id
        WHERE i.is_deleted = 0
    ";

    $params = [];

    if ($isAllView && $searchQuery !== '') {
        $searchTerm = "%{$searchQuery}%";
        $sql .= ' AND (i.name LIKE :q1 OR i.address LIKE :q2 OR i.phone LIKE :q3)';
        $params[':q1'] = $searchTerm;
        $params[':q2'] = $searchTerm;
        $params[':q3'] = $searchTerm;
    }

    $sql .= ' GROUP BY i.institution_id, i.name, i.address, i.phone, i.total_seats
              ORDER BY applicants_count DESC, i.name ASC';

    if ($isAllView) {
        $sql .= ' LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset;
    } else {
        $sql .= ' LIMIT 5';
    }

    $instStmt = $pdo->prepare($sql);
    $instStmt->execute($params);
    $institutions = $instStmt->fetchAll();

    $totalInstitutionsForView = $totalInstitutions;
    if ($isAllView) {
        $countSql = 'SELECT COUNT(*) AS total FROM institution i WHERE i.is_deleted = 0';
        $countParams = [];
        if ($searchQuery !== '') {
            $searchTerm = "%{$searchQuery}%";
            $countSql .= ' AND (i.name LIKE :cq1 OR i.address LIKE :cq2 OR i.phone LIKE :cq3)';
            $countParams[':cq1'] = $searchTerm;
            $countParams[':cq2'] = $searchTerm;
            $countParams[':cq3'] = $searchTerm;
        }
        $countViewStmt = $pdo->prepare($countSql);
        $countViewStmt->execute($countParams);
        $totalInstitutionsForView = (int) $countViewStmt->fetch()['total'];
    }
    $totalPages = max(1, (int) ceil($totalInstitutionsForView / $perPage));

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

function paHandleOnboardInstitution(PDO $pdo, array $adminInfo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        Response::json(200, true, ['admin' => $adminInfo], 'OK');
        return;
    }

    $institutionName = trim((string) ($_POST['institution_name'] ?? ''));
    $adminNameInput = trim((string) ($_POST['admin_name'] ?? ''));
    $adminEmail = trim((string) ($_POST['admin_email'] ?? ''));
    $adminNic = trim((string) ($_POST['admin_nic'] ?? ''));

    if ($institutionName === '' || $adminNameInput === '' || $adminEmail === '' || $adminNic === '') {
        Response::json(422, false, null, 'All fields are required.');
        return;
    }
    if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        Response::json(422, false, null, 'Please enter a valid email address.');
        return;
    }
    if (!preg_match('/@gmail\.com$/i', $adminEmail)) {
        Response::json(422, false, null, 'Institution admin email must be a Gmail address (@gmail.com).');
        return;
    }

    try {
        $pdo->beginTransaction();

        $instStmt = $pdo->prepare(
            'INSERT INTO institution (name, is_deleted, created_at, updated_at)
             VALUES (:name, 0, NOW(), NOW())'
        );
        $instStmt->execute([':name' => $institutionName]);
        $newInstitutionId = (int) $pdo->lastInsertId();

        $generatedPassword = bin2hex(random_bytes(5));
        $passwordHash = password_hash($generatedPassword, PASSWORD_DEFAULT);

        $userStmt = $pdo->prepare(
            'INSERT INTO official_user
                (nic, name, email, role_id, is_active, password_hash, is_deleted, created_at, updated_at)
             VALUES
                (:nic, :name, :email, 1, 1, :password_hash, 0, NOW(), NOW())'
        );
        $userStmt->execute([
            ':nic' => $adminNic,
            ':name' => $adminNameInput,
            ':email' => $adminEmail,
            ':password_hash' => $passwordHash,
        ]);
        $newOfficialUserId = (int) $pdo->lastInsertId();

        $linkStmt = $pdo->prepare(
            'INSERT INTO institution_admin (id, role_id, institution_id)
             VALUES (:id, 1, :institution_id)'
        );
        $linkStmt->execute([
            ':id' => $newOfficialUserId,
            ':institution_id' => $newInstitutionId,
        ]);

        $pdo->commit();

        Response::json(200, true, [
            'generated_password' => $generatedPassword,
        ], 'Institution and admin account created successfully.');
    } catch (\PDOException $e) {
        $pdo->rollBack();
        error_log('SAMS onboarding failed: ' . $e->getMessage());
        Response::json(500, false, null, 'Something went wrong while saving. Please try again.');
    }
}

function paHandleManageSearch(PDO $pdo): void
{
    $searchInstName = trim((string) ($_POST['search_inst_name'] ?? ''));
    $searchAdminName = trim((string) ($_POST['search_admin_name'] ?? ''));
    $searchAdminNic = trim((string) ($_POST['search_admin_nic'] ?? ''));

    if ($searchInstName === '' || $searchAdminName === '' || $searchAdminNic === '') {
        Response::json(422, false, null, 'Please fill in all three search criteria.');
        return;
    }
    if (mb_strlen($searchAdminName) < 3) {
        Response::json(422, false, null, 'Institution Admin Name must contain at least 3 characters.');
        return;
    }

    $stmt = $pdo->prepare(
        'SELECT i.institution_id, i.name AS inst_name, i.address, i.phone, i.total_seats,
                ou.id AS admin_id, ou.name AS admin_name, ou.email AS admin_email, ou.nic AS admin_nic
         FROM institution i
         JOIN institution_admin ia ON i.institution_id = ia.institution_id
         JOIN official_user ou ON ia.id = ou.id
         WHERE i.is_deleted = 0 AND ou.is_deleted = 0
           AND i.name = :exact_inst
           AND ou.name LIKE :like_admin
           AND ou.nic = :exact_nic
         LIMIT 1'
    );
    $stmt->execute([
        ':exact_inst' => $searchInstName,
        ':like_admin' => '%' . $searchAdminName . '%',
        ':exact_nic' => $searchAdminNic,
    ]);
    $result = $stmt->fetch();

    if (!$result) {
        Response::json(404, false, null, 'No active institution or admin found matching all three criteria.');
        return;
    }

    Response::json(200, true, $result, 'Match found.');
}

function paHandleManageUpdate(PDO $pdo): void
{
    $instId = (int) ($_POST['inst_id'] ?? 0);
    $adminId = (int) ($_POST['admin_id'] ?? 0);
    $instName = trim((string) ($_POST['inst_name'] ?? ''));
    $adminNameInput = trim((string) ($_POST['admin_name'] ?? ''));
    $adminNic = trim((string) ($_POST['admin_nic'] ?? ''));
    $adminEmail = trim((string) ($_POST['admin_email'] ?? ''));

    if ($instId <= 0 || $adminId <= 0 || $instName === '' || $adminNameInput === '' || $adminNic === '' || $adminEmail === '') {
        Response::json(422, false, null, 'All fields are required.');
        return;
    }

    try {
        $pdo->beginTransaction();

        // Check if email has changed to generate a new password
        $emailCheckStmt = $pdo->prepare('SELECT email FROM official_user WHERE id = :id');
        $emailCheckStmt->execute([':id' => $adminId]);
        $currentUser = $emailCheckStmt->fetch();

        $passwordUpdateSql = '';
        $updateParams = [
            ':name' => $adminNameInput,
            ':nic' => $adminNic,
            ':email' => $adminEmail,
            ':id' => $adminId,
        ];

        $generatedPassword = '';
        if ($currentUser && $currentUser['email'] !== $adminEmail) {
            $generatedPassword = bin2hex(random_bytes(5));
            $passwordHash = password_hash($generatedPassword, PASSWORD_DEFAULT);
            $passwordUpdateSql = ', password_hash = :hash';
            $updateParams[':hash'] = $passwordHash;
        }

        $pdo->prepare('UPDATE institution SET name = :name, updated_at = NOW() WHERE institution_id = :id')
            ->execute([':name' => $instName, ':id' => $instId]);

        $pdo->prepare("UPDATE official_user SET name = :name, nic = :nic, email = :email {$passwordUpdateSql}, updated_at = NOW() WHERE id = :id")
            ->execute($updateParams);

        $pdo->commit();

        // Re-fetch to show updated data in the form
        $stmt = $pdo->prepare(
            'SELECT i.institution_id, i.name AS inst_name, i.address, i.phone, i.total_seats,
                    ou.id AS admin_id, ou.name AS admin_name, ou.email AS admin_email, ou.nic AS admin_nic
             FROM institution i
             JOIN institution_admin ia ON i.institution_id = ia.institution_id
             JOIN official_user ou ON ia.id = ou.id
             WHERE i.institution_id = :inst_id LIMIT 1'
        );
        $stmt->execute([':inst_id' => $instId]);
        $refreshed = $stmt->fetch();

        Response::json(200, true, [
            'record' => $refreshed,
            'generated_password' => $generatedPassword,
        ], 'Institution and admin details updated successfully.');
    } catch (\PDOException $e) {
        $pdo->rollBack();
        error_log('SAMS manage-update failed: ' . $e->getMessage());
        Response::json(500, false, null, 'Failed to update record. Email or NIC might already be in use.');
    }
}

function paHandleManageDelete(PDO $pdo): void
{
    $instId = (int) ($_POST['inst_id'] ?? 0);
    $adminId = (int) ($_POST['admin_id'] ?? 0);

    if ($instId <= 0 || $adminId <= 0) {
        Response::json(422, false, null, 'Missing institution or admin id.');
        return;
    }

    try {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE institution SET is_deleted = 1, updated_at = NOW() WHERE institution_id = :id')
            ->execute([':id' => $instId]);
        $pdo->prepare('UPDATE official_user SET is_deleted = 1, updated_at = NOW() WHERE id = :id')
            ->execute([':id' => $adminId]);
        $pdo->commit();

        Response::json(200, true, null, 'Institution and associated admin account have been successfully deleted.');
    } catch (\PDOException $e) {
        $pdo->rollBack();
        error_log('SAMS manage-delete failed: ' . $e->getMessage());
        Response::json(500, false, null, 'Failed to delete the institution.');
    }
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

function paHandleGlobalRulesSave(PDO $pdo): void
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

    // !! STUDY NOTE !!
    // No global_rules table exists yet, so there is nothing to
    // persist to. This just validates and echoes back what would
    // be saved once that table is added.
    Response::json(200, true, $values, 'Global rules updated successfully.');
}

function paHandleRunDeduplication(PDO $pdo): void
{
    // !! STUDY NOTE !!
    // No deduplication routine exists in this codebase yet. This
    // endpoint only confirms the request was received so the
    // button has something real to call.
    Response::json(200, true, null, 'Deduplication process has been queued.');
}
