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

         View::render('institution/institution-profile', [
          'title' => 'Institution Profile',
          'pageTitle' => 'Institution Profile',
          'currentPath' => '/institution/institution-profile',
          'iaPage' => 'institution-profile',
          'menuItems' => $menuItems,
          'styles' => ['/assets/css/shared/distance-map.css'],
          'scripts' => ['/assets/js/shared/distance-map.js'],
          ],    'institution');
    }
    public function dashboard(array $params): void
{
        $user = Auth::requireRole('institution_admin');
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

    // Sample display data.
    $pipelineSteps = [
        ['Intake Config', 'done'],
        ['Applications Open', 'done'],
        ['Verification', 'current'],
        ['Interviews', ''],
        ['List Generation', ''],
        ['Enrollment', ''],
    ];

   

    View::render('institution/dashboard', [
        'title' => 'Dashboard',
        'pageTitle' => 'Dashboard',
        'currentPath' => '/institution/dashboard',
        'iaPage' => 'dashboard',
        'applicationCount' => $applicationCount,
        'menuItems' => $menuItems,
        'pipelineSteps' => $pipelineSteps,
        'recentActivities' => $recentActivities,
    ], 'institution');
}

        public function boardMemberManagement(array $params): void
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

            View::render('institution/board-member-management', [
                'title' => 'Board Member Management',
                'pageTitle' => 'Board Member Management',
                'currentPath' => '/institution/board-member-management',
                'iaPage' => 'board-member-management',
                'menuItems' => $menuItems,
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

        View::render('institution/mis', [
            'title' => 'MIS Integration',
            'pageTitle' => 'MIS Integration',
            'currentPath' => '/institution/mis',
            'iaPage' => 'mis',
            'menuItems' => self::MENU_ITEMS,
        ], 'institution');
    }

          public function listGeneration(array $params): void
    {
        Auth::requireRole('institution_admin');

        View::render('institution/list-generation', [
            'title' => 'List Generation',
            'pageTitle' => 'List Generation',
            'currentPath' => '/institution/list-generation',
            'iaPage' => 'list-generation',
            'menuItems' => self::MENU_ITEMS,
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