<?php
/** SAMS Applicant Portal — Schools Directory entry point. */
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/urls.php';
define('SAMS_APPLICANT_VIEW', true);
$pageTitle = 'Schools';
$pageKind = 'schools';
$assetBase = '/frontend-new/applicant/assets/';
require __DIR__ . '/views/layouts/applicant.php';
