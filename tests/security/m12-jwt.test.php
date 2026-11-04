<?php
declare(strict_types=1);
// Run with: php tests/security/m12-jwt.test.php
require __DIR__ . '/../../src/api/lib/jwt.php';
$secret = 'local-test-secret-never-use-in-production';
function expectTrue(bool $ok, string $label): void {
    if (!$ok) { fwrite(STDERR, "FAIL $label\n"); exit(1); }
    echo "PASS $label\n";
}
$valid = Jwt::encode(['sub' => 77, 'roles' => ['applicant']], $secret, 60);
expectTrue(Jwt::decode($valid, $secret)['sub'] === 77, 'valid HS256 JWT');
expectTrue(Jwt::decode($valid, 'different-secret') === null, 'reject incorrect secret');
expectTrue(Jwt::decode(Jwt::encode(['sub'=>1],$secret,-3),$secret) === null, 'reject expired token');
expectTrue(Jwt::decode('aa.a!.aa',$secret) === null, 'reject malformed base64url');
$parts = explode('.', $valid);
$payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
$payload['sub'] = 9999;
$parts[1] = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
expectTrue(Jwt::decode(implode('.', $parts),$secret) === null, 'reject tampered JWT');
$parts = explode('.', $valid);
$parts[0] = rtrim(strtr(base64_encode(json_encode(['alg'=>'none','typ'=>'JWT'])), '+/', '-_'), '=');
$parts[2] = rtrim(strtr(base64_encode(hash_hmac('sha256', $parts[0].'.'.$parts[1], $secret, true)), '+/', '-_'), '=');
expectTrue(Jwt::decode(implode('.', $parts),$secret) === null, 'reject alg=none even if signature is valid');
