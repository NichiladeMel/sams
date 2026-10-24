<?php
declare(strict_types=1);

class AuthController {
    public function showLogin(array $params): void {
        View::render('auth/login', [
            'title'   => 'SAMS | Log in to SAMS',
            'styles'  => [
                '/assets/css/base/variables.css',
                '/assets/css/base/reset.css',
                '/assets/css/utilities/layout.css',
                '/assets/css/components/buttons.css',
                '/assets/css/pages/login.css',
            ],
            'scripts' => [
                '/assets/js/services/api.js',
                '/assets/js/pages/login.js',
            ],
        ]);
    }
}