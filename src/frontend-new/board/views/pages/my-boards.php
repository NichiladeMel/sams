<?php
declare(strict_types=1);

$frontendRoot = dirname(__DIR__, 3);
require_once $frontendRoot . '/board/views/partials/helpers.php';

$boards = require $frontendRoot . '/board/data/boards.php';

$officialUser = [
    'name' => 'Dr. R. Jayawardena',
    'initials' => 'RJ',
    'role' => 'Board President',
    'school' => 'Royal College',
    'cycle' => '2025/2026 Admission Cycle',
];

$mainMenu = [
    ['label' => 'Dashboard', 'url' => '/official/dashboard', 'icon' => 'dashboard'],
    ['label' => 'My Boards', 'url' => '/official/boards', 'icon' => 'applications'],
    ['label' => 'Session Manager', 'url' => '/official/sessions', 'icon' => 'sessions'],
];

$accountMenu = [
    ['label' => 'Notifications', 'url' => '/official/notifications', 'icon' => 'notifications', 'badge' => 3],
    ['label' => 'Settings', 'url' => '/official/settings', 'icon' => 'settings'],
    ['label' => 'Help Centre', 'url' => '/official/help', 'icon' => 'help'],
];

$pageTitle = 'My Boards';
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '/official/boards';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Boards | SAMS</title>

    <link rel="stylesheet" href="/frontend-new/shared/css/base/variables.css">
    <link rel="stylesheet" href="/frontend-new/shared/css/base/reset.css">
    <link rel="stylesheet" href="/frontend-new/shared/css/utilities/layout.css">
    <link rel="stylesheet" href="/frontend-new/shared/css/components/buttons.css">
    <link rel="stylesheet" href="/frontend-new/board/css/dashboard.css">
    <link rel="stylesheet" href="/frontend-new/board/css/boards.css">
</head>
<body>
<div class="board-app">
    <?php require $frontendRoot . '/board/views/partials/sidebar.php'; ?>

    <div class="board-main">
        <?php require $frontendRoot . '/board/views/partials/header.php'; ?>

        <main class="board-page-content">
            <div class="board-page-heading">
                <div>
                    <h1>My Boards</h1>
                    <p>Boards assigned to you for the current admission cycle.</p>
                </div>
                <span class="board-count">
                    <?= count($boards) ?> boards
                </span>
            </div>

            <?php if ($boards): ?>
                <ul class="board-card-grid">
                    <?php foreach ($boards as $board): ?>
                        <li>
                            <?php
                            $unread = count(array_filter(
                                $board['announcements'],
                                static fn(array $announcement): bool => !empty($announcement['unread'])
                            ));
                            require $frontendRoot . '/board/views/partials/boards/summary-card.php';
                            ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <section class="board-empty-state">
                    <h2>No boards assigned</h2>
                    <p>Your assigned boards will appear here.</p>
                </section>
            <?php endif; ?>
        </main>
    </div>
</div>

<div class="sidebar-overlay" data-sidebar-overlay hidden></div>
<script src="/frontend-new/board/js/dashboard.js" defer></script>
<script src="/frontend-new/board/js/boards.js" defer></script>
</body>
</html>
