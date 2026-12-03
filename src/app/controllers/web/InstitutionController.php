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
            ],
        ], 'institution');
    }
}
