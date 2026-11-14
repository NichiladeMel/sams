<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
function checkNotifications(bool $ok, string $message): void { if (!$ok) { fwrite(STDERR, "FAIL: $message\n"); exit(1); } }
$model = file_get_contents($root . '/src/app/models/ApplicantNotification.php');
$api = file_get_contents($root . '/src/app/controllers/api/ApplicantNotificationApiController.php');
$view = file_get_contents($root . '/src/app/views/pages/applicant/notifications.php');
$js = file_get_contents($root . '/src/public/assets/js/applicant/notifications.js');
$routes = file_get_contents($root . '/src/app/routes/api.php');
checkNotifications(str_contains($model,'ac.applicant_id = :applicant_id'), 'Scoped ownership filter');
checkNotifications(str_contains($model,'LIMIT :limit OFFSET :offset'), 'Bounded pagination');
checkNotifications(!str_contains($model,'UPDATE notification_log'), 'No fake read state');
checkNotifications(str_contains($api,"requireApiRole(['applicant'])"), 'Authenticated API');
checkNotifications(str_contains($routes, "'/api/applicant/notifications-v2'"), 'Registered endpoint');
checkNotifications(str_contains($view,'ap09Items') && str_contains($view,'ap09Category'), 'Filter/detail UI');
checkNotifications(str_contains($js,'textContent') && !str_contains($js,'innerHTML'), 'Safe notification DOM');
checkNotifications(!str_contains($js,'localStorage'), 'No client secret storage');
echo "PASS: Batch09 notifications source contracts\n";
