<?php
/** SAMS Applicant Portal — Application Details entry point. */
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/urls.php';
define('SAMS_APPLICANT_VIEW', true);
$pageTitle = 'Application Details';
$pageKind = 'application-details';
$assetBase = '/frontend-new/applicant/assets/';
require __DIR__ . '/views/layouts/applicant.php';
