/** M12 compatibility source-contract tests; not a live MySQL substitute. */
import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const root = new URL('../../', import.meta.url);
const read = file => readFileSync(new URL(file, root), 'utf8');
const auth = read('src/api/controllers/authController.php');
const middleware = read('src/api/middleware/authMiddleware.php');
const controller = read('src/api/controllers/applicantController.php');
const lifecycle = read('src/api/controllers/applicantApplicationActions.php');
const jwt = read('src/api/lib/jwt.php');
const router = read('src/api/index.php');
const view = read('src/frontend-new/applicant/views/pages/application-details.php');
const ui = read('src/frontend-new/applicant/assets/js/applications.js');
const scripts = ['children','applications','appeals','profile','settings','navigation'];

test('Actual SAMS routes use src/api/controllers/authController.php', () => {
  assert.match(router, /require_once __DIR__ \. '\/controllers\/authController\.php'/);
  assert.doesNotMatch(router, /\/app\/controllers\/api\/AuthApiController/);
});
test('Applicant login binds JWT to password-hash fingerprint', () => {
  assert.match(auth, /'pwdv'\s*=>\s*hash_hmac\('sha256',\s*\(string\)\s*\$applicant\['password_hash'\]/);
});
test('Applicant login issues signed CSRF value with secure cookie properties', () => {
  assert.match(auth, /bin2hex\(random_bytes\(32\)\)/);
  assert.match(auth, /\$tokenPayload\['csrf'\]\s*=\s*\$csrf/);
  assert.match(auth, /'httponly'\s*=>\s*true/);
  assert.match(auth, /'sams_csrf'\s*,\s*\$csrf/);
});
test('Applicant logout requires CSRF token', () => {
  const method = auth.slice(auth.indexOf('public function logout'), auth.indexOf('private function loginApplicant'));
  assert.match(method, /'HTTP_X_CSRF_TOKEN'/);
  assert.match(method, /hash_equals\(\$expected, \$header\)/);
});
test('Official profile endpoints reject Applicant JWT even if IDs collide', () => {
  for (const method of ['me', 'updateProfile', 'changePassword']) {
    const section = auth.slice(auth.indexOf(`public function ${method}(): void`));
    assert.match(section, /\$this->authenticatedOfficial\(\)/, method);
  }
  assert.match(auth, /in_array\('applicant', \$roles, true\)/);
  assert.match(auth, /'Official role required\.'/);
});
test('JWT rejects header algorithm confusion and malformed signatures', () => {
  assert.match(jwt, /\(\$header\['alg'\] \?\? null\) !== 'HS256'/);
  assert.match(jwt, /hash_equals\(\$expected, \$signature\)/);
  assert.match(jwt, /base64_decode\(\$data, true\)/);
});
test('Applicant middleware revalidates password against database', () => {
  assert.match(middleware, /SELECT password_hash FROM applicant/);
  assert.match(middleware, /hash_equals\(\$validVersion, \$payload\['pwdv'\]\)/);
});
test('Applicant mutations require signed cookie and CSRF header', () => {
  assert.match(middleware, /HTTP_X_CSRF_TOKEN/);
  assert.match(middleware, /hash_equals\(\$expected, \$cookie\)/);
  assert.match(middleware, /hash_equals\(\$expected, \$header\)/);
});
test('All existing Applicant mutations send CSRF header', () => {
  for (const name of scripts) assert.match(read(`src/frontend-new/applicant/assets/js/${name}.js`), /SAMSApplicantSecurity\.headers\(\)/, name);
});
test('CSRF helper loads before navigation and page scripts', () => {
  const layout = read('src/frontend-new/applicant/views/layouts/applicant.php');
  assert.ok(layout.indexOf('js/security.js') < layout.indexOf('asset.js.applicant.navigation'));
});
test('CSRF JavaScript helper reads cookie, not localStorage', () => {
  const helper = read('src/frontend-new/applicant/assets/js/security.js');
  assert.match(helper, /document\.cookie/);
  assert.doesNotMatch(helper, /localStorage\s*[.\[]/);
});
test('Concurrent submissions serialize on a child row', () => {
  const tx = controller.indexOf('$pdo->beginTransaction();', controller.indexOf('public function submitApplication'));
  const lock = controller.indexOf('FOR UPDATE', tx);
  const duplicate = controller.indexOf('An active application already exists', lock);
  const insert = controller.indexOf("'INSERT INTO application", lock);
  assert.ok(tx >= 0 && lock > tx && duplicate > lock && insert > duplicate);
});
test('Application actions require Applicant role and enforce ownership', () => {
  assert.match(lifecycle, /AuthMiddleware::requireRole\('applicant'\)/);
  assert.match(lifecycle, /ac\.applicant_id = :applicant_id/);
});
test('Withdrawal keeps historical records with soft delete', () => {
  assert.match(lifecycle, /UPDATE application SET is_deleted = 1, deleted_at = NOW\(\)/);
});
test('Withdrawal refuses records that reached assessment or enrollment', () => {
  for (const column of ['has_list_entry','has_enrollment','has_board_allocation','has_verification','is_marked_fraud']) assert.ok(lifecycle.includes(column));
});
test('Answer editing window is enforced on server within 24 hours', () => {
  assert.match(lifecycle, /TIMESTAMPDIFF\(SECOND, a\.submitted_at, NOW\(\)\)/);
  assert.match(lifecycle, /\(int\) \$age <= 86400/);
  assert.match(lifecycle, /'can_edit_answers'/);
});
test('Editing cannot change fields outside the application template', () => {
  assert.match(lifecycle, /frm\.application_template_id = :template_id/);
  assert.match(lifecycle, /!isset\(\$valid\[\$fieldId\]\)/);
});
test('Lifecycle API supports GET availability and POST mutations only', () => {
  for (const route of ['withdraw-application','edit-application-answers','application-actions']) assert.ok(router.includes(`'${route}'`));
  assert.match(router, /\$action === 'application-actions' && \$_SERVER\['REQUEST_METHOD'\] === 'GET'/);
  assert.match(router, /\$action === 'withdraw-application' && \$_SERVER\['REQUEST_METHOD'\] === 'POST'/);
});
test('UI exposes application edits only when backend permits', () => {
  assert.match(view, /id="appsEditAnswers" hidden/);
  assert.match(view, /id="appsWithdraw" hidden/);
  assert.match(ui, /!action\.can_edit_answers/);
  assert.match(ui, /!action\.can_withdraw/);
  assert.match(ui, /window\.confirm\(/);
});
test('Print summary is not presented as an official offer letter', () => {
  assert.match(view, /not official offer letters/);
});
