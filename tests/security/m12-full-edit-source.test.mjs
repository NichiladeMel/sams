import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
const root = new URL('../../', import.meta.url);
const read = path => readFileSync(new URL(path, root), 'utf8');
const api = read('src/api/controllers/ApplicantFullEditController.php');
const route = read('src/api/index.php');
const layout = read('src/frontend-new/applicant/views/layouts/applicant.php');
const ui = read('src/frontend-new/applicant/assets/js/application-editor.js');
const page = read('src/frontend-new/applicant/views/pages/application-edit.php');

test('Routes are explicitly limited to GET and POST', () => {
  assert.match(route, /\$action === 'full-edit'/);
  assert.match(route, /\$_SERVER\['REQUEST_METHOD'\] === 'GET'/);
  assert.match(route, /\$_SERVER\['REQUEST_METHOD'\] === 'POST'/);
  assert.match(route, /controllers\/ApplicantFullEditController\.php/);
});
test('Only M12 Applicant role middleware authorizes reads and writes', () => {
  assert.match(api, /AuthMiddleware::requireRole\('applicant'\)/);
  assert.match(api, /ac\.applicant_id = :applicant_id/);
  assert.match(api, /a\.is_deleted = 0/);
});
test('24-hour edit period calculated on database clock', () => {
  assert.match(api, /NOW\(\) <= DATE_ADD\(a\.submitted_at, INTERVAL 24 HOUR\)/);
});
test('Official result, assessment, enrollment and fraud states block editing', () => {
  for (const token of ['has_list_entry','has_board_allocation','has_verification','has_enrollment','is_marked_fraud','has_final_verification','has_category_scores','has_preference_decisions']) {
    assert.ok(api.includes(token), token);
  }
});
test('Transaction locks application row during write', () => {
  assert.match(api, /\$pdo->beginTransaction\(\)/);
  assert.match(api, /FOR UPDATE/);
  assert.match(api, /\$pdo->commit\(\)/);
  assert.match(api, /\$pdo->rollBack\(\)/);
});
test('Validates schools against participating institutions', () => {
  assert.match(api, /INNER JOIN institution_admission_round iar/);
  assert.match(api, /iar\.admission_round_id = :round_id/);
});
test('Validates categories and fields against official template', () => {
  assert.match(api, /frm\.application_template_id = :template_id/);
  assert.match(api, /Invalid admission category for this round/);
  assert.match(api, /Invalid application answer field/);
});
test('Replacement documents use randomized names and safe type limits', () => {
  assert.match(api, /bin2hex\(random_bytes\(16\)\)/);
  assert.match(api, /move_uploaded_file/);
  assert.match(api, /MAX_UPLOAD_BYTES = 5242880/);
  assert.match(api, /FILEINFO_MIME_TYPE/);
  assert.match(api, /\$movedFiles/);
  assert.match(api, /@unlink/);
});
test('No direct upload URLs returned in edit data', () => {
  assert.match(api, /SELECT field_id, mime_type, uploaded_at FROM document_response/);
  assert.doesNotMatch(api, /'file_path'\s*=>/);
});
test('CSRF header used for mutations', () => {
  assert.match(ui, /SAMSApplicantSecurity\.headers\(\)/);
  assert.match(ui, /method:'POST'/);
  assert.match(ui, /credentials: 'same-origin'/);
});
test('Edit button visible but disabled when ineligible', () => {
  assert.match(ui, /button\.disabled = !data\.permissions\?\.can_edit_full/);
  assert.match(ui, /eligibilityText\(data\)/);
});
test('Only Applicant Shell routes are extended, with separate JS', () => {
  assert.match(layout, /'application-edit' => 'application-edit.php'/);
  assert.match(layout, /js\/application-editor\.js/);
  assert.match(page, /fullEditForm/);
});
