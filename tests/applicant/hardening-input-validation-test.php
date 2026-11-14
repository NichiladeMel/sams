<?php
/** Batch 11: test input validation without connecting to a database. */
declare(strict_types=1);
require_once __DIR__ . '/../../src/app/controllers/api/ApplicantChildApiController.php';
require_once __DIR__ . '/../../src/app/models/ApplicantAppeal.php';
require_once __DIR__ . '/../../src/app/models/ApplicantNotification.php';
require_once __DIR__ . '/../../src/app/models/ApplicantProfile.php';
function ensure11(bool $condition, string $message): void {
    if (!$condition) { fwrite(STDERR, "FAIL: $message\n"); exit(1); }
}
$controller = new ApplicantChildApiController();
$method = new ReflectionMethod(ApplicantChildApiController::class, 'validatedFields');
$valid = [
  'first_name' => 'Nimal', 'last_name' => 'Perera', 'dob' => '2019-05-01',
  'gender' => 'M', 'religion' => 'B', 'birth_certificate_no' => 'B12345',
  'relationship' => 'F', 'is_primary_guardian' => '1'
];
$oldPost = $_POST;
function checkChild11(ReflectionMethod $method, object $controller, array $post, bool $accept): void {
    $_POST = $post;
    ob_start();
    $result = $method->invoke($controller);
    $printed = ob_get_clean();
    ensure11(($result !== null) === $accept, 'Incorrect child validation result.');
    if (!$accept) {
        $body = json_decode($printed, true);
        ensure11(is_array($body) && $body['success'] === false && http_response_code() === 422,
            'Child rejection must send HTTP 422 JSON.');
    }
}
checkChild11($method, $controller, $valid, true);
checkChild11($method, $controller, array_diff_key($valid, ['is_primary_guardian'=>true]), true);
checkChild11($method, $controller, array_replace($valid, ['dob' => '2999-01-01']), false);
checkChild11($method, $controller, array_replace($valid, ['is_primary_guardian' => 'yes']), false);
checkChild11($method, $controller, array_replace($valid, ['is_primary_guardian' => ['1']]), false);
checkChild11($method, $controller, array_replace($valid, ['first_name' => "Bad\xFF"]), false);
$_POST = $oldPost;
foreach (["Bad\xFF", "Good\xC3\x28"] as $invalid) {
    try { ApplicantAppeal::validateSubmission('1', 'Other', $invalid); ensure11(false, 'Appeal invalid text passed.'); }
    catch (ApplicantAppealError $error) { ensure11($error->getCode() === 422, 'Appeal must reject with HTTP 422.'); }
    try { ApplicantNotification::validatedFilters(['search' => $invalid]); ensure11(false, 'Notification invalid text passed.'); }
    catch (InvalidArgumentException $error) {}
    try { ApplicantProfile::validateUpdate(['full_name' => $invalid, 'address'=>'Colombo', 'phone'=>'0771234567']);
          ensure11(false, 'Profile invalid text passed.'); }
    catch (InvalidArgumentException $error) {}
}
ensure11(ApplicantAppeal::validateSubmission('1','Other','Legitimate appeal')[2] === 'Legitimate appeal', 'Valid appeal regression.');
ensure11(ApplicantNotification::validatedFilters(['search'=>'verified'])[3] === 'verified', 'Valid search regression.');
echo "PASS: Batch11 invalid DOB, guardian flag and UTF-8 validation\n";
