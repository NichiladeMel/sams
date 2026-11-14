<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
function ensure(bool $condition, string $description): void {
    if (!$condition) { fwrite(STDERR, "FAIL: $description\n"); exit(1); }
}
$api = file_get_contents($root . '/src/app/routes/api.php');
$web = file_get_contents($root . '/src/app/routes/web.php');
$model = file_get_contents($root . '/src/app/models/ApplicantAppeal.php');
$controller = file_get_contents($root . '/src/app/controllers/api/ApplicantAppealApiController.php');
$js = file_get_contents($root . '/src/public/assets/js/applicant/appeals.js');
foreach (['/api/applicant/appeals-v2', '/api/applicant/appeal-lists-v2', '/api/applicant/appeals-v2/{id}'] as $url) {
    ensure(str_contains($api, $url), "API route $url");
}
foreach (['/applicant/appeals', '/applicant/appeals/create', '/applicant/appeals/{id}'] as $url) {
    ensure(str_contains($web, $url), "MVC route $url");
}
ensure(str_contains($model, 'ac.applicant_id = :applicant_id'), 'Eligibility applicant guard');
ensure(str_contains($model, 'a.applicant_id = :applicant_id'), 'Appeal ownership guard');
ensure(str_contains($model, 'FOR UPDATE') && str_contains($model, 'beginTransaction()'), 'Transaction and list lock');
ensure(str_contains($model, "'status' => 'pending'"), 'Pending status creation');
ensure(!str_contains($model, 'UPDATE appeal') && !str_contains($model, 'DELETE FROM appeal'), 'No official decision mutation');
ensure(str_contains($controller, "requireApiRole(['applicant'])"), 'API role guard');
ensure(str_contains($controller, 'hash_equals(') && str_contains($controller, 'HTTP_X_CSRF_TOKEN'), 'CSRF enforcement');
ensure(str_contains($js, 'textContent') && !str_contains($js, 'innerHTML'), 'XSS-safe DOM rendering');
ensure(!str_contains($js, '/frontend-new/'), 'Canonical MVC links');
$layout = file_get_contents($root . '/src/app/views/layouts/applicant.php');
ensure(str_contains($layout, 'data-appeal-id'), 'Appeal details ID rendered by Applicant layout');
echo "PASS: Applicant Appeals MVC source contracts\n";
