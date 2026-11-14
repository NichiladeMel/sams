<?php
declare(strict_types=1);

/** Local source and pure-PHP contract checks. MySQL and real uploads require live QA. */
$root = dirname(__DIR__, 2);
$read = static fn(string $path): string => file_get_contents($root . '/' . $path) ?: '';
$check = static function (bool $condition, string $reason): void {
    if (!$condition) { fwrite(STDERR, "FAIL: $reason\n"); exit(1); }
};
$web = $read('src/app/routes/web.php');
$api = $read('src/app/routes/api.php');
$controller = $read('src/app/controllers/api/ApplicantApplicationCreateApiController.php');
$model = $read('src/app/models/ApplicantApplicationSubmission.php');
$wizard = $read('src/public/assets/js/applicant/application-create.js');
$view = $read('src/app/views/pages/applicant/application-create.php');
$check(str_contains($web, "'/applicant/applications/create'"), 'Missing create page route');
$check(str_contains($api, "'POST', '/api/applicant/application-create-v2'"), 'Missing POST route');
$check(str_contains($api, "'GET', '/api/applicant/application-create-v2'"), 'Missing GET configuration route');
$check(str_contains($controller, "Auth::requireApiRole(['applicant'])"), 'API role guard absent');
$check(str_contains($controller, 'hash_equals('), 'CSRF comparison absent');
$check(str_contains($controller, 'hash_hmac('), 'CSRF HMAC absent');
$check(str_contains($controller, 'idList('), 'Selection validation absent');
$check(str_contains($model, 'FOR UPDATE'), 'Child serialization lock missing');
$check(str_contains($model, 'beginTransaction()') && str_contains($model, 'rollBack()') && str_contains($model, 'commit()'), 'Transaction handling incomplete');
$check(str_contains($model, 'is_deleted = FALSE'), 'Deleted record guard missing');
$check(str_contains($model, 'ac.applicant_id = :applicant_id'), 'Ownership predicate missing');
$check(str_contains($model, 'currentRound(') && str_contains($model, 'submission_open'), 'Closed admission window checks missing');
$check(str_contains($model, 'move_uploaded_file(') && str_contains($model, 'is_uploaded_file('), 'Validated private upload movement missing');
$check(str_contains($model, "'uploads/applications/'") && str_contains($model, 'new finfo('), 'Private document metadata or MIME checks missing');
$check(str_contains($model, 'foreach ($moved as $file)'), 'Upload rollback cleanup missing');
$check(str_contains($wizard, 'new FormData()') && str_contains($wizard, "'X-CSRF-Token'"), 'Multipart POST with CSRF absent');
$check(str_contains($wizard, '.textContent'), 'Safe dynamic DOM text missing');
$check(!preg_match('/\.innerHTML\s*=/', $wizard), 'Unsafe HTML assignment in wizard');
$check(str_contains($view, 'createProgress') && str_contains($view, 'createContinue'), 'Accessible wizard controls absent');
$check(!str_contains($controller, 'SELECT ') && !str_contains($controller, 'INSERT INTO'), 'SQL must be isolated in PDO model');
require_once $root . '/src/app/models/ApplicantApplicationSubmission.php';
$exception = new ApplicantSubmissionError(422, 'Invalid choice');
$check($exception->getCode() === 422 && $exception->getMessage() === 'Invalid choice', 'Submission exception HTTP status mapping invalid');
$method = new ReflectionMethod(ApplicantApplicationSubmission::class, 'validateUploads');
try {
    $method->invoke(null, ['wrong_key' => ['error' => 0]], []);
    $check(false, 'Unknown upload key must be rejected');
} catch (ApplicantSubmissionError $exception) {
    $check($exception->getCode() === 422, 'Unknown upload key returned wrong status');
}
echo "PASS: Applicant creation MVC security/source contracts\n";
