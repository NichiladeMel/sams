<?php
/**
 * SAMS Applicant Module Configuration
 *
 * Keep project-wide settings in one place so individual pages and
 * API endpoints do not repeat paths, database settings, or dev flags.
 */

declare(strict_types=1);

// Browser URL prefix used in href/src attributes. This module is served
// from the same src/ docroot as the rest of the site (board, admin, etc.),
// not its own separate vhost, so this is relative to that shared docroot.
define('BASE_URL', '/frontend/pages/applicant');

// Physical project root used by require/include and uploads.
define('ROOT_PATH', __DIR__);

// Database configuration for the current XAMPP/MariaDB setup.
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'sams');
define('DB_PORT', 3306);

// !! STUDY NOTE !!
// Keep one development authentication switch instead of hard-coding
// applicant IDs inside many backend files.
//
// Set SAMS_DEV_AUTH_BYPASS to false when the real login flow is ready.
define('SAMS_DEV_AUTH_BYPASS', true);
define('SAMS_DEV_APPLICANT_ID', 1);

// Document upload settings.
define('SAMS_UPLOADS_PATH', ROOT_PATH . '/uploads');
define('SAMS_MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5 MB
