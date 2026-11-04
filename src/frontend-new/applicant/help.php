<?php
/** SAMS Applicant Portal — Help & Support (Milestone 10). */
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/urls.php';
define('SAMS_APPLICANT_VIEW', true);
$pageTitle = 'Help & Support';
$pageKind = 'help';
$assetBase = '/frontend-new/applicant/assets/';

require __DIR__ . '/views/layouts/applicant.php';
