<?php
declare(strict_types=1);

header("Access-Control-Allow-Origin: http://localhost");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../../config/database.php'; 
require_once __DIR__ . '/../lib/response.php';
require_once __DIR__ . '/../lib/jwt.php';
require_once __DIR__ . '/../models/Applicant.php';
require_once __DIR__ . '/../models/OfficialUser.php';
require_once __DIR__ . '/../models/PlatformAdmin.php';
require_once __DIR__ . '/../models/InstitutionAdmin.php';
require_once __DIR__ . '/../models/BoardMember.php';
require_once __DIR__ . '/../models/ReviewBoard.php';

class AuthController
{
    public function login(): void
    {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];

        $nic = trim((string)($body['nic'] ?? ''));
        $password = (string) ($body['password'] ?? '');
        $loginType = trim((string)($body['loginType'] ?? ''));

        if ($nic === '' || $password === '') {
            Response::json(400, false, null, 'NIC and password are required.');
            return;
        }
        if ($loginType === 'applicant') {
            $this->loginApplicant($nic, $password);
            return;
        }
        if ($loginType === 'official') {
            $this->loginOfficial($nic, $password);
            return;
        }

        Response::json(400, false, null, 'loginType must be "applicant" or "official".');
    }

    private function loginApplicant(string $nic, string $password): void
    {
        $applicant = Applicant::findByNic($nic);

        if (!$applicant || !password_verify($password, $applicant['password_hash'])) {
            Response::json(401, false, null, 'Invalid credentials.');
            return;
        }

        if (!$applicant['is_active']) {
            Response::json(403, false, null, 'This account has been deactivated.');
            return;
        }

        $this->issueTokenAndRespond([
            'sub'   => $applicant['id'],
            'roles' => ['applicant'],
        ], ['applicantId' => $applicant['id']]);
    }

    private function loginOfficial(string $nic, string $password): void
    {
        $user = OfficialUser::findByNic($nic);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            Response::json(401, false, null, 'Invalid credentials.');
            return;
        }
        if (!$user['is_active']) {
            Response::json(403, false, null, 'This account has been deactivated.');
            return;
        }

        $roles = [];
        $institutionId = null;

        if ((int)$user['role_id'] === 1) {
            if (PlatformAdmin::exists($user['id'])) {
                $roles[] = 'platform_admin';
            }

            $institutionAdminInstitutionId = InstitutionAdmin::findInstitutionId($user['id']);
            if ($institutionAdminInstitutionId !== null) {
                $roles[] = 'institution_admin';
                $institutionId = $institutionAdminInstitutionId;
            }
        }
        elseif ((int)$user['role_id'] === 2) {
            $boardMemberInstitutionId = BoardMember::findInstitutionId($user['id']);
            if ($boardMemberInstitutionId !== null) {
                $roles[] = 'board_member';
                $institutionId = $boardMemberInstitutionId;
            }
        }

        if (empty($roles)) {
            Response::json(500, false, null, 'Account has no assigned role. Contact an administrator.');
            return;
        }

        $payload = ['sub' => $user['id'], 'roles' => $roles];
        $responseData = [
            'userId' => $user['id'],
            'roles' => $roles,
            'name' => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
        ];

        if (in_array('board_member', $roles, true)) {
            $responseData['boards'] = ReviewBoard::findBoardsForMember($user['id']);
        }

        if ($institutionId !== null) {
            $payload['institutionId'] = $institutionId;
        }

        $this->issueTokenAndRespond($payload, $responseData);
    }

    private function issueTokenAndRespond(array $tokenPayload, array $responseData): void
    {
        $jwtSecret = getenv('JWT_SECRET');
        if ($jwtSecret === false) {
            $jwtSecret = 'sams_default_secure_secret_key_2026';
        }

        $token = Jwt::encode($tokenPayload, $jwtSecret, 3600);

        setcookie('auth_token', $token, [
            'expires' => time() + 3600,
            'path' => '/',
            'httponly' => true,
            'secure' => false,
            'samesite' => 'Lax',
        ]);

        Response::json(200, true, $responseData, 'Login successful.');
    }
}

$controller = new AuthController();
$controller->login();
?>