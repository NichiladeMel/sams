<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
function checkLifecycle(bool $ok, string $why): void {
    if (!$ok) { fwrite(STDERR, "FAIL: $why\n"); exit(1); }
}
$api = file_get_contents($root . '/src/app/controllers/api/ApplicantLifecycleApiController.php');
$model = file_get_contents($root . '/src/app/models/ApplicantLifecycle.php');
$routes = file_get_contents($root . '/src/app/routes/api.php');
$view = file_get_contents($root . '/src/app/views/pages/applicant/application-details.php');
$js = file_get_contents($root . '/src/public/assets/js/applicant/application-lifecycle.js');
checkLifecycle(str_contains($api, "requireApiRole(['applicant'])"), 'Role guard');
checkLifecycle(str_contains($api, 'hash_equals(') && str_contains($api, 'HTTP_X_CSRF_TOKEN'), 'CSRF guard');
checkLifecycle(str_contains($model, 'ac.applicant_id = :applicant_id'), 'Ownership SQL');
checkLifecycle(str_contains($model, 'FOR UPDATE') && str_contains($model, 'beginTransaction()'), 'Transactional withdrawal');
checkLifecycle(str_contains($model, 'is_deleted = TRUE') && str_contains($model, 'deleted_at = NOW()'), 'Soft-delete');
checkLifecycle(str_contains($routes, "'POST', '/api/applicant/applications-v2/{id}/withdraw'"), 'POST route');
checkLifecycle(str_contains($routes, "'GET', '/api/applicant/applications-v2/{id}/lifecycle'"), 'Read route');
checkLifecycle(str_contains($view, 'appsWithdrawDialog'), 'Confirmation dialog');
checkLifecycle(str_contains($js, 'textContent') && !str_contains($js, 'innerHTML'), 'Safe DOM rendering');
checkLifecycle(!str_contains($model, 'UPDATE institution_preference') && !str_contains($model, 'UPDATE enrollment'), 'No official updates');
echo "PASS: Applicant lifecycle MVC source contracts\n";
