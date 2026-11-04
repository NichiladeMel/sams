<?php
declare(strict_types=1);
/** SAMS Applicant — edit existing submitted application in its permitted window. */
require_once __DIR__ . '/../../config/urls.php';
define('SAMS_APPLICANT_VIEW', true);
$pageKind = 'application-edit';
$pageTitle = 'Edit Application';
$assetBase = '/frontend-new/applicant/assets/';
require __DIR__ . '/views/layouts/applicant.php';
