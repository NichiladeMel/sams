<?php
/** SAMS Applicant Portal — Submit New Appeal. */
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/urls.php';
define('SAMS_APPLICANT_VIEW', true);
$pageTitle = 'Submit New Appeal';
$pageKind = 'appeal-create';
$assetBase = '/frontend-new/applicant/assets/';
require __DIR__ . '/views/layouts/applicant.php';
