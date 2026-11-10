<?php
declare(strict_types=1);

class HomeController {
    public function index(array $params): void {
        View::render('public/home', [
            'title'   => 'SAMS | Sri Lanka Centralised Grade 1 Admission Platform',
            'styles'  => [
                '/assets/css/base/variables.css',
                '/assets/css/base/reset.css',
                '/assets/css/utilities/layout.css',
                '/assets/css/components/buttons.css',
                '/assets/css/pages/index.css',
            ],
            'scripts' => ['/assets/js/pages/index.js'],
        ]);
    }

    public function schools(array $params): void
    {
        View::render('public/schools', [
            'title' => 'Schools | SAMS',
            'styles' => [
                '/assets/css/base/variables.css',
                '/assets/css/base/reset.css',
                '/assets/css/utilities/layout.css',
                '/assets/css/components/buttons.css',
                '/assets/css/pages/index.css',
                '/assets/css/pages/schools.css',
            ],
        ]);
    }
}