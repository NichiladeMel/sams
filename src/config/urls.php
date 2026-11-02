<?php

declare(strict_types=1);

/**
 * Central registry of public page, API, and asset URLs.
 *
 * Paths are relative to the SAMS web server's document root.
 */
const SAMS_URLS = [

    // Public pages
    'page.home' => '/frontend-new/index.php',
    'page.auth.login' => '/frontend-new/auth/login.php',
    'page.auth.register' => '/frontend-new/auth/register.php',
    'page.auth.forgot_password' => '/frontend-new/auth/forgot-password.php',
    'page.schools' => '/frontend/pages/public/schools/schools.html',

    // Applicant pages
    'page.applicant.dashboard' => '/frontend-new/applicant/dashboard.php',

    // Authentication API
    'api.auth.login' => '/api/auth/login',
    'api.auth.register' => '/api/auth/register',
    'api.auth.logout' => '/api/auth/logout',
    'api.auth.me' => '/api/auth/me',

    // Applicant API
    'api.applicant.me' => '/api/applicant/me',
    'api.applicant.dashboard' => '/api/applicant/dashboard',
    'api.applicant.profile' => '/api/applicant/profile',
    'api.applicant.children' => '/api/applicant/children',
    'api.applicant.applications' => '/api/applicant/applications',
    'api.applicant.view_application' => '/api/applicant/view-application',
    'api.applicant.create_application' => '/api/applicant/create-application',
    'api.applicant.view_document' => '/api/applicant/view-document',
    'api.applicant.notifications' => '/api/applicant/notifications',
    'api.applicant.appeals' => '/api/applicant/appeals',
    'api.applicant.appeal_lists' => '/api/applicant/appeal-lists',
    'api.applicant.institutions' => '/api/applicant/institutions',
    'api.public.institutions' => '/api/public/institutions',

    // Shared CSS
    'asset.css.variables' => '/frontend-new/shared/css/base/variables.css',
    'asset.css.reset' => '/frontend-new/shared/css/base/reset.css',
    'asset.css.layout' => '/frontend-new/shared/css/utilities/layout.css',
    'asset.css.buttons' => '/frontend-new/shared/css/components/buttons.css',
    'asset.css.home' => '/frontend-new/shared/css/pages/index.css',

    // Applicant CSS
    'asset.css.applicant.layout' => '/frontend-new/applicant/assets/css/layout.css',

    // Shared JavaScript
    'asset.js.home' => '/frontend-new/shared/js/pages/index.js',

    // Applicant JavaScript
    'asset.js.applicant.navigation' => '/frontend-new/applicant/assets/js/navigation.js',
];

/**
 * Resolves a registered URL and appends optional query parameters.
 *
 * @param array<string, mixed> $query
 * @return string
 * @throws InvalidArgumentException If the URL name is unknown.
 */
function sams_url(string $name, array $query = []): string
{
    if (!array_key_exists($name, SAMS_URLS)) {
        throw new InvalidArgumentException(
            "Unknown SAMS URL: {$name}"
        );
    }

    $url = SAMS_URLS[$name];

    if ($query === []) {
        return $url;
    }

    $queryString = http_build_query(
        $query,
        '',
        '&',
        PHP_QUERY_RFC3986
    );

    return $url . '?' . $queryString;
}

/**
 * Returns a registered URL escaped for use in an HTML attribute.
 *
 * @param array<string, mixed> $query
 * @return string
 */
function sams_url_html(string $name, array $query = []): string
{
    return htmlspecialchars(
        sams_url($name, $query),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}
