/**
 * Read-only integration smoke test. No database writes by design.
 * PowerShell:
 *   $env:SAMS_BASE_URL = 'http://localhost:8080'
 *   $env:SAMS_DEMO_NIC = '198812340123'
 *   $env:SAMS_DEMO_PASSWORD = Read-Host 'Demo password'
 *   node --test tests/security/m12-api-smoke.mjs
 */
import test from 'node:test';
import assert from 'node:assert/strict';
const base = (process.env.SAMS_BASE_URL || 'http://localhost:8080').replace(/\/$/, '');
const nic = process.env.SAMS_DEMO_NIC;
const password = process.env.SAMS_DEMO_PASSWORD;
const opt = {skip: !nic || !password};
async function req(path, init = {}) {
  const res = await fetch(`${base}${path}`, {...init, redirect: 'manual'});
  let body = null;
  try { body = await res.json(); } catch { }
  return {res, body};
}
test('Anonymous applicant application-actions endpoint rejects request', async () => {
  const {res} = await req('/api/applicant/application-actions?application_id=1');
  assert.equal(res.status, 401);
});
test('Anonymous withdrawal rejects without changing records', async () => {
  const {res} = await req('/api/applicant/withdraw-application', {method: 'POST', body:new URLSearchParams({application_id:'1'})});
  assert.equal(res.status, 401);
});
test('Authenticated session, CSRF and ownership read-only tests', opt, async () => {
  const response = await req('/api/auth/login', {
    method:'POST', headers:{'Content-Type':'application/json'},
    body:JSON.stringify({nic, password, loginType:'applicant'})
  });
  assert.equal(response.res.status, 200, `Login failed: ${response.body?.message || response.res.status}`);
  const setCookies = response.res.headers.getSetCookie?.() || [];
  const combined = [response.res.headers.get('set-cookie') || '', ...setCookies].join(', ');
  // Works in Node versions that expose Set-Cookie as one combined header too.
  const cookies = [...combined.matchAll(/(?:^|,\s*)(auth_token|sams_csrf)=([^;,\s]+)/g)]
    .map(match => `${match[1]}=${match[2]}`);
  const jwt = cookies.find(c => c.startsWith('auth_token='));
  const csrf = cookies.find(c => c.startsWith('sams_csrf='));
  assert.ok(jwt, 'Signed auth cookie missing');
  assert.ok(csrf, 'CSRF cookie missing');
  const cookie = `${jwt}; ${csrf}`;
  // Applicant JWT must not be accepted by Official profile endpoints,
  // even where numeric IDs overlap in separate account tables.
  const officialProfile = await req('/api/auth/me', {headers:{Cookie:cookie}});
  assert.equal(officialProfile.res.status, 403, 'Applicant must not access Official identity');
  const badLogout = await req('/api/auth/logout', {method:'POST', headers:{Cookie:cookie}});
  assert.equal(badLogout.res.status, 403, 'Applicant logout without CSRF must be denied');
  const list = await req('/api/applicant/applications', {headers:{Cookie:cookie}});
  assert.equal(list.res.status, 200, list.body?.message);
  const apps = list.body?.data;
  assert.ok(Array.isArray(apps));
  if (apps.length) {
    const id = apps[0].application_id;
    const availability = await req(`/api/applicant/application-actions?application_id=${id}`, {headers:{Cookie:cookie}});
    assert.equal(availability.res.status, 200, availability.body?.message);
    assert.equal(typeof availability.body?.data?.can_withdraw, 'boolean');
    assert.equal(typeof availability.body?.data?.can_edit_answers, 'boolean');
  }
  const noCsrf = await req('/api/applicant/withdraw-application', {
    method:'POST', headers:{Cookie:cookie}, body:new URLSearchParams({application_id:'99999999'})
  });
  assert.equal(noCsrf.res.status, 403, noCsrf.body?.message);
  const badCsrf = await req('/api/applicant/withdraw-application', {
    method:'POST', headers:{Cookie:cookie,'X-CSRF-Token':'invalid'}, body:new URLSearchParams({application_id:'99999999'})
  });
  assert.equal(badCsrf.res.status, 403, badCsrf.body?.message);
});
