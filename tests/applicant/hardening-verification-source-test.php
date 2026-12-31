<?php
declare(strict_types=1);
$source = file_get_contents(__DIR__ . '/../../src/app/models/ApplicantProfile.php');
$checks = [
    'pending OTP expiration' => 'UPDATE applicant_contact_verification',
    'no verified history mutation' => 'verified_at IS NULL',
    'change detection per contact' => "['email' => \$changedEmail, 'phone' => \$changedPhone]",
    'atomic transaction' => '$pdo->beginTransaction()',
];
foreach ($checks as $label => $expected) {
    if (!str_contains($source, $expected)) {
        fwrite(STDERR, "FAIL: $label\n"); exit(1);
    }
}
echo "PASS: Batch11 contact-verification expiry source contract (DB acceptance pending)\n";
