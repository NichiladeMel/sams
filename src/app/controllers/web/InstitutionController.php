<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/View.php';

class InstitutionController
{
    public function institutionProfile(array $params): void
    {
        Auth::requireRole('institution_admin');

        View::render('institution/institution-profile', [
            'title' => 'Institution Profile',
            'pageTitle' => 'Institution Profile',
            'currentPath' => '/institution/institution-profile',
            'iaPage' => 'institution-profile',
            'menuItems' => [
                ['Institution Profile', '/institution/institution-profile', 'fa-building'],
                ['Board Member Onboarding', '/institution/board-member-onboarding', 'fa-user-plus'],
                ['Board Member Management', '/institution/board-member-management', 'fa-users'],
            ],
        ], 'institution');
    }

    public function boardMemberOnboarding(array $params): void
    {
        Auth::requireRole('institution_admin');

        View::render('institution/board-member-onboarding', [
            'title' => 'Board Member Onboarding',
            'pageTitle' => 'Board Member Onboarding',
            'currentPath' => '/institution/board-member-onboarding',
            'iaPage' => 'board-member-onboarding',
            'menuItems' => [
                ['Institution Profile', '/institution/institution-profile', 'fa-building'],
                ['Board Member Onboarding', '/institution/board-member-onboarding', 'fa-user-plus'],
                ['Board Member Management', '/institution/board-member-management', 'fa-users'],
            ],
        ], 'institution');
    }

    public function boardMemberManagement(array $params): void
    {
        Auth::requireRole('institution_admin');

        View::render('institution/board-member-management', [
            'title' => 'Board Member Management',
            'pageTitle' => 'Board Member Management',
            'currentPath' => '/institution/board-member-management',
            'iaPage' => 'board-member-management',
            'menuItems' => [
                ['Institution Profile', '/institution/institution-profile', 'fa-building'],
                ['Board Member Onboarding', '/institution/board-member-onboarding', 'fa-user-plus'],
                ['Board Member Management', '/institution/board-member-management', 'fa-users'],
            ],
        ], 'institution');
    }
}
