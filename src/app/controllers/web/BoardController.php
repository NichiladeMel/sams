<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../models/OfficialUser.php';
require_once __DIR__ . '/../../models/ReviewBoard.php';
require_once __DIR__ . '/../../models/Announcement.php';
require_once __DIR__ . '/../../models/Session.php';

class BoardController {
    public function index(array $params): void
    {
        $user = Auth::requireRole('board_member');
        $memberId = (int) $user['sub'];

        $boards = array_map(
            static function (array $board) use ($memberId): array {
                $boardId = (int) $board['id'];
                $unread = count(array_filter(
                    self::announcementItems($memberId, $boardId),
                    static fn(array $item): bool => !empty($item['unread'])
                ));

                return $board + [
                    'unread' => $unread,
                    'session' => [
                        'active' => self::isSessionActiveForBoard($boardId),
                    ],
                ];
            },
            ReviewBoard::findBoardsForMember($memberId)
        );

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
        $memberId = (int) $user['sub'];
        $official = $this->official($user);

        $boards = ReviewBoard::findBoardsForMember($memberId);

        // A member can sit on multiple boards; the stage stepper shows the admission
        // round of their first board (most members serve within a single round).
        $stages = $boards === [] ? ['names' => [], 'currentIndex' => 0] : Session::stagesForBoard((int) $boards[0]['id']);
        $roundStages = $stages['names'];
        $currentStageIndex = $stages['currentIndex'];

        $boardProgress = [];
        $activeSession = null;
        $upcomingSessions = [];

        foreach ($boards as $board) {
            $boardId = (int) $board['id'];
            $evaluationLevelId = Session::currentLevelForBoard($boardId);
            $summary = Session::verificationSummary($boardId, $evaluationLevelId);

            $boardProgress[] = [
                'name' => $board['name'],
                'total' => $summary['assigned'],
                'completed' => $summary['verified'],
            ];

            foreach (Session::allForBoard($boardId) as $session) {
                $isScheduled = empty($session['opened_at']);
                $isLive = !$isScheduled && empty($session['ended_at']) && empty($session['signed_off_at']);

                if ($isLive && $activeSession === null) {
                    $openedAt = new DateTimeImmutable($session['opened_at']);
                    $minutesSince = max(0, (int) floor((time() - $openedAt->getTimestamp()) / 60));

                    $activeSession = [
                        'board' => $board['name'],
                        'title' => $session['title'],
                        'openedAgo' => sprintf('%dh %dm', intdiv($minutesSince, 60), $minutesSince % 60),
                        'since' => $openedAt->format('g:i A'),
                        'writer' => $session['writer_name'] ?? 'Not assigned',
                    ];
                }

                if ($isScheduled) {
                    $scheduled = new DateTimeImmutable($session['scheduled_for']);

                    $upcomingSessions[] = [
                        'sortKey' => $scheduled->format('Y-m-d H:i:s'),
                        'id' => (string) $session['session_id'],
                        'month' => $scheduled->format('M'),
                        'day' => $scheduled->format('j'),
                        'weekday' => $scheduled->format('D'),
                        'time' => $scheduled->format('g:i A'),
                        'title' => $session['title'],
                        'board' => $board['name'],
                    ];
                }
            }
        }

        usort($upcomingSessions, static fn(array $a, array $b): int => strcmp($a['sortKey'], $b['sortKey']));
        $upcomingSessions = array_map(static function (array $session): array {
            unset($session['sortKey']);
            return $session;
        }, $upcomingSessions);

        $this->renderBoard($user, 'board/dashboard', [
            'title' => 'Dashboard',
            'pageTitle' => 'Dashboard',
            'currentPath' => '/board/dashboard',
            'officialUser' => $official + [
                'greetingName' => $official['name'],
            ],
            'roundStages' => $roundStages,
            'currentStageIndex' => $currentStageIndex,
            'boardProgress' => $boardProgress,
            'activeSession' => $activeSession,
            'upcomingSessions' => $upcomingSessions,
        ]);
    }

    public function show(array $params): void {
        $user = Auth::requireRole('board_member');

        $boardId = filter_var(
            $params['id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $board = $boardId === false 
            ? null
            : ReviewBoard::findForMember($boardId, (int) $user['sub']);

        if ($board !== null) {
            $board['session'] = [
                'active' => self::isSessionActiveForBoard((int) $board['id']),
            ];
        }

        $allowedTabs = ['announcements', 'sessions', 'members'];
        $tab = (string) ($_GET['tab'] ?? 'sessions');
        if (!in_array($tab, $allowedTabs, true)) {
            $tab = 'announcements';
        }

        if ($board === null) {
            http_response_code(404);
        }

        $databaseBoardId = $board['id'] ?? null;
        $boardAnnouncements = $databaseBoardId === null
            ? []
            : self::announcementItems((int) $user['sub'], $databaseBoardId);
        $announcements = $tab === 'announcements' ? $boardAnnouncements : [];
        $unreadAnnouncements = count(array_filter(
            $boardAnnouncements,
            static fn(array $item): bool => !empty($item['unread'])
        ));

        $extra = [
            'members' => $databaseBoardId === null
                ? []
                : self::memberTabData($board)['members'],
        ];

        if ($board !== null && $tab === 'sessions') {
            $extra += self::sessionTabData($board);
        }

        if ($board !== null) {
            $board['currentMemberId'] = (int) $user['sub'];
            $board['members'] = $extra['members'] ?? [];
            $board['sessions'] = $extra['sessions'] ?? [];
        }

        $name = $board['name'] ?? 'Board not found';

        $this->renderBoard($user, 'board/board-detail', [
            'title' => $name,
            'pageTitle' => $name,
            'currentPath' => '/board/boards',
            'breadcrumbs' => [
                ['label' => 'My Boards', 'url' => '/board/boards'],
                ['label' => $name],
            ],
            'officialUser' => $this->official($user),
            'board' => $board,
            'tab' => $tab,
            'announcements' => $announcements,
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

    /** Whether any session on this board is currently open (opened, not yet ended/signed off). */
    private static function isSessionActiveForBoard(int $boardId): bool
    {
        foreach (Session::allForBoard($boardId) as $session) {
            if (!empty($session['opened_at']) && empty($session['ended_at']) && empty($session['signed_off_at'])) {
                return true;
            }
        }

        return false;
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

    public function sessions(array $params): void
    {
        $user = Auth::requireRole('board_member');

        $boards = [];
        $sessions = [];

        foreach (ReviewBoard::findBoardsForMember((int) $user['sub']) as $board) {
            $board['members'] = ReviewBoard::findMembers((int) $board['id']);
            $board['session'] = ['active' => false];

            $dbSessions = Session::allForBoard((int) $board['id']);
            $board['sessions'] = [];

            foreach ($dbSessions as $session) {
                $mapped = $this->mapSession($session);

                $board['sessions'][] = $mapped;
                $sessions[] = array_merge($mapped, [
                    'boardId' => $board['id'],
                    'boardName' => $board['name'],
                ]);
            }

            $boards[] = $board;
        }

        usort($sessions, static function (array $a, array $b): int {
            if ($a['status'] !== $b['status']) {
                return $a['status'] === 'live' ? -1 : 1;
            }

            return strcmp($a['date'] . $a['time'], $b['date'] . $b['time']);
        });

        $this->renderBoard($user, 'board/sessions', [
            'title' => 'Session Manager',
            'pageTitle' => 'Session Manager',
            'currentPath' => '/board/sessions',
            'officialUser' => $this->official($user),
            'sessions' => $sessions,
            'boards' => $boards,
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

    private function mapSession(array $session): array
    {
        $scheduled = new DateTimeImmutable($session['scheduled_for']);
        $now = new DateTimeImmutable();

        if (!empty($session['ended_at']) || !empty($session['signed_off_at'])) {
            $status = 'completed';
        } elseif (!empty($session['opened_at'])) {
            $status = 'live';
        } else {
            $status = 'scheduled';
        }

        return [
            'id' => (string) $session['session_id'],
            'title' => $session['title'],
            'date' => $scheduled->format('Y-m-d'),
            'time' => $scheduled->format('H:i'),
            'writer' => $session['writer_name'] ?? 'Not assigned',
                'writerId' => $session['writer_ids'] ?? null,
                'writerIds' => $session['writer_ids'] ?? '',
            'status' => $status,
        ];
    }

    public function sessionWorkspace(array $params): void {
        $user = Auth::requireRole('board_member');
        $boards = ReviewBoard::findBoardsForMember((int) $user['sub']);

        foreach ($boards as &$board) {
            $board['members'] = ReviewBoard::findMembers((int) $board['id']);
            $board['sessions'] = Session::allForBoard((int) $board['id']);
        }
        unset($board);

        $boardId = filter_var(
            $_GET['board'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $sessionId = filter_var(
            $_GET['session_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $board = null;
        $session = null;

        foreach ($boards as $candidateBoard) {
            if ((int) $candidateBoard['id'] === $boardId) {
                $board = $candidateBoard;
                break;
            }
        }

        if ($board !== null && $sessionId !== false) {
            $session = Session::find($sessionId, $boardId);
        }

        if ($board === null || $session === null) {
            http_response_code(404);
            echo 'Session not found';
            return;
        }

        $sessionName = $session['title'];
        $sessionWriterIds = array_values(array_filter(array_map(
            'intval',
            explode(',', (string) ($session['writer_ids'] ?? ''))
        )));

        $this->renderBoard($user, 'board/session-workspace', [
            'title' => $sessionName,
            'currentPath' => '/board/boards',
            'breadcrumbs' => [
                ['label' => 'My Boards', 'url' => '/board/boards'],
                [
                    'label' => $board['name'],
                    'url' => '/board/boards/' . rawurlencode((string) $boardId) . '?tab=sessions'
                ],
                ['label' => $sessionName],
            ],
            'officialUser' => $this->official($user),
            'board' => $board,
            'sessionName' => $sessionName,
            'sessionId' => (int) $session['session_id'],
            'sessionWriterIds' => $sessionWriterIds,
            'styles' => [
                '/assets/css/board/boards.css',
                '/assets/css/board/review-lanes.css',
                '/assets/css/board/session-workspace.css',
                '/assets/css/shared/distance-map.css',
            ],
            'scripts' => [
                '/assets/js/shared/distance-map.js',
                '/assets/js/board/session-workspace.js',
            ],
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

    private static function sessionTabData(array $board): array
    {
        $boardId = (int) $board['id'];
        $sessions = [];
        $evaluationLevelId = Session::currentLevelForBoard($boardId);
        // null means every level is complete for this institution - nothing is "current" to count.
        $summary = Session::verificationSummary($boardId, $evaluationLevelId ?? 0);

        $roundCompletion = $evaluationLevelId === null ? null : Session::roundCompletion($boardId, $evaluationLevelId);
        $roundReady = $evaluationLevelId !== null && $roundCompletion === null
            && Session::roundReadyToComplete($boardId, $evaluationLevelId);
        $roundUndecided = ($evaluationLevelId !== null && $roundCompletion === null && !$roundReady)
            ? Session::roundUndecidedCount($boardId, $evaluationLevelId)
            : 0;

        foreach (Session::allForBoard($boardId) as $session) {
            $scheduled = new DateTimeImmutable($session['scheduled_for']);

            if (!empty($session['ended_at']) || !empty($session['signed_off_at'])) {
                $status = 'completed';
            } elseif (!empty($session['opened_at'])) {
                $status = 'live';
            } else {
                $status = 'scheduled';
            }

            $sessions[] = [
                'id' => (string) $session['session_id'],
                'title' => $session['title'],
                'date' => $scheduled->format('Y-m-d'),
                'time' => $scheduled->format('H:i'),
                'writer' => $session['writer_name'] ?? 'Not assigned',
                'status' => $status,
            ];
        }

        return [
            'sessions' => $sessions,
            'assigned' => $summary['assigned'],
            'reviewed' => $summary['verified'] + $summary['pending_signoff'],
            'pending' => $summary['not_reviewed'],
            'pendingSignoff' => $summary['pending_signoff'],
            'verified' => $summary['verified'],
            'rejected' => $summary['rejected'],
            'progress' => $summary['assigned'] > 0
                ? (int) round(($summary['verified'] / $summary['assigned']) * 100)
                : 0,
            'roundReady' => $roundReady,
            'roundUndecided' => $roundUndecided,
            'roundCompletedAt' => $roundCompletion !== null
                ? (new DateTimeImmutable($roundCompletion['completed_at']))->format('j M Y, g:i A')
                : null,
            'roundCompletedBy' => $roundCompletion['completed_by_name'] ?? null,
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
                'source' => $row['source'],
                'title' => $row['title'],
                'body' => $row['body'],
                'date' => (new DateTimeImmutable($row['created_at']))->format('j M Y'),
                'boardName' => $row['board_name'] ?? '',
                'canDelete' => $row['source'] === 'President'
                    && (int) $row['author_id'] === $viewerId,
                'unread' => !$row['is_read'],
            ],
            Announcement::findForBoardMember($boardId, $viewerId)
        );
    }

    private static function memberTabData(array $board): array {
        $members = ReviewBoard::findMembers((int) $board['id']);

        foreach ($members as &$member) {
            $member['initials'] = self::initials($member['name']);
        }
        unset($member);

        return [
            'members' => $members,
        ];
    }
}
