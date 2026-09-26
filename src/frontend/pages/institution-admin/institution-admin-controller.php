<?php
/**
 * All requests come in as:
 *   institution-admin-controller.php?action=xxxx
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
// 1. AUTHENTICATION — must be logged in as an institution_admin
// ============================================================

/**
 * !! DEVELOPMENT ONLY !!
 * change it to false once finished
 */
define('IA_DEV_AUTH_BYPASS', true);

function iaRequireAdmin(PDO $pdo): array
{
    if (IA_DEV_AUTH_BYPASS === true) {
        $stmt = $pdo->prepare(
            'SELECT ou.id, ou.name, ou.nic, ou.email, ou.phone, ia.institution_id
             FROM official_user ou
             INNER JOIN institution_admin ia ON ou.id = ia.id
             WHERE ou.is_deleted = 0 AND ou.is_active = 1
             ORDER BY ou.id ASC
             LIMIT 1'
        );
        $stmt->execute();
        $admin = $stmt->fetch();

        if (!$admin) {
            Response::json(500, false, null, 'No institution admin account found. Check your seed data.');
            exit;
        }

        return $admin;
    }

    // Real path: verify the JWT cookie set by AuthController::login()
    // and confirm the "institution_admin" role is present.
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
    if (!in_array('institution_admin', $roles, true)) {
        Response::json(403, false, null, 'Institution admin access required.');
        exit;
    }

    $stmt = $pdo->prepare(
        'SELECT ou.id, ou.name, ou.nic, ou.email, ou.phone, ia.institution_id
         FROM official_user ou
         INNER JOIN institution_admin ia ON ou.id = ia.id
         WHERE ou.id = :id AND ou.is_deleted = 0 AND ou.is_active = 1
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

function iaAvatarInitials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $initials = '';
    foreach ($parts as $part) {
        if ($part !== '') {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }
    }
    return mb_substr($initials, 0, 2) ?: 'IA';
}

$pdo = Database::connect();
$admin = iaRequireAdmin($pdo);
$institutionId = (int) $admin['institution_id'];

$adminInfo = [
    'name' => $admin['name'],
    'role_label' => 'Institution Admin',
    'avatar_initials' => iaAvatarInitials($admin['name']),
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
        iaHandleDashboard($pdo, $institutionId);
        break;

    // --------------------------------------------------------
    // Institution Profile
    // --------------------------------------------------------
    case 'profile_get':
        iaHandleProfileGet($pdo, $institutionId, (int) $admin['id']);
        break;

    case 'institution_update':
        iaHandleInstitutionUpdate($pdo, $institutionId);
        break;

    case 'admin_update':
        iaHandleAdminUpdate($pdo, (int) $admin['id']);
        break;

    // --------------------------------------------------------
    // Intake Config
    // --------------------------------------------------------
    case 'intake_config_get':
        iaHandleIntakeConfigGet($pdo, $institutionId);
        break;

    case 'seats_update':
        iaHandleSeatsUpdate($pdo, $institutionId);
        break;

    case 'quotas_update':
        iaHandleQuotasUpdate($pdo, $institutionId);
        break;

    // --------------------------------------------------------
    // Board Member Onboarding
    // --------------------------------------------------------
    case 'onboard_board_member':
        iaHandleOnboardBoardMember($pdo, $institutionId);
        break;

    // --------------------------------------------------------
    // Board Member Management
    // --------------------------------------------------------
    case 'manage_search':
        iaHandleManageSearch($pdo, $institutionId);
        break;

    case 'manage_update':
        iaHandleManageUpdate($pdo, $institutionId);
        break;

    case 'manage_delete':
        iaHandleManageDelete($pdo, $institutionId);
        break;

    default:
        Response::json(404, false, null, 'Unknown action.');
        break;
}

// ============================================================
// 3. ACTION HANDLERS
// ============================================================

// ------------------------------------------------------------
// Dashboard
// ------------------------------------------------------------
function iaHandleDashboard(PDO $pdo, int $institutionId): void
{
    // Current admission round + its status for this institution.
    // institution_admission_round.status holds the stage label
    // (e.g. "Applications Open", "Verification", "Interviews").
    $roundStmt = $pdo->prepare(
        'SELECT iar.status, ar.admission_round_id
         FROM institution_admission_round iar
         JOIN admission_round ar ON ar.admission_round_id = iar.admission_round_id
         WHERE iar.institution_id = :institution_id AND iar.is_deleted = 0
         ORDER BY iar.institution_admission_round_id DESC
         LIMIT 1'
    );
    $roundStmt->execute([':institution_id' => $institutionId]);
    $round = $roundStmt->fetch();

    $currentStageLabel = $round ? ($round['status'] ?: 'Not started') : 'No active round';
    $roundLabel = $round ? ('#' . $round['admission_round_id']) : null;

    // No. of applicants: distinct applications that listed this
    // institution as a preference.
    $countStmt = $pdo->prepare(
        'SELECT COUNT(DISTINCT ip.application_id) AS total
         FROM institution_preference ip
         JOIN application a ON a.application_id = ip.application_id
         WHERE ip.institution_id = :institution_id AND a.is_deleted = 0'
    );
    $countStmt->execute([':institution_id' => $institutionId]);
    $applicantCount = (int) $countStmt->fetch()['total'];

    Response::json(200, true, [
        'current_stage_label' => $currentStageLabel,
        'round_label' => $roundLabel,
        'applicant_count' => $applicantCount,
    ], 'OK');
}

// ------------------------------------------------------------
// Institution Profile
// ------------------------------------------------------------
function iaHandleProfileGet(PDO $pdo, int $institutionId, int $adminId): void
{
    $instStmt = $pdo->prepare(
        'SELECT institution_id, name, email, address, phone, total_seats, armed_forces_seats
         FROM institution
         WHERE institution_id = :id AND is_deleted = 0
         LIMIT 1'
    );
    $instStmt->execute([':id' => $institutionId]);
    $institution = $instStmt->fetch();

    if (!$institution) {
        Response::json(404, false, null, 'Institution not found.');
        return;
    }

    $adminStmt = $pdo->prepare(
        'SELECT name, nic, email, phone
         FROM official_user
         WHERE id = :id AND is_deleted = 0
         LIMIT 1'
    );
    $adminStmt->execute([':id' => $adminId]);
    $adminRow = $adminStmt->fetch();

    Response::json(200, true, [
        'institution' => $institution,
        'admin' => $adminRow,
    ], 'OK');
}

function iaHandleInstitutionUpdate(PDO $pdo, int $institutionId): void
{
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $totalSeats = $_POST['total_seats'] ?? null;
    $armedForcesSeats = $_POST['armed_forces_seats'] ?? null;

    if ($name === '') {
        Response::json(422, false, null, 'Institution name is required.');
        return;
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        Response::json(422, false, null, 'Please enter a valid email address.');
        return;
    }

    $totalSeats = ($totalSeats === '' || $totalSeats === null) ? null : (int) $totalSeats;
    $armedForcesSeats = ($armedForcesSeats === '' || $armedForcesSeats === null) ? null : (int) $armedForcesSeats;

    try {
        $stmt = $pdo->prepare(
            'UPDATE institution
             SET name = :name, email = :email, address = :address, phone = :phone,
                 total_seats = :total_seats, armed_forces_seats = :armed_forces_seats,
                 updated_at = NOW()
             WHERE institution_id = :id'
        );
        $stmt->execute([
            ':name' => $name,
            ':email' => $email !== '' ? $email : null,
            ':address' => $address !== '' ? $address : null,
            ':phone' => $phone !== '' ? $phone : null,
            ':total_seats' => $totalSeats,
            ':armed_forces_seats' => $armedForcesSeats,
            ':id' => $institutionId,
        ]);

        $refreshed = $pdo->prepare(
            'SELECT institution_id, name, email, address, phone, total_seats, armed_forces_seats
             FROM institution WHERE institution_id = :id LIMIT 1'
        );
        $refreshed->execute([':id' => $institutionId]);

        Response::json(200, true, $refreshed->fetch(), 'Institution details updated successfully.');
    } catch (\PDOException $e) {
        error_log('SAMS institution-update failed: ' . $e->getMessage());
        Response::json(500, false, null, 'Failed to update institution details.');
    }
}

function iaHandleAdminUpdate(PDO $pdo, int $adminId): void
{
    $email = trim((string) ($_POST['email'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        Response::json(422, false, null, 'Please enter a valid email address.');
        return;
    }

    try {
        $pdo->beginTransaction();

        $emailCheckStmt = $pdo->prepare('SELECT email FROM official_user WHERE id = :id');
        $emailCheckStmt->execute([':id' => $adminId]);
        $currentUser = $emailCheckStmt->fetch();

        $passwordUpdateSql = '';
        $updateParams = [
            ':email' => $email,
            ':phone' => $phone !== '' ? $phone : null,
            ':id' => $adminId,
        ];

        $generatedPassword = '';
        if ($currentUser && $currentUser['email'] !== $email) {
            $generatedPassword = bin2hex(random_bytes(5));
            $passwordHash = password_hash($generatedPassword, PASSWORD_DEFAULT);
            $passwordUpdateSql = ', password_hash = :hash';
            $updateParams[':hash'] = $passwordHash;
        }

        $pdo->prepare("UPDATE official_user SET email = :email, phone = :phone {$passwordUpdateSql}, updated_at = NOW() WHERE id = :id")
            ->execute($updateParams);

        $pdo->commit();

        $refreshed = $pdo->prepare('SELECT name, nic, email, phone FROM official_user WHERE id = :id LIMIT 1');
        $refreshed->execute([':id' => $adminId]);

        Response::json(200, true, array_merge($refreshed->fetch(), [
            'generated_password' => $generatedPassword,
        ]), 'Admin details updated successfully.');
    } catch (\PDOException $e) {
        $pdo->rollBack();
        error_log('SAMS admin-update failed: ' . $e->getMessage());
        Response::json(500, false, null, 'Failed to update admin details. Email might already be in use.');
    }
}

// ------------------------------------------------------------
// Intake Config
// ------------------------------------------------------------
function iaHandleIntakeConfigGet(PDO $pdo, int $institutionId): void
{
    // "Total classes" isn't a real column on institution — only
    // total_seats is. We derive classes back from total_seats
    // (30 seats/class) so the form has something real to show,
    // recompute total_seats = classes * 30 on save, matching
    // the original static page's behaviour.
    $instStmt = $pdo->prepare('SELECT total_seats FROM institution WHERE institution_id = :id LIMIT 1');
    $instStmt->execute([':id' => $institutionId]);
    $inst = $instStmt->fetch();

    $totalSeats = $inst ? (int) ($inst['total_seats'] ?? 0) : 0;
    $totalClasses = (int) floor($totalSeats / 30);

    $quotas = ['b' => 0, 'c' => 0, 'i' => 0, 'h' => 0, 'o' => 0];
    $codeToKey = ['B' => 'b', 'C' => 'c', 'M' => 'i', 'H' => 'h', 'O' => 'o'];

    $quotaStmt = $pdo->prepare(
        'SELECT irq.religion, irq.percentage
         FROM institution_religious_quota irq
         JOIN institution_admission_round iar
           ON iar.institution_admission_round_id = irq.institution_admission_round_id
         WHERE iar.institution_id = :institution_id AND irq.is_deleted = 0
         ORDER BY iar.institution_admission_round_id DESC'
    );
    $quotaStmt->execute([':institution_id' => $institutionId]);
    foreach ($quotaStmt->fetchAll() as $row) {
        $key = $codeToKey[$row['religion']] ?? null;
        if ($key !== null && $quotas[$key] === 0) {
            $quotas[$key] = (float) $row['percentage'];
        }
    }

    Response::json(200, true, [
        'total_classes' => $totalClasses,
        'total_seats' => $totalSeats,
        'quotas' => $quotas,
    ], 'OK');
}

function iaHandleSeatsUpdate(PDO $pdo, int $institutionId): void
{
    $postedClasses = trim((string) ($_POST['total_classes'] ?? ''));

    if ($postedClasses === '' || filter_var($postedClasses, FILTER_VALIDATE_INT) === false || (int) $postedClasses < 0) {
        Response::json(422, false, null, 'Total classes must be a positive whole number (no fractions, no negatives).');
        return;
    }

    $totalClasses = (int) $postedClasses;
    $totalSeats = $totalClasses * 30;

    try {
        $stmt = $pdo->prepare('UPDATE institution SET total_seats = :seats, updated_at = NOW() WHERE institution_id = :id');
        $stmt->execute([':seats' => $totalSeats, ':id' => $institutionId]);

        Response::json(200, true, [
            'total_classes' => $totalClasses,
            'total_seats' => $totalSeats,
        ], 'Seat capacity successfully updated.');
    } catch (\PDOException $e) {
        error_log('SAMS seats-update failed: ' . $e->getMessage());
        Response::json(500, false, null, 'Failed to update seat capacity.');
    }
}

function iaHandleQuotasUpdate(PDO $pdo, int $institutionId): void
{
    $toQuotaValue = function ($raw) {
        if ($raw === null || trim((string) $raw) === '') {
            return 0.0;
        }
        if (!is_numeric($raw)) {
            return 0.0;
        }
        $val = (float) $raw;
        return $val < 0 ? 0.0 : $val;
    };

    $b = $toQuotaValue($_POST['quota_b'] ?? null);
    $c = $toQuotaValue($_POST['quota_c'] ?? null);
    $i = $toQuotaValue($_POST['quota_i'] ?? null);
    $h = $toQuotaValue($_POST['quota_h'] ?? null);
    $o = $toQuotaValue($_POST['quota_o'] ?? null);

    $hadNegative = false;
    foreach (['quota_b', 'quota_c', 'quota_i', 'quota_h', 'quota_o'] as $key) {
        $raw = $_POST[$key] ?? null;
        if ($raw !== null && is_numeric($raw) && (float) $raw < 0) {
            $hadNegative = true;
            break;
        }
    }

    $total = $b + $c + $i + $h + $o;

    if ($hadNegative) {
        Response::json(422, false, null, 'Cannot submit: Negative values are not allowed.');
        return;
    }
    if (abs($total - 100.0) >= 0.01) {
        Response::json(422, false, null, 'Cannot submit: Total quota must be exactly 100%. Calculated total is: ' . $total . '%');
        return;
    }

    try {
        $pdo->beginTransaction();

        // Find (or create) the current institution_admission_round row
        // to attach the quota rows to, matching schema.sql's structure.
        $roundStmt = $pdo->prepare(
            'SELECT institution_admission_round_id
             FROM institution_admission_round
             WHERE institution_id = :institution_id AND is_deleted = 0
             ORDER BY institution_admission_round_id DESC
             LIMIT 1'
        );
        $roundStmt->execute([':institution_id' => $institutionId]);
        $roundRow = $roundStmt->fetch();
        $institutionAdmissionRoundId = $roundRow ? (int) $roundRow['institution_admission_round_id'] : null;

        if ($institutionAdmissionRoundId === null) {
            Response::json(422, false, null, 'No active admission round found for this institution. Configure an admission round first.');
            $pdo->rollBack();
            return;
        }

        $map = ['B' => $b, 'C' => $c, 'M' => $i, 'H' => $h, 'O' => $o];
        foreach ($map as $code => $percentage) {
            $existsStmt = $pdo->prepare(
                'SELECT 1 FROM institution_religious_quota
                 WHERE institution_admission_round_id = :round_id AND religion = :religion AND is_deleted = 0
                 LIMIT 1'
            );
            $existsStmt->execute([':round_id' => $institutionAdmissionRoundId, ':religion' => $code]);

            if ($existsStmt->fetch()) {
                $pdo->prepare(
                    'UPDATE institution_religious_quota
                     SET percentage = :pct, updated_at = NOW()
                     WHERE institution_admission_round_id = :round_id AND religion = :religion'
                )->execute([
                    ':pct' => $percentage,
                    ':round_id' => $institutionAdmissionRoundId,
                    ':religion' => $code,
                ]);
            } else {
                $pdo->prepare(
                    'INSERT INTO institution_religious_quota
                        (institution_admission_round_id, religion, percentage, is_deleted, created_at, updated_at)
                     VALUES (:round_id, :religion, :pct, 0, NOW(), NOW())'
                )->execute([
                    ':round_id' => $institutionAdmissionRoundId,
                    ':religion' => $code,
                    ':pct' => $percentage,
                ]);
            }
        }

        $pdo->commit();

        Response::json(200, true, [
            'quotas' => ['b' => $b, 'c' => $c, 'i' => $i, 'h' => $h, 'o' => $o],
            'total' => $total,
        ], 'Quotas successfully saved! (Total: 100%)');
    } catch (\PDOException $e) {
        $pdo->rollBack();
        error_log('SAMS quotas-update failed: ' . $e->getMessage());
        Response::json(500, false, null, 'Failed to save quotas.');
    }
}

// ------------------------------------------------------------
// Board Member Onboarding
// ------------------------------------------------------------
function iaHandleOnboardBoardMember(PDO $pdo, int $institutionId): void
{
    // Board President and members are stored under the same
    // board_member.role_id = 2.
    $boardTitles = [
        'president' => 'Board President',
        'member' => 'Board Member',
    ];

    $memberName = trim((string) ($_POST['member_name'] ?? ''));
    $memberNic = trim((string) ($_POST['member_nic'] ?? ''));
    $memberEmail = trim((string) ($_POST['member_email'] ?? ''));
    $memberTitle = trim((string) ($_POST['member_role'] ?? ''));

    if ($memberName === '' || $memberNic === '' || $memberEmail === '' || $memberTitle === '') {
        Response::json(422, false, null, 'All fields are required.');
        return;
    }
    if (!filter_var($memberEmail, FILTER_VALIDATE_EMAIL)) {
        Response::json(422, false, null, 'Please enter a valid email address.');
        return;
    }
    if (!preg_match('/@gmail\.com$/i', $memberEmail)) {
        Response::json(422, false, null, 'Board member email must be a Gmail address (@gmail.com).');
        return;
    }
    if (!array_key_exists($memberTitle, $boardTitles)) {
        Response::json(422, false, null, 'Please select a valid role.');
        return;
    }

    try {
        $pdo->beginTransaction();

        $generatedPassword = bin2hex(random_bytes(5));
        $passwordHash = password_hash($generatedPassword, PASSWORD_DEFAULT);

        $userStmt = $pdo->prepare(
            'INSERT INTO official_user
                (nic, name, email, role_id, is_active, password_hash, is_deleted, created_at, updated_at)
             VALUES
                (:nic, :name, :email, 2, 1, :password_hash, 0, NOW(), NOW())'
        );
        $userStmt->execute([
            ':nic' => $memberNic,
            ':name' => $memberName,
            ':email' => $memberEmail,
            ':password_hash' => $passwordHash,
        ]);
        $newOfficialUserId = (int) $pdo->lastInsertId();

        $linkStmt = $pdo->prepare(
            'INSERT INTO board_member (id, role_id, institution_id)
             VALUES (:id, 2, :institution_id)'
        );
        $linkStmt->execute([
            ':id' => $newOfficialUserId,
            ':institution_id' => $institutionId,
        ]);

        $pdo->commit();

        Response::json(200, true, [
            'generated_password' => $generatedPassword,
        ], 'Board member account created successfully.');
    } catch (\PDOException $e) {
        $pdo->rollBack();
        error_log('SAMS board member onboarding failed: ' . $e->getMessage());
        Response::json(500, false, null, 'Something went wrong while saving. Please try again.');
    }
}

// ------------------------------------------------------------
// Board Member Management
// ------------------------------------------------------------
function iaHandleManageSearch(PDO $pdo, int $institutionId): void
{
    $searchMemberName = trim((string) ($_POST['search_member_name'] ?? ''));
    $searchMemberNic = trim((string) ($_POST['search_member_nic'] ?? ''));

    if ($searchMemberName === '' || $searchMemberNic === '') {
        Response::json(422, false, null, 'Please fill in both search criteria.');
        return;
    }
    if (mb_strlen($searchMemberName) < 3) {
        Response::json(422, false, null, 'Board Member Name must contain at least 3 characters.');
        return;
    }

    $stmt = $pdo->prepare(
        'SELECT ou.id AS member_id, ou.name AS member_name, ou.email AS member_email, ou.nic AS member_nic,
                bm.role_id AS member_role
         FROM official_user ou
         JOIN board_member bm ON ou.id = bm.id
         WHERE ou.is_deleted = 0
           AND bm.institution_id = :institution_id
           AND ou.name LIKE :like_name
           AND ou.nic = :exact_nic
         LIMIT 1'
    );
    $stmt->execute([
        ':institution_id' => $institutionId,
        ':like_name' => '%' . $searchMemberName . '%',
        ':exact_nic' => $searchMemberNic,
    ]);
    $result = $stmt->fetch();

    if (!$result) {
        Response::json(404, false, null, 'No active board member found matching both criteria.');
        return;
    }

    Response::json(200, true, $result, 'Match found.');
}

function iaHandleManageUpdate(PDO $pdo, int $institutionId): void
{
    // board_member.role_id is CHECK-constrained to 2 for every board
    // account — Board President and Board Member alike. The schema
    // has no separate column for the President/Member distinction,
    // so role_id is not written here at all; only email (and, if it
    // changed, the password) can be updated for a board member.
    $memberId = (int) ($_POST['member_id'] ?? 0);
    $memberEmail = trim((string) ($_POST['member_email'] ?? ''));

    if (!filter_var($memberEmail, FILTER_VALIDATE_EMAIL)) {
        Response::json(422, false, null, 'Please enter a valid email address.');
        return;
    }

    try {
        $pdo->beginTransaction();

        $ownStmt = $pdo->prepare('SELECT id FROM board_member WHERE id = :id AND institution_id = :institution_id');
        $ownStmt->execute([':id' => $memberId, ':institution_id' => $institutionId]);
        if (!$ownStmt->fetch()) {
            throw new \PDOException('Board member does not belong to this institution.');
        }

        $emailCheckStmt = $pdo->prepare('SELECT email FROM official_user WHERE id = :id');
        $emailCheckStmt->execute([':id' => $memberId]);
        $currentUser = $emailCheckStmt->fetch();

        $passwordUpdateSql = '';
        $updateParams = [':email' => $memberEmail, ':id' => $memberId];

        $generatedPassword = '';
        if ($currentUser && $currentUser['email'] !== $memberEmail) {
            $generatedPassword = bin2hex(random_bytes(5));
            $passwordHash = password_hash($generatedPassword, PASSWORD_DEFAULT);
            $passwordUpdateSql = ', password_hash = :hash';
            $updateParams[':hash'] = $passwordHash;
        }

        $pdo->prepare("UPDATE official_user SET email = :email {$passwordUpdateSql}, updated_at = NOW() WHERE id = :id")
            ->execute($updateParams);

        $pdo->commit();

        $stmt = $pdo->prepare(
            'SELECT ou.id AS member_id, ou.name AS member_name, ou.email AS member_email, ou.nic AS member_nic,
                    bm.role_id AS member_role
             FROM official_user ou
             JOIN board_member bm ON ou.id = bm.id
             WHERE ou.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $memberId]);

        Response::json(200, true, [
            'record' => $stmt->fetch(),
            'generated_password' => $generatedPassword,
        ], 'Board member details updated successfully.');
    } catch (\PDOException $e) {
        $pdo->rollBack();
        error_log('SAMS manage-update failed: ' . $e->getMessage());
        Response::json(500, false, null, 'Failed to update record. Email might already be in use.');
    }
}

function iaHandleManageDelete(PDO $pdo, int $institutionId): void
{
    $memberId = (int) ($_POST['member_id'] ?? 0);

    try {
        $pdo->beginTransaction();

        $ownStmt = $pdo->prepare('SELECT id FROM board_member WHERE id = :id AND institution_id = :institution_id');
        $ownStmt->execute([':id' => $memberId, ':institution_id' => $institutionId]);
        if (!$ownStmt->fetch()) {
            throw new \PDOException('Board member does not belong to this institution.');
        }

        $pdo->prepare('UPDATE official_user SET is_deleted = 1, updated_at = NOW() WHERE id = :id')
            ->execute([':id' => $memberId]);

        $pdo->commit();

        Response::json(200, true, null, 'Board member has been successfully deleted.');
    } catch (\PDOException $e) {
        $pdo->rollBack();
        error_log('SAMS manage-delete failed: ' . $e->getMessage());
        Response::json(500, false, null, 'Failed to delete the board member.');
    }
}
