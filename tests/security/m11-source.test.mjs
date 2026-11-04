import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
const source = readFileSync('src/api/controllers/applicantController.php','utf8');
function method(name) {
  const start = source.indexOf(`public function ${name}(): void`);
  assert.notEqual(start, -1, `Missing ${name}()`);
  const next = source.indexOf('public function ', start + 1);
  return source.slice(start, next < 0 ? undefined : next);
}
for (const name of ['me','getDashboard','getChildren','manageChild','getNotifications','getProfile','updateProfile','changePassword','getApplications','viewApplication','viewDocument','getCreateApplicationData','submitApplication','getAppeals','getEligibleAppealLists','submitAppeal','getInstitutions']) {
  test(`${name}: applicant role enforced`, () => {
    assert.match(method(name).slice(0,900), /AuthMiddleware::requireRole\('applicant'\)/);
  });
}
test('Deleting children with application records is blocked', () => {
  const s=method('manageChild');
  assert.match(s,/FROM application\s+WHERE child_id = :child_id/);
  assert.match(s,/existing application and cannot be removed/);
});
test('Private /uploads/ is not served directly by Apache rules', () => {
  const rules=readFileSync('src/.htaccess','utf8');
  assert.match(rules,/RewriteRule\s+\^uploads\(\/\|\$\)\s+-\s+\[F,L,NC\]/);
});
test('CREATE form data: DISTINCT field order columns are selected', () => {
  const s=method('getCreateApplicationData');
  const blocks=[...s.matchAll(/'SELECT DISTINCT([\s\S]*?)FROM form frm/g)];
  assert.equal(blocks.length, 2);
  for (const [, columns] of blocks) assert.match(columns,/f\.field_order/);
});
