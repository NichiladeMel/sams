<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/config/urls.php';

/**
 * Checks whether a URL matches its expected value.
 *
 * @throws RuntimeException When the assertion fails.
 */
function assertUrlEquals(
    string $label,
    string $expected,
    string $actual
): void {
    if ($expected !== $actual) {
        throw new RuntimeException(
            "{$label} failed. Expected: {$expected}; received: {$actual}"
        );
    }

    echo "PASS: {$label}\n";
}

// Verify page and API resolution.
assertUrlEquals(
    'Home page',
    '/frontend-new/index.php',
    sams_url('page.home')
);

assertUrlEquals(
    'Applicant dashboard API',
    '/api/applicant/dashboard',
    sams_url('api.applicant.dashboard')
);

assertUrlEquals(
    'School directory',
    '/frontend/pages/public/schools/schools.html',
    sams_url('page.schools')
);

// Verify URL-encoded query parameters.
assertUrlEquals(
    'Query parameters',
    '/frontend/pages/public/schools/schools.html?q=Royal%20College&page=2',
    sams_url('page.schools', [
        'q' => 'Royal College',
        'page' => 2
    ])
);

// Verify HTML attribute escaping.
assertUrlEquals(
    'HTML escaping',
    '/frontend/pages/public/schools/schools.html?q=A%26B&amp;page=1',
    sams_url_html('page.schools', [
        'q' => 'A&B',
        'page' => 1
    ])
);

assertUrlEquals(
    'Applicant dashboard page',
    '/frontend-new/applicant/dashboard.php',
    sams_url('page.applicant.dashboard')
);

assertUrlEquals(
    'Applicant layout CSS',
    '/frontend-new/applicant/assets/css/layout.css',
    sams_url('asset.css.applicant.layout')
);

assertUrlEquals(
    'Applicant navigation JS',
    '/frontend-new/applicant/assets/js/navigation.js',
    sams_url('asset.js.applicant.navigation')
);

// Unknown URL names must fail explicitly.
try {
    sams_url('page.not_registered');
} catch (InvalidArgumentException $exception) {
    echo "PASS: Unknown URL rejected\n";
    echo "All URL registry tests passed.\n";
    exit(0);
}

throw new RuntimeException(
    'Unknown URL should have raised InvalidArgumentException.'
);
