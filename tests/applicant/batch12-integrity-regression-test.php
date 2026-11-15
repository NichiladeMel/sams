<?php
declare(strict_types=1);
/** Pure behavior tests plus narrowly-scoped source assertions; no MySQL mutations. */
require_once __DIR__ . '/../../src/app/models/ApplicantChild.php';
require_once __DIR__ . '/../../src/app/controllers/api/ApplicantChildApiController.php';
require_once __DIR__ . '/../../src/app/models/ApplicantApplicationEdit.php';

function check12(bool $ok, string $message): void
{
    if (!$ok) throw new RuntimeException('Batch12: ' . $message);
}
$status = new ReflectionMethod(ApplicantChild::class, 'applicationStatusFromFacts');
$base = [
    'application_id' => 21,
    'submitted_at' => '2026-11-15 12:00:00',
    'enrolled_institution_id' => null,
    'has_enrollment' => 0,
    'round_complete' => 0,
];
$cases = [
    [array_replace($base, ['application_id' => null]), 'No Application'],
    [array_replace($base, ['submitted_at' => null]), 'Application Draft'],
    [array_replace($base, ['has_enrollment' => 1]), 'Enrolled'],
    [array_replace($base, ['enrolled_institution_id' => 7]), 'Enrolled'],
    [array_replace($base, ['round_complete' => 1]), 'Completed'],
    [$base, 'Under Review'],
];
foreach ($cases as [$facts, $expected]) {
    check12($status->invoke(null, $facts) === $expected, 'Incorrect child application status: ' . $expected);
}

$childController = new ApplicantChildApiController();
$validateChild = new ReflectionMethod(ApplicantChildApiController::class, 'validatedFields');
$valid = [
    'first_name' => 'Nimal', 'last_name' => 'Perera', 'dob' => '2019-05-01',
    'gender' => 'M', 'religion' => 'B', 'birth_certificate_no' => 'B12345',
    'relationship' => 'F', 'is_primary_guardian' => '1',
];
$previousPost = $_POST;
foreach (["2019-05-\0" . "01", '2019-02-30', '2019-1-01'] as $malformed) {
    $_POST = array_replace($valid, ['dob' => $malformed]);
    ob_start();
    try { $result = $validateChild->invoke($childController); }
    finally { $printed = ob_get_clean(); }
    check12($result === null, 'Malformed child DOB should be rejected');
    $json = json_decode($printed, true);
    check12(is_array($json) && ($json['success'] ?? null) === false
        && http_response_code() === 422, 'Malformed DOB should result in HTTP 422');
}
$_POST = $valid;
ob_start();
try { $result = $validateChild->invoke($childController); }
finally { ob_end_clean(); $_POST = $previousPost; }
check12($result !== null, 'Valid child DOB should pass');

$validateAnswers = new ReflectionMethod(ApplicantApplicationEdit::class, 'validateAnswers');
$fields = [17 => ['type' => 'data', 'data_type' => 'date', 'constraints' => '',
    'required' => true, 'label' => 'Date', 'options' => []]];
foreach (["2019-05-01\0", '2026-02-30', 'garbage'] as $malformed) {
    try {
        $validateAnswers->invoke(null, [17 => $malformed], $fields);
        check12(false, 'Malformed edit date accepted');
    } catch (ApplicantSubmissionError $error) {
        check12($error->getCode() === 422, 'Malformed edit date must return 422');
    }
}
$validateAnswers->invoke(null, [17 => '2019-05-01'], $fields);

$root = dirname(__DIR__, 2);
$submission = file_get_contents($root . '/src/app/models/ApplicantApplicationSubmission.php');
check12(str_contains($submission, "preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', \$value)"),
    'Creation date field must pre-validate format before parsing');
$view = file_get_contents($root . '/src/app/views/pages/applicant/applications.php');
check12(!str_contains($view, 'Editing and withdrawal controls will be migrated separately'),
    'Stale migration notice remains');
$createJs = file_get_contents($root . '/src/public/assets/js/applicant/application-create.js');
check12(str_contains($createJs, 'file.size < 1 || file.size > 5 * 1024 * 1024'),
    'File selection must reject empty/oversized documents');
echo "PASS: Batch12 Child status, invalid dates, file selection, and navigation copy\n";
