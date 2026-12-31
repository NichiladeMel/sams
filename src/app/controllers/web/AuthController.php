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

    public function showRegister(array $params): void {
        View::render('auth/register', [
            'title'   => 'SAMS | Create your SAMS account',
            'styles'  => [
                '/assets/css/base/variables.css',
                '/assets/css/base/reset.css',
                '/assets/css/utilities/layout.css',
                '/assets/css/components/buttons.css',
                '/assets/css/pages/register.css',
            ],
            'scripts' => [
                '/assets/js/services/api.js',
                '/assets/js/pages/register.js',
            ],
        ]);
    }

    public function showVerifyEmail(array $params): void {
        View::render('auth/verify-email', [
            'title'   => 'SAMS | Verify your email',
            'styles'  => [
                '/assets/css/base/variables.css',
                '/assets/css/base/reset.css',
                '/assets/css/utilities/layout.css',
                '/assets/css/components/buttons.css',
                '/assets/css/pages/login.css',
            ],
            'scripts' => [
                '/assets/js/services/api.js',
                '/assets/js/pages/verify-email.js',
            ],
        ]);
    }

    public function showForgotPassword(array $params): void {
        View::render('auth/forgot-password', [
            'title'   => 'SAMS | Reset your password',
            'styles'  => [
                'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css',
                '/assets/css/base/variables.css',
                '/assets/css/base/reset.css',
                '/assets/css/utilities/layout.css',
                '/assets/css/components/buttons.css',
                '/assets/css/pages/forgot-password.css',
            ],
            'scripts' => ['/assets/js/pages/forgot-password.js'],
        ]);
    }
}