<?php
declare(strict_types=1);
/** Static integration contracts complement (not replace) real Docker/MySQL QA. */
$root = dirname(__DIR__, 2);
function textAt(string $path): string { return file_get_contents($path) ?: ''; }
function mustContain(string $path, array $needles): void {
    $text = textAt($path);
    foreach ($needles as $needle) {
        if (!str_contains($text, $needle)) throw new RuntimeException("Missing $needle in $path");
    }
}
mustContain($root . '/src/app/routes/web.php', ['/applicant/applications/{id}/edit', 'ApplicantController']);
mustContain($root . '/src/app/routes/api.php', ["['GET', '/api/applicant/applications-v2/{id}/edit'", "['POST', '/api/applicant/applications-v2/{id}/edit'"]);
mustContain($root . '/src/app/controllers/api/ApplicantApplicationEditApiController.php', ['Auth::requireApiRole', 'X-CSRF-Token', 'hash_equals', 'ApplicantApplicationEdit::save']);
mustContain($root . '/src/app/models/ApplicantApplicationEdit.php', ['FOR UPDATE', 'within_edit_window', 'has_board_allocation', 'has_verification', 'has_enrollment', 'beginTransaction', 'rollBack', 'move_uploaded_file', 'cleanupOldFiles']);
mustContain($root . '/src/public/assets/js/applicant/application-edit.js', ['textContent', 'FormData', 'X-CSRF-Token', 'reportValidity']);
require_once $root . '/src/app/models/ApplicantApplicationEdit.php';
$method = new ReflectionMethod('ApplicantApplicationEdit', 'activeFields');
$fields = [
  'form_fields' => [[
      'id' => 1, 'type' => 'data', 'forms' => [['id' => 2, 'is_common' => false, 'is_required' => true]]
    ], [
      'id' => 2, 'type' => 'data', 'forms' => [['id' => 1, 'is_common' => true, 'is_required' => true]]
    ]],
  'document_fields' => []
];
$active = $method->invoke(null, $fields, []);
if (count($active) !== 1 || !isset($active[2]) || !$active[2]['required']) {
    throw new RuntimeException('Common form activation contract failed.');
}
$active = $method->invoke(null, $fields, [2 => true]);
if (count($active) !== 2 || !$active[1]['required']) {
    throw new RuntimeException('Category form activation contract failed.');
}
echo "PASS: Applicant Full Edit MVC static contracts and form activation\n";
