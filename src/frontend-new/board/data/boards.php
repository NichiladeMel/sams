
<?php
declare(strict_types=1);

return [
    [
        'id' => 'board-a',
        'name' => 'Verification Board A',
        'stage' => 'Stage 2 — Verification',
        'institution' => 'Royal College',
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
        'announcements' => [
            [
                'id' => 'n1',
                'title' => 'Stage 2 schedules due to the Zonal Director',
                'date' => '12 Feb 2026',
                'body' => 'All verification boards must submit their completed Stage 2 session schedules to the Zonal Director by 28 February 2026. Schedules should list every session date, the batches covered, and the appointed writer. Late submissions will delay the Interview stage for the whole school.',
                'author' => 'Royal College Admin',
                'authorInitials' => 'RC',
                'source' => 'Institution Admin',
                'unread' => true,
            ],
            [
                'id' => 'n3',
                'title' => 'Batch 3 moved to Monday 17 February',
                'date' => '10 Feb 2026',
                'body' => 'Verification batch 3 will now take place on Monday 17 February at 9:00 AM in the board room. Please bring your annotated checklists from batch 2.',
                'author' => 'Dr. R. Jayawardena',
                'authorInitials' => 'RJ',
                'source' => 'President',
                'unread' => false,
            ],
            [
                'id' => 'n2',
                'title' => 'Updated residence document checklist',
                'date' => '9 Feb 2026',
                'body' => 'Utility bills older than six months are no longer accepted as proof of residence. Please flag such applications as "Documents incomplete" rather than rejecting them, so parents can be notified to resubmit.',
                'author' => 'Royal College Admin',
                'authorInitials' => 'RC',
                'source' => 'Institution Admin',
                'unread' => false,
            ],
        ],
        'sessions' => [
            ['id' => 'a1', 'title' => 'Verification batch 1', 'date' => '2026-02-10', 'time' => '09:00', 'writer' => 'Mr. A. Fernando', 'status' => 'completed', 'reviewed' => 52],
            ['id' => 'a2', 'title' => 'Verification batch 2', 'date' => '2026-02-14', 'time' => '07:12', 'writer' => 'Mr. A. Fernando', 'status' => 'live', 'reviewed' => 37],
            ['id' => 'a3', 'title' => 'Verification batch 3', 'date' => '2026-02-17', 'time' => '09:00', 'writer' => 'Mrs. S. Perera', 'status' => 'scheduled', 'reviewed' => null],
            ['id' => 'a4', 'title' => 'Verification batch 4', 'date' => '2026-02-21', 'time' => '10:30', 'writer' => 'Mr. A. Fernando', 'status' => 'scheduled', 'reviewed' => null],
        ],
        'assigned' => 156,
        'reviewed' => 89,
    ],
    [
        'id' => 'board-b',
        'name' => 'Verification Board B',
        'stage' => 'Stage 2 — Verification',
        'institution' => 'Royal College',
        'session' => ['active' => false],
        'members' => [
            ['id' => 'm5', 'name' => 'Dr. R. Jayawardena', 'initials' => 'RJ', 'role' => 'President'],
            ['id' => 'm6', 'name' => 'Mrs. D. Wickramasinghe', 'initials' => 'DW', 'role' => 'Member'],
            ['id' => 'm7', 'name' => 'Mr. M. Rizwan', 'initials' => 'MR', 'role' => 'Member'],
        ],
        'announcements' => [],
        'sessions' => [
            ['id' => 'b1', 'title' => 'Verification batch 1', 'date' => '2026-02-11', 'time' => '09:00', 'writer' => 'Mr. M. Rizwan', 'status' => 'completed', 'reviewed' => 42],
            ['id' => 'b2', 'title' => 'Verification batch 2', 'date' => '2026-02-19', 'time' => '09:00', 'writer' => 'Mrs. D. Wickramasinghe', 'status' => 'scheduled', 'reviewed' => null],
        ],
        'assigned' => 98,
        'reviewed' => 42,
    ],
];
