<?php
declare(strict_types=1);
require_once __DIR__ . '/../../src/app/models/ApplicantLifecycle.php';

function requirePolicy(bool $condition, string $message): void
{
    if (!$condition) { fwrite(STDERR, "FAIL: $message\n"); exit(1); }
}
$base = [
    'submitted_at' => '2026-11-14 12:00:00', 'round_open' => 1,
    'is_admission_round_complete' => 0, 'enrolled_institution_id' => null,
    'has_enrollment' => 0, 'is_marked_fraud' => 0, 'has_board_allocation' => 0,
    'has_verification' => 0, 'has_final_verification' => 0, 'has_category_scores' => 0,
    'has_preference_decisions' => 0, 'has_list_entry' => 0,
    'applications_close_date' => '2026-11-30',
];
$open = ApplicantLifecycle::permissionFromFacts($base);
requirePolicy($open['can_withdraw'] === true, 'Eligible application is withdrawable');
foreach (['has_enrollment', 'is_marked_fraud', 'has_board_allocation', 'has_verification',
          'has_final_verification', 'has_category_scores', 'has_preference_decisions', 'has_list_entry',
          'is_admission_round_complete'] as $field) {
    $row = $base;
    $row[$field] = 1;
    requirePolicy(!ApplicantLifecycle::permissionFromFacts($row)['can_withdraw'], "Blocks $field");
}
foreach (['submitted_at' => null, 'round_open' => 0, 'enrolled_institution_id' => 1] as $field => $value) {
    $row = $base;
    $row[$field] = $value;
    requirePolicy(!ApplicantLifecycle::permissionFromFacts($row)['can_withdraw'], "Blocks $field");
}
requirePolicy(!$open['can_accept_offer'] && !$open['can_decline_offer'] && !$open['can_request_reconsideration'],
    'Unapproved offer/reconsideration actions stay disabled');
echo "PASS: Applicant lifecycle policy constraints\n";
