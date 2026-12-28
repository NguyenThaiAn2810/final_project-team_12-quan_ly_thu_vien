// Kiểm thử logic store bằng HTTP giả lập; không thay thế kiểm thử UI/API thật.
import assert from 'node:assert/strict';
import { createServer } from '../final-frontend/node_modules/vite/dist/node/index.js';
import { fileURLToPath } from 'node:url';
const server = await createServer({
  root: fileURLToPath(new URL('../final-frontend', import.meta.url)),
  server: { middlewareMode: true, hmr: false }, appType: 'custom', optimizeDeps: { noDiscovery: true },
});
const originalFetch = globalThis.fetch;
let count = 0;
let handler;
globalThis.fetch = async (...args) => {
  assert.equal(args[1].credentials, 'include');
  if(args[0].includes('action=csrf')) return response({csrf_token:'unit-test-token'});
  if(args[1].method==='POST') assert.equal(args[1].headers['X-CSRF-Token'],'unit-test-token');
  count++; return handler(...args);
};
function response(data, status = 200) { return new Response(JSON.stringify({ success: status === 200, code: status, data, message: 'Test' }), { status, headers: { 'Content-Type': 'application/json' } }); }
try {
  const store = await server.ssrLoadModule('/src/stores/auth.js');
  let resolve;
  handler = () => new Promise(r => { resolve = r; });
  const first = store.fetchCurrentAccount();
  const second = store.fetchCurrentAccount();
  assert.equal(first, second);
  resolve(response({ role: 'admin', login_id: 'test' }));
  await first;
  assert.equal(count, 1);
  await store.fetchCurrentAccount();
  assert.equal(count, 1);
  console.log('STORE01 initialization/cache/concurrent requests: PASS');
  handler = () => response(null, 401);
  await store.fetchCurrentAccount({ force: true });
  assert.equal(store.authState.account, null);
  console.log('STORE02 expired session: PASS');
  store.setAccount({ role: 'user' });
  handler = () => response(null, 500);
  await assert.rejects(store.fetchCurrentAccount({ force: true }));
  assert.equal(store.authState.account.role, 'user');
  assert.equal(store.authState.error.status, 500);
  console.log('STORE03 server error distinguished: PASS');
  await assert.rejects(store.logout());
  assert.equal(store.authState.account.role, 'user');
  console.log('STORE04 logout failure retains account: PASS');
  handler = () => new Response('<html>Proxy error</html>', { status: 200 });
  await assert.rejects(store.logout(), { status: 502 });
  assert.equal(store.authState.account.role, 'user');
  console.log('STORE05 invalid logout response retains account: PASS');
  handler = () => new Promise(r => { resolve = r; });
  const stale = store.fetchCurrentAccount({ force: true });
  store.setAccount({ role: 'admin' });
  resolve(response({ role: 'user' }));
  await stale;
  assert.equal(store.authState.account.role, 'admin');
  console.log('STORE06 stale me cannot overwrite login: PASS');
  handler = () => response(null);
  await store.logout();
  assert.equal(store.authState.account, null);
  console.log('STORE07 successful logout clears account: PASS');
  handler = () => { throw new Error('offline'); };
  await assert.rejects(store.fetchCurrentAccount({ force: true }), { status: 0 });
  console.log('STORE08 network error distinguished: PASS');
} finally { globalThis.fetch = originalFetch; await server.close(); }
