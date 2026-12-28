// Render SSR kiểm tra cấu trúc giao diện; không thay thế kiểm thử browser/click/F5.
import assert from 'node:assert/strict';
import { createServer } from '../final-frontend/node_modules/vite/dist/node/index.js';
import { createSSRApp } from '../final-frontend/node_modules/vue/index.mjs';
import { renderToString } from '../final-frontend/node_modules/@vue/server-renderer/dist/server-renderer.esm-bundler.js';
import { createRouter, createMemoryHistory, RouterView } from '../final-frontend/node_modules/vue-router/dist/vue-router.mjs';
import { fileURLToPath } from 'node:url';
const server = await createServer({
  root: fileURLToPath(new URL('../final-frontend', import.meta.url)),
  server: { middlewareMode: true, hmr: false }, appType: 'custom', optimizeDeps: { noDiscovery: true },
});
try {
  const { authRoutes } = await server.ssrLoadModule('/src/router/authRoutes.js');
  const router = createRouter({ history: createMemoryHistory(), routes: authRoutes });
  async function render(path) {
    await router.push(path);
    return renderToString(createSSRApp(RouterView).use(router));
  }
  const login = await render('/login');
  assert.match(login, /href="\/register"/);
  console.log('UI-SSR01 link login → register: PASS');
  const registration = await render('/register');
  for (const field of ['register-name', 'register-email', 'register-password', 'register-confirmation', 'register-avatar']) assert.match(registration, new RegExp('id="' + field + '"'));
  console.log('UI-SSR02 registration fields rendered: PASS');
  for (const rule of ['Từ 8 đến 32 ký tự', 'Có chữ cái', 'Có số']) assert.ok(registration.includes(rule));
  assert.equal((registration.match(/Chưa đạt:/g) || []).length, 3);
  assert.match(registration, /autocomplete="new-password"/);
  assert.match(registration, /type="password"/);
  assert.match(registration, /href="\/login"/);
  console.log('UI-SSR03 password rules, masked input, return link: PASS');
  const invalid = await render('/activate?token=bad');
  assert.ok(invalid.includes('không hợp lệ'));
  assert.match(invalid, /href="\/register"/);
  console.log('UI-SSR04 invalid activation link: PASS');
  const token = 'a'.repeat(64);
  const activation = await render('/activate?token=' + token);
  assert.ok(activation.includes('Xác nhận để kích hoạt'));
  assert.ok(activation.includes('Kích hoạt tài khoản</button>'));
  assert.ok(!activation.includes(token));
  await router.push('/final-api/user/activate.php?token=' + token);
  assert.equal(router.currentRoute.value.name, 'activate');
  assert.equal(router.currentRoute.value.query.token, token);
  console.log('UI-SSR05 activation link preserves token without rendering it: PASS');
} finally { await server.close(); }
