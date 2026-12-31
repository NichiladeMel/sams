<?php
declare(strict_types=1);
/** Batch 10: regression guard against reintroducing dead/legacy Dashboard links. */
$src = dirname(__DIR__, 2) . '/src';
$view = file_get_contents($src . '/app/views/pages/applicant/dashboard.php');
$js = file_get_contents($src . '/public/assets/js/applicant/dashboard.js');
$layout = file_get_contents($src . '/app/views/layouts/applicant.php');
$check = static function (bool $condition, string $message): void {
    if (!$condition) { fwrite(STDERR, "FAIL: $message\n"); exit(1); }
};
$check(!str_contains($view, 'data-not-ready'), 'Dashboard static shortcuts are enabled');
$check(!str_contains($js, 'data-not-ready') && !str_contains($js, 'dataset.notReady'),
    'Dashboard dynamic links cannot be blocked');
$check(str_contains($view, 'href="/applicant/applications"')
    && str_contains($view, 'href="/applicant/notifications"'), 'View All links use MVC pages');
$check(str_contains($js, '`/applicant/applications/${encodeURIComponent(id)}`'),
    'Application row details URL is canonical');
$check(str_contains($js, '`/applicant/children/${encodeURIComponent(child.id)}`'),
    'Child card details URL is canonical');
$check(str_contains($js, 'applicationsById.has(String(id))')
    && str_contains($js, 'View applications'), 'Actions only deep-link known own application');
$check(!str_contains($js, '/applicant/application-details?id='), 'No legacy details URL');
$check(!str_contains($js, 'showApplication(') && !str_contains($layout, 'applicationDialog'),
    'Obsolete partial application modal removed');
$routes = require $src . '/app/routes/web.php';
foreach (['/applicant/applications/{id}', '/applicant/children/{id}', '/applicant/notifications'] as $pattern) {
    $check((bool)array_filter($routes, static fn (array $r) => $r[0] === 'GET' && $r[1] === $pattern),
        'Dashboard destination route exists: ' . $pattern);
}
echo "PASS: Batch10 Dashboard navigation and stale-placeholder regression checks\n";
