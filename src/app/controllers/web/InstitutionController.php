<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/View.php';
require_once __DIR__ . '/../../models/InstitutionAdmin.php';
require_once __DIR__ . '/../../models/InstitutionIntake.php';

class InstitutionController
{

    private const MENU_ITEMS = [
        ['Dashboard', '/institution/dashboard', 'fa-table-cells-large'],
        ['Institution Profile', '/institution/institution-profile', 'fa-building'],
        ['Intake Config', '/institution/intake-config', 'fa-sliders'],
        ['Board Member Onboarding', '/institution/board-member-onboarding', 'fa-user-plus'],
        ['Board Member Management', '/institution/board-member-management', 'fa-users'],
        ['Stage Pipeline', '/institution/stage-pipeline', 'fa-clock'],
        ['Interview Scheduling', '/institution/interview-scheduling', 'fa-calendar-days'],
        ['List Generation', '/institution/list-generation', 'fa-list'],
        ['MIS Integration', '/institution/mis', 'fa-link'],
    ];

    public function institutionProfile(array $params): void
    {
        Auth::requireRole('institution_admin');

        /*
         * Mock data only - not wired to the database yet. The real profile data
         * still loads separately client-side via institution-admin.js's
         * iaInitInstitutionProfile()/iaLoadProfile(), which calls the already-working
         * /api/institution/profile and /api/auth/me endpoints - left untouched here.
         * That JS targets the old tabbed markup's element ids, so it now just loads
         * data nobody renders; wiring the new cover/cards view to the database later
         * means pointing those same endpoints at this page's new fields, not writing
         * new ones from scratch.
         */
        $institution = [
            'name' => 'Lakeview Primary School',
            'address' => '42 Lake Road, Nugegoda',
            'applicationStatus' => 'open',
        ];

        $admissions = [
            'deadline' => '20 Nov 2026',
            'round' => 'Grade 1 · 2027',
            'opensOn' => '1 Nov 2026',
            'totalSeats' => 120,
            'armedForcesSeats' => 6,
            'categories' => 'Proximity, siblings, past pupils',
        ];

        $contact = [
            'address' => '42 Lake Road, Nugegoda',
            'email' => 'admin@lakeview.edu.lk',
            'phone' => '011 234 5678',
        ];

        $notices = [
            ['title' => 'Application deadline extended', 'description' => 'Grade 1 applications now close on 20 November 2026.', 'date' => '6 Nov 2026'],
            ['title' => 'Visiting the admissions office', 'description' => 'Families can visit on weekdays between 9:00 am and noon.', 'date' => '3 Nov 2026'],
        ];

        $publishedLists = [
            ['title' => 'Shortlist', 'round' => 'Grade 1 · 2026 admission round', 'publishedDate' => '1 Dec 2025', 'visible' => true],
            ['title' => 'Waiting list', 'round' => 'Grade 1 · 2026 admission round', 'publishedDate' => '15 Dec 2025', 'visible' => true],
            ['title' => 'Selected list', 'round' => 'Grade 1 · 2026 admission round', 'publishedDate' => '15 Dec 2025', 'visible' => true],
            ['title' => 'Appeals list', 'round' => 'Grade 1 · 2026 admission round', 'publishedDate' => '20 Dec 2025', 'visible' => false],
        ];

        View::render('institution/institution-profile', [
            'title' => 'Institution Profile',
            'pageTitle' => 'Institution Profile',
            'currentPath' => '/institution/institution-profile',
            'iaPage' => 'institution-profile',
            'menuItems' => self::MENU_ITEMS,
            'institution' => $institution,
            'admissions' => $admissions,
            'contact' => $contact,
            'notices' => $notices,
            'publishedLists' => $publishedLists,
            'styles' => ['/assets/css/institution/institution-profile.css'],
            'scripts' => ['/assets/js/institution/institution-profile.js'],
        ], 'institution');
    }
    public function dashboard(array $params): void
    {
        $user = Auth::requireRole('institution_admin');

        /*
         * Kept from the pre-redesign dashboard - still real and DB-wired, just not
         * plugged into the new pipelineSteps/boardProgressByRound shape below yet.
         * $applicationCount maps onto whichever pipeline step is "current"
         * (startingApplicants), and $recentActivities has no home in the new
         * design yet (there is no activity feed section). Wiring the new
         * dashboard to the database later means reconciling these two shapes,
         * not rebuilding this query logic from scratch.
         */
        $applicationCount = null;
        $recentActivities = null;

        try {
            $institutionId = InstitutionAdmin::findInstitutionId((int) $user['sub']);

            if ($institutionId !== null) {
                $rounds = InstitutionIntake::activePipelineRounds($institutionId);

                if (count($rounds) === 1) {
                    $applicationCount = InstitutionIntake::countSubmittedApplications(
                        $institutionId,
                        (int) $rounds[0]['admission_round_id']
                    );
                    $recentActivities = InstitutionIntake::recentDashboardActivity(
                        $institutionId,
                        (int) $rounds[0]['admission_round_id'],
                        (int) $rounds[0]['institution_admission_round_id']
                    );
                }
            }
        } catch (PDOException $exception) {
            error_log('Dashboard application count: ' . $exception->getMessage());
        }

        /*
         * Mock data only - not wired to the database yet. Shapes mirror what
         * InstitutionIntake/a future round-tracking model would need to supply:
         * pipelineSteps (admission-round stages with dates and a running
         * applicant count) and boardProgressByRound (which boards are active,
         * and how far along, keyed by stage label).
         */
        $userName = 'S. K. Wickramasinghe';

        $pipelineSteps = [
            ['label' => 'Intake Config', 'state' => 'done', 'startDate' => '1 Oct 2026', 'endDate' => '31 Oct 2026', 'startingApplicants' => 0],
            ['label' => 'Applications Open', 'state' => 'done', 'startDate' => '1 Nov 2026', 'endDate' => '20 Nov 2026', 'startingApplicants' => 342],
            ['label' => 'Verification', 'state' => 'current', 'startDate' => '21 Nov 2026', 'endDate' => '20 Dec 2026', 'startingApplicants' => 342],
            ['label' => 'Interviews', 'state' => '', 'startDate' => '21 Dec 2026', 'endDate' => '10 Jan 2027', 'startingApplicants' => 310],
            ['label' => 'List Generation', 'state' => '', 'startDate' => '11 Jan 2027', 'endDate' => '25 Jan 2027', 'startingApplicants' => 280],
            ['label' => 'Enrollment', 'state' => '', 'startDate' => '26 Jan 2027', 'endDate' => '15 Feb 2027', 'startingApplicants' => 245],
        ];

        $boardProgressByRound = [
            'Intake Config' => [],
            'Applications Open' => [],
            'Verification' => [
                ['name' => 'Verification Board', 'reviewed' => 24, 'total' => 24, 'completed' => true],
            ],
            'Interviews' => [
                ['name' => 'Interview Board A', 'reviewed' => 9, 'total' => 20, 'completed' => false],
                ['name' => 'Interview Board B', 'reviewed' => 16, 'total' => 16, 'completed' => false],
            ],
            'List Generation' => [
                ['name' => 'Appeals Board', 'reviewed' => 5, 'total' => 5, 'completed' => true],
            ],
            'Enrollment' => [
                ['name' => 'Appeals Board', 'reviewed' => 5, 'total' => 5, 'completed' => true],
            ],
        ];

        $allBoards = ['Verification Board', 'Interview Board A', 'Interview Board B', 'Appeals Board'];

        $currentStage = null;
        foreach ($pipelineSteps as $stage) {
            if ($stage['state'] === 'current') {
                $currentStage = $stage;
                break;
            }
        }
        $selectedRound = $currentStage['label'] ?? $pipelineSteps[0]['label'];

        View::render('institution/dashboard', [
            'title' => 'Dashboard',
            'pageTitle' => 'Dashboard',
            'currentPath' => '/institution/dashboard',
            'iaPage' => 'dashboard',
            'menuItems' => self::MENU_ITEMS,
            'userName' => $userName,
            'pipelineSteps' => $pipelineSteps,
            'boardProgressByRound' => $boardProgressByRound,
            'allBoards' => $allBoards,
            'selectedRound' => $selectedRound,
            'styles' => ['/assets/css/institution/dashboard.css'],
            'scripts' => ['/assets/js/institution/dashboard.js'],
        ], 'institution');
    }

        public function boardMemberManagement(array $params): void
        {
            Auth::requireRole('institution_admin');

            /*
             * Mock data only - not wired to the database yet. The real table still
             * loads separately client-side via institution-admin.js's
             * iaInitBoardMemberManagement(), which calls the already-working
             * /api/institution/board-members (index/store/update/destroy) endpoints -
             * left untouched here. That JS targets the old paginated-table markup's
             * element ids, none of which exist on this page anymore, so its own
             * guard clause already makes it a no-op. Wiring the new roster/board
             * view to the database later means pointing those same endpoints at
             * this page's new fields and drawers, not writing new ones from scratch.
             */
            $allBoards = ['Verification Board', 'Interview Board A', 'Interview Board B', 'Appeals Board'];
            $boardRoles = ['Member', 'President', 'Secretary'];

            // Which admission-pipeline stage(s) each board evaluates applicants at (see dashboard()'s $pipelineSteps).
            $boardStages = [
                'Verification Board' => ['Verification'],
                'Interview Board A' => ['Interviews'],
                'Interview Board B' => ['Interviews'],
                'Appeals Board' => ['List Generation', 'Enrollment'],
            ];

            $boardMembers = [
                [
                    'name' => 'Anjali Perera',
                    'email' => 'anjali.perera@lakeview.edu.lk',
                    'added' => '12 Aug 2026',
                    'active' => '9 Nov 2026',
                    'boards' => [
                        ['name' => 'Verification Board', 'role' => 'President'],
                        ['name' => 'Interview Board A', 'role' => 'Member'],
                    ],
                ],
                [
                    'name' => 'Fazil Rahman',
                    'email' => 'fazil.rahman@lakeview.edu.lk',
                    'added' => '15 Aug 2026',
                    'active' => '8 Nov 2026',
                    'boards' => [['name' => 'Interview Board A', 'role' => 'President']],
                ],
                [
                    'name' => 'Maya Fernando',
                    'email' => 'maya.fernando@lakeview.edu.lk',
                    'added' => '19 Aug 2026',
                    'active' => '8 Nov 2026',
                    'boards' => [
                        ['name' => 'Verification Board', 'role' => 'Secretary'],
                        ['name' => 'Appeals Board', 'role' => 'Member'],
                    ],
                ],
                [
                    'name' => 'Kavitha Suresh',
                    'email' => 'kavitha.suresh@lakeview.edu.lk',
                    'added' => '3 Sep 2026',
                    'active' => '4 Nov 2026',
                    'boards' => [['name' => 'Interview Board B', 'role' => 'Member']],
                ],
                [
                    'name' => 'Nimal Jayasinghe',
                    'email' => 'nimal.jayasinghe@lakeview.edu.lk',
                    'added' => '20 Oct 2026',
                    'active' => 'Never active',
                    'boards' => [],
                ],
            ];

            View::render('institution/board-member-management', [
                'title' => 'Board Manager',
                'pageTitle' => 'Board Manager',
                'currentPath' => '/institution/board-member-management',
                'iaPage' => 'board-member-management',
                'menuItems' => self::MENU_ITEMS,
                'allBoards' => $allBoards,
                'boardRoles' => $boardRoles,
                'boardStages' => $boardStages,
                'boardMembers' => $boardMembers,
                'styles' => ['/assets/css/institution/board-member-management.css'],
                'scripts' => ['/assets/js/institution/board-member-management.js'],
            ], 'institution');
        }

           public function boardMemberOnboarding(): void
    {
        Auth::requireRole('institution_admin');

        $menuItems = [
            [
                'Dashboard',
                '/institution/dashboard',
                'fa-table-cells-large',
            ],
            [
                'Institution Profile',
                '/institution/institution-profile',
                'fa-building',
            ],
            [
                'Intake Config',
                '/institution/intake-config',
                'fa-sliders',
            ],
            [
                'Board Member Onboarding',
                '/institution/board-member-onboarding',
                'fa-user-plus',
            ],
            [
                'Board Member Management',
                '/institution/board-member-management',
                'fa-users',
            ],
            [
                'Stage Pipeline',
                '/institution/stage-pipeline',
                'fa-clock',
            ],
            [
                'Interview Scheduling',
                '/institution/interview-scheduling',
                'fa-calendar-days',
            ],
            [
                'List Generation',
                '/institution/list-generation',
                'fa-list',
            ],
            [
                'MIS Integration',
                '/institution/mis',
                'fa-link',
            ],
        ];

        View::render(
            'institution/board-member-onboarding',
            [
                'title' => 'Board Member Onboarding | SAMS',
                'pageTitle' => 'Board Member Onboarding',
                'currentPath' =>
                    '/institution/board-member-onboarding',
                'iaPage' => 'board-member-onboarding',
                'menuItems' => $menuItems,
            ],
            'institution'
        );
    } 

        public function intakeConfig(): void
    {
        Auth::requireRole('institution_admin');

        $menuItems = [
            ['Dashboard', '/institution/dashboard', 'fa-table-cells-large'],
            ['Institution Profile', '/institution/institution-profile', 'fa-building'],
            ['Intake Config', '/institution/intake-config', 'fa-sliders'],
            ['Board Member Onboarding', '/institution/board-member-onboarding', 'fa-user-plus'],
            ['Board Member Management', '/institution/board-member-management', 'fa-users'],
            ['Stage Pipeline', '/institution/stage-pipeline', 'fa-clock'],
            ['Interview Scheduling', '/institution/interview-scheduling', 'fa-calendar-days'],
            ['List Generation', '/institution/list-generation', 'fa-list'],
            ['MIS Integration', '/institution/mis', 'fa-link'],
        ];

        View::render(
            'institution/intake-config',
            [
                'title' => 'Intake Configuration | SAMS',
                'pageTitle' => 'Intake Configuration',
                'currentPath' => '/institution/intake-config',
                'iaPage' => 'intake-config',
                'menuItems' => $menuItems,
            ],
            'institution'
        );
    }   

        public function mis(array $params): void
    {
        Auth::requireRole('institution_admin');

        /*
         * Mock data only - not wired to the database yet. The real page still
         * loads separately client-side via institution-admin.js's iaInitMis()
         * (iaLoadApiKeys()/iaLoadWebhook()/iaGenerateApiKey()), which call the
         * already-working /api/mis-consumer/* and /api/webhook-config/*
         * endpoints - see src/api/controllers/misConsumerController.php and
         * webhookConfigController.php, both untouched. That JS targets the old
         * page's element ids, none of which exist on this page anymore, so its
         * render helpers already no-op via their own guard clauses. Wiring the
         * new Export to School Database view to the database later means
         * pointing those same endpoints at this page's new table/forms, not
         * writing new ones from scratch.
         */
        $apiKeys = [
            ['name' => 'Primary MIS Key', 'masked' => 'sams_live_••••••7f2a', 'created' => '3 Oct 2026', 'lastUsed' => 'Yesterday'],
            ['name' => 'Backup Sync Key', 'masked' => 'sams_live_••••••9c01', 'created' => '18 Nov 2026', 'lastUsed' => 'Never used'],
        ];

        $webhook = [
            'configured' => true,
            'url' => 'https://mis.lakeview.edu.lk/webhooks/sams',
            'status' => 'Active',
        ];

        $deliveryLog = [
            ['attempted' => '31 Dec 2026, 09:12', 'result' => 'Success', 'response' => '200 OK'],
            ['attempted' => '30 Dec 2026, 09:10', 'result' => 'Success', 'response' => '200 OK'],
            ['attempted' => '29 Dec 2026, 09:08', 'result' => 'Failed', 'response' => '503 Service Unavailable'],
        ];

        View::render('institution/mis', [
            'title' => 'Export to School Database',
            'pageTitle' => 'Export to School Database',
            'currentPath' => '/institution/mis',
            'iaPage' => 'mis',
            'menuItems' => self::MENU_ITEMS,
            'apiKeys' => $apiKeys,
            'webhook' => $webhook,
            'deliveryLog' => $deliveryLog,
            'styles' => ['/assets/css/institution/export-data.css'],
            'scripts' => ['/assets/js/institution/export-data.js'],
        ], 'institution');
    }

          public function listGeneration(array $params): void
    {
        Auth::requireRole('institution_admin');

        /*
         * Mock data only - not wired to the database yet. The real page still
         * loads separately client-side via institution-admin.js's
         * iaLoadListDrafts()/iaInitCreateListDraft()/iaLoadListSeatCapacity(),
         * which call the already-working /api/institution/list-generation
         * (and preview/save-ranking/publish-ranking/etc.) endpoints - left
         * untouched here. That JS targets the old page's element ids, none of
         * which exist on this page anymore, so it either no-ops via its own
         * guard clause or fails quietly in a background fetch nothing here
         * depends on. Wiring the new Generated Lists/List by Category view to
         * the database later means pointing those same endpoints at this
         * page's new table/popups, not writing new ones from scratch.
         */
        $applicantPool = [
            ['name' => 'W.M. Nirosha Kumari', 'score' => 98.5, 'category' => 'Proximity'],
            ['name' => 'T.A. Sanjeewa', 'score' => 96.2, 'category' => 'Siblings'],
            ['name' => 'K.G. Dilani Perera', 'score' => 94.8, 'category' => 'Proximity'],
            ['name' => 'R.M. Chamara Silva', 'score' => 91.0, 'category' => 'Past Pupils'],
            ['name' => 'H.A. Yasith Fonseka', 'score' => 88.4, 'category' => 'Proximity'],
            ['name' => 'D.P. Nadeesha Rathnayake', 'score' => 76.1, 'category' => 'Buddhist Quota'],
        ];

        // showScore/showCategory are chosen by whoever generates each list - they control which columns its "view" popup shows.
        $generatedLists = [
            [
                'name' => 'Shortlist',
                'round' => 'Grade 1 · 2026 admission round',
                'generatedDate' => '1 Dec 2025',
                'showScore' => true,
                'showCategory' => true,
                'applicants' => array_slice($applicantPool, 0, 3),
            ],
            [
                'name' => 'Waiting list',
                'round' => 'Grade 1 · 2026 admission round',
                'generatedDate' => '15 Dec 2025',
                'showScore' => true,
                'showCategory' => false,
                'applicants' => array_slice($applicantPool, 3, 2),
            ],
            [
                'name' => 'Selected list',
                'round' => 'Grade 1 · 2026 admission round',
                'generatedDate' => '15 Dec 2025',
                'showScore' => false,
                'showCategory' => false,
                'applicants' => array_slice($applicantPool, 0, 3),
            ],
        ];

        // Each applicant's score here is specific to that category (e.g. a proximity score, not an overall score).
        $listCategories = [
            ['name' => 'Proximity', 'applicants' => [
                ['name' => 'K.G. Dilani Perera', 'score' => 94.8],
                ['name' => 'W.M. Nirosha Kumari', 'score' => 91.2],
                ['name' => 'H.A. Yasith Fonseka', 'score' => 88.4],
                ['name' => 'S.P. Tharindu Madushan', 'score' => 85.0],
            ]],
            ['name' => 'Siblings', 'applicants' => [
                ['name' => 'T.A. Sanjeewa', 'score' => 96.2],
                ['name' => 'N.K. Ishara Senanayake', 'score' => 89.7],
            ]],
            ['name' => 'Past Pupils', 'applicants' => [
                ['name' => 'R.M. Chamara Silva', 'score' => 91.0],
                ['name' => 'A.D. Kaveesha Jayawardena', 'score' => 82.3],
            ]],
            ['name' => 'Armed Forces', 'applicants' => [
                ['name' => 'P.L. Dinithi Abeysekara', 'score' => 87.6],
            ]],
            ['name' => 'Buddhist Quota', 'applicants' => [
                ['name' => 'D.P. Nadeesha Rathnayake', 'score' => 76.1],
                ['name' => 'M.S. Oshadi Gunasekara', 'score' => 72.4],
            ]],
            ['name' => 'Christian / Roman Catholic Quota', 'applicants' => [
                ['name' => 'J.F. Melissa Fernando', 'score' => 80.5],
            ]],
            ['name' => 'Islam Quota', 'applicants' => [
                ['name' => 'M.I.F. Ahamed', 'score' => 78.9],
            ]],
            ['name' => 'Hinduism Quota', 'applicants' => [
                ['name' => 'S. Kavinya Sritharan', 'score' => 74.2],
            ]],
            ['name' => 'Others Quota', 'applicants' => []],
        ];

        View::render('institution/list-generation', [
            'title' => 'List Generation',
            'pageTitle' => 'List Generation',
            'currentPath' => '/institution/list-generation',
            'iaPage' => 'list-generation',
            'menuItems' => self::MENU_ITEMS,
            'generatedLists' => $generatedLists,
            'listCategories' => $listCategories,
            'listApplicantPool' => $applicantPool,
            'styles' => ['/assets/css/institution/list-generation.css'],
            'scripts' => ['/assets/js/institution/list-generation.js'],
        ], 'institution');
    }

           public function interviewScheduling(array $params): void
    {
        Auth::requireRole('institution_admin');

        View::render('institution/interview-scheduling', [
            'title' => 'Interview Scheduling',
            'pageTitle' => 'Interview Scheduling',
            'currentPath' => '/institution/interview-scheduling',
            'iaPage' => 'interview-scheduling',
        ], 'institution');
    }
           public function stagePipeline(array $params): void
    {
        Auth::requireRole('institution_admin');

        View::render('institution/stage-pipeline', [
            'title' => 'Stage Pipeline',
            'pageTitle' => 'Stage Pipeline',
            'currentPath' => '/institution/stage-pipeline',
            'iaPage' => 'stage-pipeline',
        ], 'institution');
    }


}