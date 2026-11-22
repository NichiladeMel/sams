<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/app/models/ApplicantAppeal.php';
function testAppeal(bool $ok, string $label): void {
    if (!$ok) { fwrite(STDERR, "FAIL: $label\n"); exit(1); }
}
foreach (['Ranking' => 'ranking', 'Information' => 'information', 'Other' => 'other'] as $type => $normalized) {
    $data = ApplicantAppeal::validateSubmission('1', $type, '  Request for review.  ');
    testAppeal($data[0] === 1 && $data[1] === $normalized && $data[2] === 'Request for review.', 'Type normalization');
}
$bad = [
    ['0', 'Ranking', 'valid reason'], ['-1', 'Other', 'valid reason'], ['1x', 'Ranking', 'valid reason'],
    [['1'], 'Ranking', 'valid reason'], ['1', 'Other', ''], ['1', 'Ranking', str_repeat('X', 5001)],
    ['1', 'invalid', 'valid reason'], ['1', ['Ranking'], 'valid reason'], ['1', 'Other', ['body']]
];
foreach ($bad as $case) {
    $rejected = false;
    try { ApplicantAppeal::validateSubmission(...$case); }
    catch (ApplicantAppealError $exception) { $rejected = $exception->getCode() === 422; }
    testAppeal($rejected, 'Invalid appeal payload rejected');
}
testAppeal(strlen(ApplicantAppeal::validateSubmission('1','Other',str_repeat('z',5000))[2]) === 5000,
    'Maximum boundary accepted');
echo "PASS: Applicant Appeals validation and byte limit\n";
