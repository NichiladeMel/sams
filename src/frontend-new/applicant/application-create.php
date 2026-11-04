<?php
/** SAMS Applicant Portal — Create New Application entry point. */
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/urls.php';
define('SAMS_APPLICANT_VIEW', true);
$pageTitle = 'Create New Application';
$pageKind = 'application-create';
$assetBase = '/frontend-new/applicant/assets/';
require __DIR__ . '/views/layouts/applicant.php';
