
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

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '/official/boards';
$boardId = (string) ($_GET['boardId'] ?? '');

if ($boardId === '') {
    $prefix = '/official/boards/';
    if (strpos($currentPath, $prefix) === 0) {
        $boardId = trim(substr($currentPath, strlen($prefix)), '/');
    }
}

$board = null;
foreach ($boards as $candidate) {
    if ($candidate['id'] === $boardId) {
        $board = $candidate;
        break;
    }
}

$allowedTabs = ['announcements', 'sessions', 'members'];
$tab = (string) ($_GET['tab'] ?? 'announcements');

if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'announcements';
}

$pageTitle = $board ? $board['name'] : 'Board not found';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= boardEscape($pageTitle) ?> | SAMS</title>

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

        <?php if (!$board): ?>
            <main class="board-page-content">
                <section class="board-not-found">
                    <h1>Board not found</h1>
                    <p>This board doesn't exist or you are no longer assigned to it.</p>
                    <a class="board-primary-button" href="/official/boards">
                        <?= renderBoardIcon('chevron-right', 'icon back-icon') ?>
                        Back to My Boards
                    </a>
                </section>
            </main>
        <?php else: ?>
            <main class="board-page-content">
                <div class="board-detail-heading">
                    <div>
                        <h1><?= boardEscape($board['name']) ?></h1>
                        <p><?= boardEscape($board['institution']) ?></p>
                    </div>
                    <a class="board-back-link" href="/official/boards">
                        <?= renderBoardIcon('chevron-right', 'icon back-icon') ?>
                        My Boards
                    </a>
                </div>

                <?php
                $unreadAnnouncements = count(array_filter(
                    $board['announcements'],
                    static fn(array $item): bool => !empty($item['unread'])
                ));

                require $frontendRoot . '/board/views/partials/boards/tabs.php';
                ?>

                <section
                    class="board-tab-panel"
                    id="<?= boardEscape($board['id']) ?>-panel-<?= boardEscape($tab) ?>"
                    role="tabpanel"
                    aria-labelledby="<?= boardEscape($board['id']) ?>-tab-<?= boardEscape($tab) ?>"
                >
                    <?php
                    switch ($tab) {
                        case 'members':
                            require $frontendRoot . '/board/views/partials/boards/members-tab.php';
                            break;

                        case 'sessions':
                            require $frontendRoot . '/board/views/partials/boards/sessions-tab.php';
                            break;

                        default:
                            require $frontendRoot . '/board/views/partials/boards/announcements-tab.php';
                            break;
                    }
                    ?>
                </section>
            </main>
        <?php endif; ?>
    </div>
</div>

<div class="sidebar-overlay" data-sidebar-overlay hidden></div>
<script src="/frontend-new/board/js/dashboard.js" defer></script>
<script src="/frontend-new/board/js/boards.js" defer></script>
</body>
</html>
