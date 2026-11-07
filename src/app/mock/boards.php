<?php
declare(strict_types=1);

return [
    [
        'id' => 'board-a',
        'name' => 'Verification Board A',
        'stage' => 'Stage 2 — Verification',
        'institution' => 'Royal College',
        'isPresident' => true,
        'session' => [
            'active' => true,
            'title' => 'Verification batch 2',
            'since' => '7:12 AM',
        ],
        'members' => [
            ['id' => 'm1', 'name' => 'Dr. R. Jayawardena', 'initials' => 'RJ', 'role' => 'President', 'currentTask' => 'Presiding over the session'],
            ['id' => 'm2', 'name' => 'Mr. A. Fernando', 'initials' => 'AF', 'role' => 'Member', 'currentTask' => 'Recording minutes as session writer'],
            ['id' => 'm3', 'name' => 'Mrs. S. Perera', 'initials' => 'SP', 'role' => 'Member', 'currentTask' => 'Currently reviewing SAMS-2026-00123'],
            ['id' => 'm4', 'name' => 'Mr. K. Nadarajah', 'initials' => 'KN', 'role' => 'Member', 'currentTask' => 'Currently reviewing SAMS-2026-00131'],
        ],
        'sessions' => [
            ['id' => 'a1', 'title' => 'Verification batch 1', 'date' => '2026-02-10', 'time' => '09:00', 'writer' => 'Mr. A. Fernando', 'status' => 'completed', 'reviewed' => 52],
            ['id' => 'a2', 'title' => 'Verification batch 2', 'date' => '2026-02-14', 'time' => '07:12', 'writer' => 'Mr. A. Fernando', 'status' => 'live', 'reviewed' => 37],
            ['id' => 'a3', 'title' => 'Verification batch 3', 'date' => '2026-02-17', 'time' => '09:00', 'writer' => 'Mrs. S. Perera', 'status' => 'scheduled', 'reviewed' => null],
            ['id' => 'a4', 'title' => 'Verification batch 4', 'date' => '2026-02-21', 'time' => '10:30', 'writer' => 'Mr. A. Fernando', 'status' => 'scheduled', 'reviewed' => null],
            ['id' => 'a5', 'title' => 'Verification batch 5', 'date' => '2026-02-24', 'time' => '09:00', 'writer' => 'Mr. K. Nadarajah', 'status' => 'scheduled', 'reviewed' => null],
            ['id' => 'a6', 'title' => 'Verification batch 6', 'date' => '2026-02-26', 'time' => '09:00', 'writer' => 'Mrs. S. Perera', 'status' => 'scheduled', 'reviewed' => null],
        ],
        'assigned' => 156,
        'reviewed' => 89,
    ],
    [
        'id' => 'board-b',
        'name' => 'Verification Board B',
        'stage' => 'Stage 2 — Verification',
        'institution' => 'Royal College',
        'isPresident' => false,
        'session' => ['active' => false],
        'members' => [
            ['id' => 'm5', 'name' => 'Dr. R. Jayawardena', 'initials' => 'RJ', 'role' => 'President'],
            ['id' => 'm6', 'name' => 'Mrs. D. Wickramasinghe', 'initials' => 'DW', 'role' => 'Member'],
            ['id' => 'm7', 'name' => 'Mr. M. Rizwan', 'initials' => 'MR', 'role' => 'Member'],
        ],
        'sessions' => [
            ['id' => 'b1', 'title' => 'Verification batch 1', 'date' => '2026-02-11', 'time' => '09:00', 'writer' => 'Mr. M. Rizwan', 'status' => 'completed', 'reviewed' => 42],
            ['id' => 'b2', 'title' => 'Verification batch 2', 'date' => '2026-02-19', 'time' => '09:00', 'writer' => 'Mrs. D. Wickramasinghe', 'status' => 'scheduled', 'reviewed' => null],
            ['id' => 'b3', 'title' => 'Verification batch 3', 'date' => '2026-02-23', 'time' => '09:00', 'writer' => 'Mr. M. Rizwan', 'status' => 'scheduled', 'reviewed' => null],
            ['id' => 'b4', 'title' => 'Verification batch 4', 'date' => '2026-02-25', 'time' => '10:30', 'writer' => 'Mrs. D. Wickramasinghe', 'status' => 'scheduled', 'reviewed' => null],
            ['id' => 'b5', 'title' => 'Verification batch 5', 'date' => '2026-02-27', 'time' => '09:00', 'writer' => 'Mr. M. Rizwan', 'status' => 'scheduled', 'reviewed' => null],
        ],
        'assigned' => 98,
        'reviewed' => 42,
    ],
];
