<?php
declare(strict_types=1);

/*
 * MOCK DATA. One flat list, shaped like the future `announcement` table.
 * Newest first (the real query will use ORDER BY created_at DESC).
 *
 * scope   'institution' = from the institution admin, visible to every board at the school
 *         'board'       = from one board's president, visible to that board's members
 * boardId null for institution-wide announcements
 * source  'Institution Admin' or 'President'
 */
return [
    [
        'id'             => 'n4',
        'scope'          => 'board',
        'boardId'        => 'board-a',
        'source'         => 'President',
        'author'         => 'Dr. R. Jayawardena',
        'authorInitials' => 'RJ',
        'title'          => 'Bring your annotated checklists',
        'date'           => '13 Feb 2026',
        'body'           => 'Please bring your annotated residence checklists to the next session so we can compare notes on borderline cases before batch 3 begins.',
        'unread'         => true,
    ],
    [
        'id'             => 'n1',
        'scope'          => 'institution',
        'boardId'        => null,
        'source'         => 'Institution Admin',
        'author'         => 'Royal College Admin',
        'authorInitials' => 'RC',
        'title'          => 'Stage 2 schedules due to the Zonal Director',
        'date'           => '12 Feb 2026',
        'body'           => 'All verification boards must submit their completed Stage 2 session schedules to the Zonal Director by 28 February 2026. Schedules should list every session date, the batches covered, and the appointed writer. Late submissions will delay the Interview stage for the whole school.',
        'unread'         => true,
    ],
    [
        // A board this member does NOT belong to. It must never appear anywhere.
        'id'             => 'n6',
        'scope'          => 'board',
        'boardId'        => 'board-c',
        'source'         => 'President',
        'author'         => 'Mrs. P. De Silva',
        'authorInitials' => 'PD',
        'title'          => 'Interview panel briefing',
        'date'           => '12 Feb 2026',
        'body'           => 'There will be a briefing for all interview panel members on Friday at 2:00 PM in the staff room.',
        'unread'         => true,
    ],
    [
        'id'             => 'n5',
        'scope'          => 'board',
        'boardId'        => 'board-b',
        'source'         => 'President',
        'author'         => 'Dr. R. Jayawardena',
        'authorInitials' => 'RJ',
        'title'          => 'Batch 2 starts at 9:00 AM on 19 February',
        'date'           => '11 Feb 2026',
        'body'           => 'The second verification batch for Board B will begin at 9:00 AM sharp on 19 February in the board room. Mr. M. Rizwan will act as writer.',
        'unread'         => false,
    ],
    [
        'id'             => 'n3',
        'scope'          => 'board',
        'boardId'        => 'board-a',
        'source'         => 'President',
        'author'         => 'Dr. R. Jayawardena',
        'authorInitials' => 'RJ',
        'title'          => 'Batch 3 moved to Monday 17 February',
        'date'           => '10 Feb 2026',
        'body'           => 'Verification batch 3 will now take place on Monday 17 February at 9:00 AM in the board room. Please bring your annotated checklists from batch 2.',
        'unread'         => false,
    ],
    [
        'id'             => 'n2',
        'scope'          => 'institution',
        'boardId'        => null,
        'source'         => 'Institution Admin',
        'author'         => 'Royal College Admin',
        'authorInitials' => 'RC',
        'title'          => 'Updated residence document checklist',
        'date'           => '9 Feb 2026',
        'body'           => 'Utility bills older than six months are no longer accepted as proof of residence. Please flag such applications as "Documents incomplete" rather than rejecting them, so parents can be notified to resubmit.',
        'unread'         => false,
    ],
];