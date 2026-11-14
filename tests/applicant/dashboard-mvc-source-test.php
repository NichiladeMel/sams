<?php
declare(strict_types=1);

/** Source-contract checks for the first Applicant MVC migration increment. */
$src = dirname(__DIR__, 2) . '/src';
$apiRoutes = require $src . '/app/routes/api.php';
$webRoutes = require $src . '/app/routes/web.php';

function assertRoute(array $routes, string $method, string $path, string $class): void
{
    foreach ($routes as $route) {
        if ($route[0] === $method && $route[1] === $path && $route[2] === $class) {
            return;
        }
    }
    fwrite(STDERR, "Missing $method $path => $class\n");
    exit(1);
}

assertRoute($webRoutes, 'GET', '/applicant/dashboard', 'ApplicantController');
assertRoute($apiRoutes, 'GET', '/api/applicant/dashboard-v2', 'ApplicantDashboardApiController');

$controller = file_get_contents($src . '/app/controllers/api/ApplicantDashboardApiController.php');
$model = file_get_contents($src . '/app/models/ApplicantDashboard.php');
$view = file_get_contents($src . '/app/views/pages/applicant/dashboard.php');
$layout = file_get_contents($src . '/app/views/layouts/applicant.php');

foreach (['Auth::requireApiRole', 'ApplicantDashboard::findByApplicantId', 'Response::json'] as $needle) {
    if (!str_contains($controller, $needle)) {
        fwrite(STDERR, "Missing API contract: $needle\n");
        exit(1);
    }
}
if (str_contains($controller, 'SELECT ') || !str_contains($model, 'Database::connect()')) {
    fwrite(STDERR, "SQL must stay in the model.\n");
    exit(1);
}
if (str_contains($view, '/frontend-new/') || !str_contains($layout, '/assets/css/applicant/')) {
    fwrite(STDERR, "Applicant view still uses legacy asset paths.\n");
    exit(1);
}
if (!is_file($src . '/public/assets/images/applicant/icons.svg')) {
    fwrite(STDERR, "Applicant icons missing.\n");
    exit(1);
}
echo "PASS: Applicant dashboard MVC source contracts\n";
