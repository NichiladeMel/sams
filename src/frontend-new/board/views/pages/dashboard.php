<?php
declare(strict_types=1);

$frontendRoot = '/frontend-new/';
$partialsDir = dirname(__DIR__) . '/partials';
require_once $partialsDir . '/helpers.php';

$officialUser = [
    'name' => 'Dr. R. Jayawardena',
    'greetingName' => 'Dr. Jayawardena',
    'initials' => 'RJ',
    'role' => 'Board President',
    'school' => 'Royal College',
    'cycle' => '2025/2026 Admission Cycle',
];

$schoolNotice = [
    'tag' => 'Royal College Admin',
    'text' => 'Board schedules for Stage 2 must be submitted to the Zonal Director by 28 February 2026.',
];

$roundStages = [
    'Screening',
    'Verification',
    'Interview',
    'Scoring',
    'Results',
];

$currentStageIndex = 1;
$currentStageClosesOn = '28 February 2026';

$boardProgress = [
    ['name' => 'Board A', 'total' => 156, 'completed' => 89],
    ['name' => 'Board B', 'total' => 98, 'completed' => 42],
];

$activeSession = [
    'board' => 'Board A',
    'title' => 'Verification batch 2',
    'openedAgo' => '2h 14m',
    'since' => '7:12 AM',
    'writer' => 'Mr. A. Fernando',
];

$upcomingSessions = [
    [
        'id' => 's3',
        'month' => 'Feb',
        'day' => '17',
        'weekday' => 'Mon',
        'time' => '9:00 AM',
        'title' => 'Verification batch 3',
        'board' => 'Board A',
    ],
    [
        'id' => 's4',
        'month' => 'Feb',
        'day' => '19',
        'weekday' => 'Wed',
        'time' => '9:00 AM',
        'title' => 'Verification batch 2',
        'board' => 'Board B',
    ],
    [
        'id' => 's5',
        'month' => 'Feb',
        'day' => '21',
        'weekday' => 'Fri',
        'time' => '10:30 AM',
        'title' => 'Verification batch 4',
        'board' => 'Board A',
    ],
];

$mainMenu = [
    ['label' => 'Dashboard', 'url' => '/official/dashboard', 'icon' => 'dashboard'],
    // ['label' => 'Applications', 'url' => '/official/applications', 'icon' => 'applications'],
    ['label' => 'My Boards', 'url' => '/official/sessions', 'icon' => 'sessions'],
    ['label' => 'Sessions', 'url' => '/official/reports', 'icon' => 'reports'],
];

$accountMenu = [
    ['label' => 'Notifications', 'url' => '/official/notifications', 'icon' => 'notifications', 'badge' => 3],
    ['label' => 'Settings', 'url' => '/official/settings', 'icon' => 'settings'],
    ['label' => 'Help Centre', 'url' => '/official/help', 'icon' => 'help'],
];

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '/official/dashboard';

$pageTitle = 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | SAMS</title>

    <!-- Reuse the shared design system; do not duplicate it in the Board slice. -->
    <link rel="stylesheet" href="/frontend-new/shared/css/base/variables.css">
    <link rel="stylesheet" href="/frontend-new/shared/css/base/reset.css">
    <link rel="stylesheet" href="/frontend-new/shared/css/utilities/layout.css">
    <link rel="stylesheet" href="/frontend-new/shared/css/components/buttons.css">

    <!-- Board-only styling -->
    <link rel="stylesheet" href="/frontend-new/board/css/dashboard.css">
</head>
<body>
<div class="board-app">
    <?php require $partialsDir . '/sidebar.php'; ?>

    <div class="board-main">
        <?php require $partialsDir . '/header.php'; ?>

        <main class="dashboard-content">
            <div class="dashboard-primary">
                <section class="welcome-section" aria-labelledby="welcome-heading">
                    <h1 id="welcome-heading">
                        <span id="greeting">Good morning</span>,
                        <?= e($officialUser['greetingName']) ?>
                    </h1>
                    <p class="welcome-meta">
                        <?= e($officialUser['role']) ?>
                        <span aria-hidden="true">·</span>
                        <?= e($officialUser['school']) ?>
                        <span aria-hidden="true">·</span>
                        <?= e($officialUser['cycle']) ?>
                    </p>
                </section>

                <section class="school-notice" role="status">
                    <span class="notice-tag"><?= e($schoolNotice['tag']) ?></span>
                    <p><?= e($schoolNotice['text']) ?></p>
                    <a class="notice-link" href="/official/notifications">View</a>
                </section>

                <div class="pipeline-wrap">
                    <?php require $partialsDir . '/pipeline-progress.php'; ?>
                </div>
            </div>

            <div class="dashboard-secondary">
                <?php require $partialsDir . '/session-panel.php'; ?>
            </div>
        </main>
    </div>
</div>

<div class="sidebar-overlay" data-sidebar-overlay hidden></div>

<script src="/frontend-new/board/js/dashboard.js" defer></script>
</body>
</html>
