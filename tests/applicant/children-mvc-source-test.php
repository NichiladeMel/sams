<?php
declare(strict_types=1);

// Structural regression test for MVC migration. Real CRUD tests require MySQL.
$root = dirname(__DIR__, 2);
$routes = require $root . '/src/app/routes/web.php';
$apiRoutes = require $root . '/src/app/routes/api.php';
$lookup = static fn (array $table, string $method, string $path): bool =>
    count(array_filter($table, static fn (array $item): bool => $item[0] === $method && $item[1] === $path)) === 1;
foreach ([
    ['GET', '/applicant/children'],
    ['GET', '/applicant/children/add'],
    ['GET', '/applicant/children/{id}'],
    ['GET', '/applicant/children/{id}/edit'],
] as [$method, $path]) {
    if (!$lookup($routes, $method, $path)) throw new RuntimeException("Missing page route $path");
}
foreach (['GET', 'POST'] as $method) {
    if (!$lookup($apiRoutes, $method, '/api/applicant/children-v2')) {
        throw new RuntimeException("Missing $method API route");
    }
}
$controller = file_get_contents($root . '/src/app/controllers/api/ApplicantChildApiController.php');
$model = file_get_contents($root . '/src/app/models/ApplicantChild.php');
$script = file_get_contents($root . '/src/public/assets/js/applicant/children.js');
if (str_contains($controller, '->prepare(') || str_contains($controller, '->query(')) {
    throw new RuntimeException('SQL must live in the model');
}
foreach (['beginTransaction', 'rollBack', 'FOR UPDATE', 'is_deleted = TRUE', 'applicant_id = :applicant_id'] as $required) {
    if (!str_contains($model, $required)) throw new RuntimeException("Missing model contract: $required");
}
foreach (['X-CSRF-Token', 'hash_equals', 'requireApiRole'] as $required) {
    if (!str_contains($controller, $required)) throw new RuntimeException("Missing API security contract: $required");
}
if (str_contains($script, '/frontend-new/') || str_contains($script, 'SAMSApplicantSecurity')) {
    throw new RuntimeException('Client still references legacy frontend/security');
}
foreach (['children', 'child-add', 'child-edit', 'child-details'] as $view) {
    if (!str_contains(file_get_contents($root . '/src/app/views/layouts/applicant.php'), 'data-applicant-view')) {
        throw new RuntimeException("Missing view marker for $view");
    }
}
echo "PASS: Applicant My Children MVC source contracts\n";
