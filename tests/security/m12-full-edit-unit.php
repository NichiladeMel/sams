<?php
declare(strict_types=1);
require __DIR__ . '/../../src/api/controllers/ApplicantFullEditController.php';
function check(bool $condition, string $message): void {
    if (!$condition) { fwrite(STDERR, "FAIL: $message\n"); exit(1); }
    echo "PASS: $message\n";
}
function callPrivate(string $method, array $args): mixed {
    $reflection = new ReflectionMethod(ApplicantFullEditController::class, $method);
    return $reflection->invokeArgs(null, $args);
}
function rejects(string $method, array $args): bool {
    try { callPrivate($method, $args); } catch (InvalidArgumentException $e) { return true; }
    return false;
}
$valid = [
    'application_id' => 12, 'submitted_at' => '2026-11-04 10:00:00',
    'within_edit_window' => 1, 'round_open' => 1,
    'is_admission_round_complete' => 0,
    'enrolled_institution_id' => null, 'has_enrollment' => 0,
    'is_marked_fraud' => 0, 'has_list_entry' => 0,
    'has_board_allocation' => 0, 'has_verification' => 0,
    'has_final_verification' => 0, 'has_category_scores' => 0,
    'has_preference_decisions' => 0,
    'editable_until' => '2026-11-05 10:00:00',
];
check(callPrivate('permission', [$valid])['can_edit_full'] === true, 'Eligible unassessed application can edit');
$expired = $valid;
$expired['within_edit_window'] = 0;
check(callPrivate('permission', [$expired])['can_edit_full'] === false, 'Expired 24-hour window is blocked');
$closed = $valid;
$closed['round_open'] = 0;
check(callPrivate('permission', [$closed])['can_edit_full'] === false, 'Closed admission round is blocked');
foreach (['has_enrollment','has_list_entry','has_board_allocation','has_verification','has_category_scores','has_preference_decisions','has_final_verification','is_marked_fraud'] as $field) {
    $row = $valid;
    $row[$field] = 1;
    check(callPrivate('permission', [$row])['can_edit_full'] === false, "Protected state $field blocked");
}
check(callPrivate('ids', [[1, 3, '4'], 'schools']) === [1, 3, 4], 'Valid positive unique IDs preserve order');
check(rejects('ids', [[1,1], 'schools']), 'Duplicate schools rejected');
check(rejects('ids', [[0], 'schools']), 'Zero school ID rejected');
check(rejects('ids', [[1.5], 'schools']), 'Fractional ID rejected');
check(rejects('ids', [['abc'], 'schools']), 'Non-numeric ID rejected');
check(callPrivate('inputAnswers', [[5 => '  Gampaha  ']])['5'] === 'Gampaha', 'Answer value safely trimmed');
check(rejects('inputAnswers', [[5 => ['not a string']]]), 'Non-scalar answer rejected');
check(rejects('inputAnswers', [[5 => str_repeat('a', 501)]]), 'Overlong answer rejected');
