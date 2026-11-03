<?php
/**
 * SAMS Applicant Dashboard entry point.
 * !! This PHP file composes a View; confidential data is retrieved by
 * !! the browser from the authenticated Dashboard API, not embedded in HTML.
 */
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/urls.php';

define('SAMS_APPLICANT_VIEW', true);
$pageTitle = 'Dashboard';
$assetBase = '/frontend-new/applicant/assets/';

require __DIR__ . '/views/layouts/applicant.php';
