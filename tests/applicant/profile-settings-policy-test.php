<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/app/models/ApplicantProfile.php';
require_once __DIR__ . '/../../src/app/models/ApplicantPassword.php';
function checkProfile(bool $ok, string $reason): void { if (!$ok) { fwrite(STDERR, "FAIL: $reason\n"); exit(1); } }
$ok = ['full_name' => 'Test Name', 'phone' => '0771234567', 'email' => 'test@example.com', 'address' => 'Colombo'];
checkProfile(ApplicantProfile::validateUpdate($ok)[0] === 'Test Name', 'Valid profile fields');
foreach ([['phone'=>'abc'], ['email'=>'not-email'], ['full_name'=>''], ['address'=>''],
          ['phone'=>'','email'=>''], ['full_name'=>str_repeat('A',151)]] as $overrides) {
    try { ApplicantProfile::validateUpdate(array_replace($ok,$overrides)); checkProfile(false,'Bad fields accepted'); }
    catch (InvalidArgumentException $e) {}
}
ApplicantPassword::validate('OldPass123','NewPass123','NewPass123');
foreach ([['','NewPass123','NewPass123'],['OldPass123','short','short'],
          ['OldPass123','NewPass123','Mismatch123'],['OldPass123','OldPass123','OldPass123'],
          ['OldPass123','longwithoutdigits','longwithoutdigits']] as $row) {
    try { ApplicantPassword::validate(...$row); checkProfile(false,'Bad password accepted'); }
    catch (InvalidArgumentException $e) {}
}
echo "PASS: Batch09 profile and password validation policies\n";
