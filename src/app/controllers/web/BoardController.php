<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../models/OfficialUser.php';
require_once __DIR__ . '/../../models/ReviewBoard.php';
require_once __DIR__ . '/../../models/Announcement.php';

class BoardController {
    public function index(array $params): void {
        $user = Auth::requireRole('board_member');

        // MOCK DATA: replaced by a model query in the backend iteration
        $boards = require __DIR__ . '/../../mock/boards.php';
        foreach ($boards as &$board) {
            $board['unread'] = 0;
        }
        unset($board);

        $this->renderBoard($user, 'board/my-boards', [
            'title' => 'My Boards',
            'pageTitle' => 'My Boards',
            'currentPath' => '/board/boards',
            'heading' => 'My Boards',
            'officialUser' => $this->official($user),
            'boards' => $boards,
            'styles' => ['/assets/css/board/boards.css'],
            'scripts' => ['/assets/js/board/boards.js'],
        ]);
    }

    public function dashboard(array $params): void {
        $user = Auth::requireRole('board_member');
        $official = $this->official($user);

        // MOCK DATA: each block below gets replaced by a real model query, one per iteration.
        // Paste the definitions from the old dashboard.php here, unchanged:
        // $roundStages, $currentStageIndex, $currentStageClosesOn,
        // $boardProgress, $activeSession, $upcomingSessions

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


        $this->renderBoard($user, 'board/dashboard', [
            'title' => 'Dashboard',
            'pageTitle' => 'Dashboard',
            'currentPath' => '/board/dashboard',
            'officialUser' => $official + [
                'greetingName' => $official['name'],
                'school' => 'Royal College',
                'cycle' => '2025/2026 Admission Cycle',
            ],
            'roundStages' => $roundStages,
            'currentStageIndex' => $currentStageIndex,
            'currentStageClosesOn' => $currentStageClosesOn,
            'boardProgress' => $boardProgress,
            'activeSession' => $activeSession,
            'upcomingSessions' => $upcomingSessions,
        ]);
    }

    public function show(array $params): void {
        $user = Auth::requireRole('board_member');

        // MOCK DATA: replaced by a model query in the backend iteration
        $boards = require __DIR__ . '/../../mock/boards.php';

        $board = null;
        foreach ($boards as $candidate) {
            if ($candidate['id'] === $params['id']) {
                $board = $candidate;
                break;
            }
        }

        if ($board !== null) {
            $seedBoardIds = ['board-a' => 1, 'board-b' => 2];
            $board['databaseId'] = $seedBoardIds[$board['id']] ?? null;
            $board['isPresident'] = false;

            foreach (ReviewBoard::findBoardsForMember((int) $user['sub']) as $membership) {
                if ((int) $membership['boardId'] === $board['databaseId']) {
                    $board['isPresident'] = $membership['role'] === 'president';
                    break;
                }
            }
        }

        $allowedTabs = ['announcements', 'sessions', 'members'];
        $tab = (string) ($_GET['tab'] ?? 'sessions');
        if (!in_array($tab, $allowedTabs, true)) {
            $tab = 'announcements';
        }

        if ($board === null) {
            http_response_code(404);
        }

        $databaseBoardId = $board['databaseId'] ?? null;
        $announcements = $databaseBoardId === null || $tab !== 'announcements'
            ? []
            : self::announcementItems((int) $user['sub'], $databaseBoardId);
        $unreadAnnouncements = 0;

        $extra = match (true) {
            $board === null     => [],
            $tab === 'sessions' => self::sessionTabData($board),
            $tab === 'members'  => self::memberTabData($board),
            default             => [],
        };

        $name = $board['name'] ?? 'Board not found';

        $this->renderBoard($user, 'board/board-detail', [
            'title'               => $name,
            'pageTitle'           => $name,
            'currentPath'         => '/board/boards',
            'breadcrumbs'         => [
                ['label' => 'My Boards', 'url' => '/board/boards'],
                ['label' => $name],
            ],
            'officialUser'        => $this->official($user),
            'board'               => $board,
            'tab'                 => $tab,
            'announcements'       => $announcements,
            'unreadAnnouncements' => $unreadAnnouncements,
            'sessionDrawerBoards' => $tab === 'sessions' && $board ? [$board] : [],
            'styles' => [
                '/assets/css/board/boards.css',
                '/assets/css/board/notifications.css',
                '/assets/css/board/board-announcements.css',
                ...($tab === 'sessions' ? [
                    '/assets/css/board/review-lanes.css',
                    '/assets/css/board/verification-summary.css',
                    '/assets/css/board/session-details-drawer.css',
                ] : []),
            ],
            'scripts' => [
                '/assets/js/board/boards.js',
                '/assets/js/services/api.js',
                '/assets/js/board/board-announcements.js',
                ...($tab === 'sessions' ? ['/assets/js/board/session-details-drawer.js'] : []),
            ],
        ] + $extra);
    }

    private static function initials(string $name): string {
        $letters = '';
        foreach (preg_split('/\s+/', trim($name)) as $word) {
            if ($word !== '') {
                $letters .= mb_strtoupper(mb_substr($word, 0, 1));
            }
        }
        return mb_substr($letters, 0, 2);
    }

    private function official(array $user): array {
        $row = OfficialUser::findById((int) $user['sub']);
        return [
            'name' => $row['name'],
            'initials' => self::initials($row['name']),
            'role' => 'Board Member',
        ];
    }

    public function sessions(array $params): void {
        $user = Auth::requireRole('board_member');

        $boards = require __DIR__ . '/../../mock/boards.php';

        $sessions = [];

        foreach ($boards as $board) {
            foreach ($board['sessions'] as $session) {
                // The Session Manager page displays live and upcoming sessions.
                if ($session['status'] === 'completed') {
                    continue;
                }

                $sessions[] = array_merge($session, [
                    'boardId'   => $board['id'],
                    'boardName' => $board['name'],
                ]);
            }
        }

        // Live sessions first, followed by scheduled sessions in date order.
        usort($sessions, static function (array $a, array $b): int {
            if ($a['status'] !== $b['status']) {
                return $a['status'] === 'live' ? -1 : 1;
            }

            return strcmp($a['date'] . $a['time'], $b['date'] . $b['time']);
        });

        $this->renderBoard($user, 'board/sessions', [
            'title'        => 'Session Manager',
            'pageTitle'    => 'Session Manager',
            'currentPath'  => '/board/sessions',
            'officialUser' => $this->official($user),
            'sessions'     => $sessions,
            'boards'       => $boards,
            'sessionDrawerBoards' => $boards,
            'styles' => [
                '/assets/css/board/sessions.css',
                '/assets/css/board/session-details-drawer.css',
            ],
            'scripts' => [
                '/assets/js/board/sessions.js',
                '/assets/js/board/session-details-drawer.js',
            ],
        ]);
    }

    public function sessionWorkspace(array $params): void {
        $user = Auth::requireRole('board_member');
        $boards = require __DIR__ . '/../../mock/boards.php';
        $boardId = $_GET['board'] ?? '';
        $sessionName = $_GET['session'] ?? '';
        $board = array_column($boards, null, 'id')[is_string($boardId) ? $boardId : ''] ?? null;

        if ($board === null || !is_string($sessionName) || trim($sessionName) === '') {
            http_response_code(404);
            echo 'Session not found';
            return;
        }

        $this->renderBoard($user, 'board/session-workspace', [
            'title' => $sessionName,
            'currentPath' => '/board/boards',
            'breadcrumbs' => [
                ['label' => 'My Boards', 'url' => '/board/boards'],
                ['label' => $board['name'], 'url' => '/board/boards/' . rawurlencode($boardId) . '?tab=sessions'],
                ['label' => $sessionName],
            ],
            'officialUser' => $this->official($user),
            'board' => $board,
            'sessionName' => $sessionName,
            'styles' => [
                '/assets/css/board/boards.css',
                '/assets/css/board/review-lanes.css',
                '/assets/css/board/session-workspace.css',
            ],
            'scripts' => ['/assets/js/board/session-workspace.js'],
        ]);
    }

    public function notifications(array $params): void {
        $user = Auth::requireRole('board_member');

        $notifications = self::announcementItems((int) $user['sub']);

        $this->renderBoard($user, 'board/notifications', [
            'title'         => 'Notifications',
            'pageTitle'     => 'Notifications',
            'currentPath'   => '/board/notifications',
            'officialUser'  => $this->official($user),
            'announcements' => $notifications,
            'headerAnnouncements' => $notifications,
            'styles'        => [
                '/assets/css/board/boards.css',
                '/assets/css/board/notifications.css',
            ],
            'scripts'       => [
                '/assets/js/board/boards.js',
                '/assets/js/board/notifications.js',
            ],
        ]);
    }

    public function settings(array $params): void {
        $this->comingSoon('Settings', '/board/settings');
    }

    public function help(array $params): void {
        $this->comingSoon('Help Centre', '/board/help');
    }

    private function comingSoon(string $title, string $path): void {
        $user = Auth::requireRole('board_member');

        $this->renderBoard($user, 'board/coming-soon', [
            'title' => $title,
            'pageTitle' => $title,
            'currentPath' => $path,
            'heading' => $title,
            'officialUser' => $this->official($user),
        ]);
    }

    private static function sessionTabData(array $board): array {
        $order = ['live' => 0, 'scheduled' => 1, 'completed' => 2];

        $sessions = $board['sessions'];
        usort($sessions, static function (array $a, array $b) use ($order): int {
            $byStatus = $order[$a['status']] <=> $order[$b['status']];
            if ($byStatus !== 0) {
                return $byStatus;
            }
            return $a['status'] === 'completed'
                ? strcmp($b['date'], $a['date'])
                : strcmp($a['date'], $b['date']);
        });

        $assigned = (int) $board['assigned'];
        $reviewed = (int) $board['reviewed'];

        return [
            'sessions' => $sessions,
            'assigned' => $assigned,
            'reviewed' => $reviewed,
            'pending' => max(0, $assigned - $reviewed),
            'progress' => $assigned > 0 ? (int) round(($reviewed / $assigned) * 100) : 0,
        ];
    }

    private function renderBoard(array $user, string $view, array $data): void {
        $data['headerAnnouncements'] ??= self::announcementItems((int) $user['sub']);
        View::render($view, $data, 'board');
    }

    private static function announcementItems(int $viewerId, ?int $boardId = null): array {
        return array_map(
            static fn(array $row): array => [
                'id' => (string) $row['announcement_id'],
                'author' => $row['author_name'],
                'authorInitials' => self::initials($row['author_name']),
                'source' => 'President',
                'title' => $row['title'],
                'body' => $row['body'],
                'date' => (new DateTimeImmutable($row['created_at']))->format('j M Y'),
                'boardName' => $row['board_name'] ?? '',
                'canDelete' => (int) $row['author_id'] === $viewerId,
                'unread' => false,
            ],
            Announcement::findForBoardMember($boardId, $viewerId)
        );
    }

    private static function memberTabData(array $board): array {
        $members = $board['members'];

        // President first; everyone else keeps their original order
        usort($members, static fn(array $a, array $b): int =>
            ($b['role'] === 'President') <=> ($a['role'] === 'President'));

        return ['members' => $members];
    }
}
