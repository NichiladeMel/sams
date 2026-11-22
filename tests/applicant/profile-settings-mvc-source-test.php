<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
function checkAccount(bool $ok,string $why):void{if(!$ok){fwrite(STDERR,"FAIL: $why\n");exit(1);}}
$controller = file_get_contents($root . '/src/app/controllers/api/ApplicantProfileApiController.php');
$profile = file_get_contents($root . '/src/app/models/ApplicantProfile.php');
$password = file_get_contents($root . '/src/app/models/ApplicantPassword.php');
$apiRoutes = file_get_contents($root . '/src/app/routes/api.php');
$webRoutes = file_get_contents($root . '/src/app/routes/web.php');
$js = file_get_contents($root . '/src/public/assets/js/applicant/profile.js');
$settingsJs = file_get_contents($root . '/src/public/assets/js/applicant/settings.js');
checkAccount(str_contains($controller,"requireApiRole(['applicant'])"), 'Applicant role only');
checkAccount(str_contains($controller,'hash_equals') && str_contains($controller,'HTTP_X_CSRF_TOKEN'), 'CSRF guarded updates');
checkAccount(str_contains($profile,'email_verified_at = CASE WHEN') && str_contains($profile,'phone_verified_at = CASE WHEN'),'Contact verification reset');
checkAccount(str_contains($profile,'FOR UPDATE') && str_contains($password,'FOR UPDATE'), 'Row locks');
checkAccount(str_contains($password,'password_verify') && str_contains($password,'password_hash'), 'Secure password rotation');
checkAccount(str_contains($controller,"'other_sessions_revoked' => false"), 'No false all-session revocation');
checkAccount(str_contains($apiRoutes,"'/api/applicant/password-v2'"), 'Password routes');
checkAccount(str_contains($webRoutes,"'/applicant/settings'"), 'Settings web route');
checkAccount(str_contains($js,'textContent') && !str_contains($js,'innerHTML'), 'Safe profile rendering');
checkAccount(!str_contains($settingsJs,'localStorage') && !str_contains($settingsJs,'console.log'), 'No password storage or logging');
echo "PASS: Batch09 profile/settings security source contracts\n";
