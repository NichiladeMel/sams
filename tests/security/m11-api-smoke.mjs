/*
 * Read-only live regression checks; does NOT create/update/delete DB rows.
 * Run from repository root with SAMS_LIVE=1, SAMS_DEMO_NIC and SAMS_DEMO_PASSWORD.
 */
import test from 'node:test';
import assert from 'node:assert/strict';
const live = process.env.SAMS_LIVE === '1';
const base = (process.env.SAMS_BASE_URL || 'http://localhost:8080').replace(/\/$/, '');
const endpoints = [
  '/api/applicant/me', '/api/applicant/dashboard', '/api/applicant/children',
  '/api/applicant/applications', '/api/applicant/notifications',
  '/api/applicant/appeals', '/api/applicant/appeal-lists',
  '/api/applicant/institutions', '/api/applicant/profile',
  '/api/applicant/create-application',
  '/api/applicant/view-application?application_id=1',
  '/api/applicant/view-document?application_id=1&field_id=1',
];
async function get(path, cookie) {
  const response = await fetch(base + path,{headers:cookie?{Cookie:cookie}:undefined,redirect:'manual'});
  let json; try{json=await response.json();}catch{json=null;}
  return {status:response.status,json,response};
}
for (const endpoint of endpoints) {
  test(`Anonymous GET ${endpoint} must return 401`,{skip:!live},async()=>{
    const result=await get(endpoint);
    assert.equal(result.status,401, JSON.stringify(result.json));
  });
}
// Protects any file reachable directly beneath Apache public /uploads.
test('Direct HTTP access to a known uploaded file must return 403', {
  skip:!live || !process.env.SAMS_DOC_PATH
},async()=>{
  const p=process.env.SAMS_DOC_PATH;
  assert.ok(p.startsWith('/uploads/'),'Supply DB document_response.file_path');
  const result=await fetch(base+p,{redirect:'manual'});
  assert.equal(result.status,403,'HTTP 200 exposes private documents; 404 does not prove a known file is protected');
});
let cookie=null;
test('Login as demo applicant',{
  skip:!live||!process.env.SAMS_DEMO_NIC||!process.env.SAMS_DEMO_PASSWORD
},async()=>{
  const response=await fetch(base+'/api/auth/login',{
    method:'POST',headers:{'Content-Type':'application/json'},
    body:JSON.stringify({nic:process.env.SAMS_DEMO_NIC,password:process.env.SAMS_DEMO_PASSWORD,loginType:'applicant'})
  });
  assert.equal(response.status,200,await response.text());
  const raw=response.headers.get('set-cookie');
  assert.ok(raw?.includes('auth_token='),'Login did not return auth cookie');
  cookie=raw.split(';')[0];
});
test('Authenticated GETs return JSON success',{
  skip:!live||!process.env.SAMS_DEMO_NIC||!process.env.SAMS_DEMO_PASSWORD
},async(t)=>{
  assert.ok(cookie,'Login must succeed first');
  for(const route of [
    '/api/applicant/me','/api/applicant/dashboard','/api/applicant/children',
    '/api/applicant/applications','/api/applicant/notifications',
    '/api/applicant/appeals','/api/applicant/appeal-lists',
    '/api/applicant/institutions','/api/applicant/profile',
    '/api/applicant/create-application']) {
    await t.test(route,async()=>{
      const {status,json}=await get(route,cookie);
      assert.equal(status,200,JSON.stringify(json));
      assert.equal(json?.success,true);
    });
  }
});
test('Foreign application returns 404, if test ID supplied',{
  skip:!live||!process.env.SAMS_DEMO_NIC||!process.env.SAMS_DEMO_PASSWORD||!process.env.SAMS_FOREIGN_APPLICATION_ID
},async()=>{
  const id=encodeURIComponent(process.env.SAMS_FOREIGN_APPLICATION_ID);
  const {status}=await get('/api/applicant/view-application?application_id='+id,cookie);
  assert.equal(status,404);
});

test('Authenticated non-Applicant must be denied Applicant endpoints', {
  skip: !live || !process.env.SAMS_OFFICIAL_NIC || !process.env.SAMS_OFFICIAL_PASSWORD
}, async(t) => {
  const response = await fetch(base+'/api/auth/login', {
    method:'POST',headers:{'Content-Type':'application/json'},
    body:JSON.stringify({nic:process.env.SAMS_OFFICIAL_NIC,password:process.env.SAMS_OFFICIAL_PASSWORD,loginType:'official'})
  });
  assert.equal(response.status,200,await response.text());
  const raw=response.headers.get('set-cookie');
  assert.ok(raw?.includes('auth_token='));
  const officialCookie=raw.split(';')[0];
  for(const route of ['/api/applicant/me','/api/applicant/children','/api/applicant/institutions']) {
    await t.test(route,async()=>{
      const {status}=await get(route,officialCookie);
      assert.equal(status,403,`Expected 403 for an official role on ${route}`);
    });
  }
});
