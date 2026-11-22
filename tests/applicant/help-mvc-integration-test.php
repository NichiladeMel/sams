<?php
declare(strict_types=1);
/** Batch 10: Help is a real guarded MVC route, with only implemented page links. */
$src = dirname(__DIR__, 2) . '/src';
$routes = require $src . '/app/routes/web.php';
$paths = [];
foreach ($routes as $route) {
    if ($route[0] === 'GET') $paths[$route[1]] = $route;
}
$check = static function (bool $ok, string $msg): void {
    if (!$ok) { fwrite(STDERR, "FAIL: $msg\n"); exit(1); }
};
$check(isset($paths['/applicant/help']), 'Help route exists');
$check($paths['/applicant/help'][2] === 'ApplicantController'
    && $paths['/applicant/help'][3] === 'help', 'Help route controller/method');
$controller = file_get_contents($src . '/app/controllers/web/ApplicantController.php');
$check((bool)preg_match('/function help\(array \$params\): void\s*\{\s*Auth::requireRole\(\'applicant\'\);[\s\S]*?View::render\(\'applicant\/help\'/s', $controller),
    'Role guard precedes Help render');
$view = file_get_contents($src . '/app/views/pages/applicant/help.php');
$sidebar = file_get_contents($src . '/app/views/partials/applicant/sidebar.php');
$js = file_get_contents($src . '/public/assets/js/applicant/help.js');
$css = file_get_contents($src . '/public/assets/css/applicant/help.css');
$check($view !== false && !str_contains($view, '/frontend-new/')
    && !str_contains($view, 'sams_url_html'), 'Help uses only MVC URLs');
$check(str_contains($sidebar, 'href="/applicant/help"')
    && !str_contains($sidebar, 'data-not-ready="Help"'), 'Help is not blocked by placeholder');
$check(str_contains($view, 'id="helpSearch"')
    && str_contains($view, 'data-help-category')
    && str_contains($view, '<details'), 'Accessible FAQs and search markup');
$check(str_contains($js, 'textContent') && !str_contains($js, 'innerHTML'), 'Safe FAQ client rendering');
$check(str_contains($css, '@media') && str_contains($css, '[hidden]'), 'Responsive and hidden state CSS');
$links = [];
preg_match_all('/\'link\'\s*=>\s*\'(\/applicant\/[^\']+)\'/s', $view, $matches);
$links = $matches[1];
$check(count($links) >= 10, 'FAQ links are present');
foreach ($links as $path) $check(isset($paths[$path]), 'FAQ points to existing route: ' . $path);
preg_match_all('/href="(\/applicant\/[^"\s]+)"/', $view, $static);
foreach ($static[1] as $path) $check(isset($paths[$path]), 'Quick link route exists: ' . $path);
$check(!str_contains($view, 'mailto:') && !str_contains($view, 'tel:'), 'No invented support contacts');
echo "PASS: Batch10 guarded Help MVC, FAQ destinations, accessibility/source contracts\n";
