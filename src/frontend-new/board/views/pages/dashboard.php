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
    ['label' => 'Board Sessions', 'url' => '/official/sessions', 'icon' => 'sessions'],
    ['label' => 'Reports', 'url' => '/official/reports', 'icon' => 'reports'],
];

$accountMenu = [
    ['label' => 'Notifications', 'url' => '/official/notifications', 'icon' => 'notifications', 'badge' => 3],
    ['label' => 'Settings', 'url' => '/official/settings', 'icon' => 'settings'],
    ['label' => 'Help Centre', 'url' => '/official/help', 'icon' => 'help'],
];

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '/official/dashboard';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function renderBoardIcon(string $name, string $class = 'icon'): string
{
    $icons = [
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'applications' => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/>',
        'sessions' => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 8v6M23 11h-6"/>',
        'reports' => '<path d="M4 19V5M4 19h17"/><path d="m7 15 4-4 3 2 5-7"/>',
        'notifications' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.7 1l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.7-1l-1.7.7-1.4-2.4L5.3 15a8 8 0 0 1 0-2l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.7-1L9 7.4h2.8l.3 1.8a8 8 0 0 1 1.7 1l1.7-.7 1.4 2.4-1.4 1.1a8 8 0 0 1-.1 2z"/>',
        'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.6 9a2.5 2.5 0 1 1 4.2 1.8c-1.1 1-1.8 1.2-1.8 2.7"/><path d="M12 17h.01"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'close' => '<path d="m18 6-12 12M6 6l12 12"/>',
        'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/>',
        'logout' => '<path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>',
        'arrow-right' => '<path d="M5 12h14M12 5l7 7-7 7"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
        'graduation' => '<path d="m2 10 10-5 10 5-10 5-10-5Z"/><path d="M6 12v5c4 3 8 3 12 0v-5M22 10v6"/>',
    ];

    $content = $icons[$name] ?? $icons['dashboard'];

    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $content . '</svg>';
}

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
    <link rel="stylesheet" href="/frontend-new/shared/css/components/buttons.css">
    <link rel="stylesheet" href="/frontend-new/shared/css/utilities/layout.css">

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
