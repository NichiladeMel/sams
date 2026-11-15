<?php
declare(strict_types=1);

/** Contract checks for the read-only Application migration. Live DB tests remain required. */
$root = dirname(__DIR__, 2);
$read = static fn(string $path): string => file_get_contents($root . '/' . $path) ?: '';
$assert = static function (bool $ok, string $message): void {
    if (!$ok) { fwrite(STDERR, "FAIL: $message\n"); exit(1); }
};
$webRoutes = $read('src/app/routes/web.php');
$apiRoutes = $read('src/app/routes/api.php');
$controller = $read('src/app/controllers/api/ApplicantApplicationApiController.php');
$model = $read('src/app/models/ApplicantApplication.php');
$docs = $read('src/app/controllers/api/ApplicantDocumentApiController.php');
$js = $read('src/public/assets/js/applicant/applications.js');
$assert(str_contains($webRoutes, "/applicant/applications/{id}"), 'Details web route missing');
$assert(str_contains($apiRoutes, "/api/applicant/applications-v2/{id}"), 'Details API route missing');
$assert(str_contains($controller, "Auth::requireApiRole(['applicant'])"), 'Applicant API role protection missing');
$assert(!preg_match('/\b(?:SELECT|INSERT|UPDATE|DELETE)\s+(?:.+?\s+)?FROM\s+/i', $controller), 'SQL in API controller');
$assert(str_contains($model, 'ac.applicant_id = :applicant_id'), 'Ownership condition missing');
$assert(str_contains($model, 'PDO::FETCH_ASSOC'), 'Model does not fetch rows');
$assert(str_contains($docs, 'str_starts_with($filename, $allowedRoot)'), 'Private file path containment missing');
$assert(str_contains($js, '.textContent'), 'Safe DOM text insertion missing');
$assert(!preg_match('/\.innerHTML\s*=/', $js), 'Do not assign innerHTML from API values');
$assert(!str_contains($js, 'frontend-new'), 'Legacy URL remains in Applications JS');
echo "PASS: Applicant Applications MVC source contracts\n";
