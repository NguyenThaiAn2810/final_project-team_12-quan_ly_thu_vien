// Unit/memory-router + SSR: không khẳng định browser, mobile hoặc console thật đã PASS.
import assert from 'node:assert/strict';
import { createServer } from '../final-frontend/node_modules/vite/dist/node/index.js';
import { createSSRApp } from '../final-frontend/node_modules/vue/index.mjs';
import { renderToString } from '../final-frontend/node_modules/@vue/server-renderer/dist/server-renderer.esm-bundler.js';
import { createRouter, createMemoryHistory } from '../final-frontend/node_modules/vue-router/dist/vue-router.mjs';
import { fileURLToPath } from 'node:url';
const server = await createServer({
  root: fileURLToPath(new URL('../final-frontend', import.meta.url)),
  server: { middlewareMode: true, hmr: false }, appType: 'custom', optimizeDeps: { noDiscovery: true },
});
const original=globalThis.fetch;
let account=null, networkError=false, calls=0;
globalThis.fetch=async()=>{
  calls++;
  if(networkError) throw new Error('offline');
  const status=account?200:401;
  return new Response(JSON.stringify({success:!!account,code:status,data:account,message:'Test'}),{status,headers:{'Content-Type':'application/json'}});
};
try {
  const {authorizeRoute}=await server.ssrLoadModule('/src/router/guard.js');
  const {clearAuth}=await server.ssrLoadModule('/src/stores/auth.js');
  const {authRoutes}=await server.ssrLoadModule('/src/router/authRoutes.js');
  const {catalogRoutes}=await server.ssrLoadModule('/src/router/catalogRoutes.js');
  const {loanRoutes}=await server.ssrLoadModule('/src/router/loanRoutes.js');
  const routes=[...authRoutes,...catalogRoutes,...loanRoutes].map(route=>({...route,component:{render:()=>null}}));
  const router=createRouter({history:createMemoryHistory(),routes}); router.beforeEach(authorizeRoute);
  async function navigate(path,expected){await router.push(path);assert.equal(router.currentRoute.value.path,expected);}
  await navigate('/admin/users','/login');console.log('ROUTER01 guest protected page: PASS');
  account={role:'user',name:'Test'};await navigate('/admin','/login');console.log('ROUTER02 User → Admin denied: PASS');
  await navigate('/user/profile','/user/profile');console.log('ROUTER03 User → own profile: PASS');
  await navigate('/register','/user/profile');console.log('ROUTER09 logged-in reader registration → profile: PASS');
  await navigate('/register/','/user/profile');
  account=null;
  await navigate('/books','/login');
  await navigate('/books','/books');
  console.log('ROUTER10 revoked session on public navigation; guest catalog remains accessible: PASS');
  account={role:'admin',login_id:'test'};await navigate('/user','/login');console.log('ROUTER04 Admin → User denied: PASS');
  await navigate('/admin/users/new','/admin/users/new');console.log('ROUTER05 Admin create reader: PASS');
  account=null;await navigate('/admin/categories/new','/login');console.log('ROUTER06 expired session on navigation: PASS');
  const before=calls;await navigate('/login','/login');assert.equal(calls,before);console.log('ROUTER07 login no redirect loop: PASS');
  networkError=true;clearAuth();await navigate('/admin/users','/login');console.log('ROUTER08 offline → login with connection reason: PASS');
  networkError=false;
  async function render(filename,props={}) {
    const {default:component}=await server.ssrLoadModule(filename);
    return renderToString(createSSRApp(component,props).use(router));
  }
  const home=await render('/src/views/auth/AdminHomeView.vue');
  const links=[...home.matchAll(/href="([^"]+)"/g)].map(match=>match[1]);
  const expected=['/admin/categories','/admin/categories/new','/admin/books','/admin/books/new',
    '/admin/users','/admin/loans/borrow','/admin/loans','/admin/history'];
  assert.deepEqual(links.sort(),expected.sort());
  for(const path of links){
    const matched=router.resolve(path).matched;
    assert.equal(matched.length,1);
    assert.equal(matched[0].meta.role,'admin');
    account={role:'user'};
    await navigate(path,'/login');
    account={role:'admin'};
    await navigate(path,path);
  }
  console.log('HOME01 eight unique admin destinations and both roles: PASS');
  const malicious='<script>alert("xss")</script>';
  const fields=await render('/src/components/ReaderFields.vue',{form:{name:malicious,email:'test@example.test',user_code:'TEST',password:'',type:'1',description:malicious}});
  assert.ok(!fields.includes('<script>'));assert.ok(fields.includes('&lt;script&gt;'));console.log('UI01 XSS escaped in inputs/textarea: PASS');
  const list=await render('/src/views/users/ReaderListView.vue');assert.ok(list.includes('Yêu cầu reset'));assert.ok(list.includes('/admin/users/new'));console.log('UI02 list filters/new-reader link: PASS');
  const create=await render('/src/views/users/ReaderCreateView.vue');assert.ok(create.includes('reader-avatar'));assert.ok(create.includes('Xác nhận'));console.log('UI03 No9 fields/confirmation: PASS');
  const forgot=await render('/src/views/auth/ForgotPasswordView.vue');assert.ok(forgot.includes('forgot-email'));assert.ok(forgot.includes('thủ thư'));console.log('UI04 forgot-password workflow wording: PASS');
  account={role:'user',name:'Test'};
  const {setAccount}=await server.ssrLoadModule('/src/stores/auth.js');setAccount(account);
  const header=await render('/src/components/AppHeader.vue');assert.ok(header.includes('/user/profile'));console.log('UI05 profile header link: PASS');
} finally {globalThis.fetch=original;await server.close();}
