<?php
/** SAMS Applicant Portal — My Profile (Milestone 08). */
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/urls.php';
define('SAMS_APPLICANT_VIEW', true);
$pageTitle = 'My Profile';
$pageKind = 'profile';
$assetBase = '/frontend-new/applicant/assets/';
require __DIR__ . '/views/layouts/applicant.php';
