<?php
declare(strict_types=1);

/** Structural checks; run authenticated MySQL API QA separately. */
$root = dirname(__DIR__, 2);
$web = require $root . '/src/app/routes/web.php';
$api = require $root . '/src/app/routes/api.php';

$matches = static function (array $routes, string $method, string $path): int {
    return count(array_filter($routes, static fn(array $route): bool =>
        $route[0] === $method && $route[1] === $path));
};

foreach (['/applicant/schools', '/applicant/schools/{id}'] as $route) {
    if ($matches($web, 'GET', $route) !== 1) {
        throw new RuntimeException("Missing or duplicate web route: $route");
    }
}
if ($matches($api, 'GET', '/api/applicant/institutions-v2') !== 1) {
    throw new RuntimeException('Missing institutions v2 API route');
}

$webController = file_get_contents($root . '/src/app/controllers/web/ApplicantController.php');
$apiController = file_get_contents($root . '/src/app/controllers/api/ApplicantInstitutionApiController.php');
$model = file_get_contents($root . '/src/app/models/ApplicantInstitution.php');
$script = file_get_contents($root . '/src/public/assets/js/applicant/schools.js');
$sidebar = file_get_contents($root . '/src/app/views/partials/applicant/sidebar.php');
$layout = file_get_contents($root . '/src/app/views/layouts/applicant.php');

foreach ([$webController, $apiController] as $controller) {
    if (str_contains($controller, '->prepare(') || str_contains($controller, '->query(')) {
        throw new RuntimeException('SQL found outside model');
    }
}
foreach (['Auth::requireRole', 'renderSchoolPage'] as $term) {
    if (!str_contains($webController, $term)) throw new RuntimeException("Missing web contract: $term");
}
foreach (['Auth::requireApiRole', "['applicant']", 'Response::json'] as $term) {
    if (!str_contains($apiController, $term)) throw new RuntimeException("Missing API contract: $term");
}
foreach (['Database::connect()', '->prepare(', 'i.is_deleted = 0', 'iar.is_deleted = 0', 'ar.is_deleted = 0', 'array_values($schools)'] as $term) {
    if (!str_contains($model, $term)) throw new RuntimeException("Missing model contract: $term");
}
foreach (['/api/applicant/institutions-v2', '/applicant/schools/', 'schoolDetailsContent', 'schoolsFilters', 'schoolsRound'] as $term) {
    if (!str_contains($script, $term) && !str_contains($layout, $term)) {
        throw new RuntimeException("Missing client contract: $term");
    }
}
foreach ([$script, $sidebar, $layout] as $file) {
    if (str_contains($file, '/frontend-new/')) throw new RuntimeException('Legacy path remains');
}
if (str_contains($sidebar, 'data-not-ready="Schools"')) {
    throw new RuntimeException('Schools sidebar link is still disabled');
}
if (!str_contains($layout, 'data-school-id=')) {
    throw new RuntimeException('School ID missing from detail page shell');
}

// No data-model changes should be required for the read-only directory.
echo "PASS: Applicant Schools MVC source contracts\n";
