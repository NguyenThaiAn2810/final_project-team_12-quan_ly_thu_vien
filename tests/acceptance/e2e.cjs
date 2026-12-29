// Playwright qua Apache hoặc Vite. Chỉ dùng DB fixture acceptance và Mailpit.
const { chromium, request } = require('../../.runtime/browser-tools/node_modules/playwright');
const { expect } = require('../../.runtime/browser-tools/node_modules/playwright/test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
const root = path.resolve(__dirname, '../..');
const base = process.env.ACCEPTANCE_URL || 'http://127.0.0.1:8080';
if (!/^http:\/\/(127\.0\.0\.1|localhost):\d+$/.test(base)) throw new Error('Loopback only');
const results = [], browserErrors = [], badResponses = [], failureRequests = [];
const run = Date.now().toString(36);
const email = `registration-${run}@acceptance.test`, createdEmail = `created-${run}@acceptance.test`;
const image = path.join(root, '.runtime/acceptance/avatar.gif');
fs.writeFileSync(image, Buffer.from('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7', 'base64'));
const artifact = path.join(root, '.runtime/e2e'); fs.mkdirSync(artifact, { recursive: true });
function fixture(command, address) {
  const php = process.env.ACCEPTANCE_PHP || (process.platform === 'win32' ? 'D:/xampp/php/php.exe' : 'php');
  const p = spawnSync(php, ['tests/acceptance/fixture.php', command, ...(address ? [address] : [])],
    { cwd: root, encoding: 'utf8', env: { ...process.env, LIBRARY_DB_CONFIG: path.join(root, '.runtime/acceptance/db.php') } });
  if (p.status !== 0) throw new Error('Fixture command failed');
  return command === 'get-user' ? JSON.parse(p.stdout) : p.stdout;
}
async function step(id, title, fn) {
  try { await fn(); results.push({ id, title, status: 'PASS' }); console.log(`${id}: PASS`); }
  catch (error) { const reason=String(error.message).split('\n')[0].replace(/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+/g,'[email]').replace(/[a-f0-9]{64}/g,'[token]'); results.push({ id, title, status: 'FAIL', error: error.name, reason }); console.log(`${id}: FAIL (${error.name}) ${reason}`); throw error; }
}
async function screenshot(page, name) {
  await page.evaluate(() => window.scrollTo(0, 0));
  await page.screenshot({ path: path.join(artifact, name + '.png'), fullPage: true,
    mask: [page.locator('input[type=password]')] });
}
async function api(ctx, endpoint, method = 'GET', data) {
  const url = base + '/app/controller/' + endpoint;
  const headers = {};
  if (method !== 'GET') {
    const token = await (await ctx.request.get(base + '/app/controller/auth.php?action=csrf')).json();
    headers['X-CSRF-Token'] = token.data.csrf_token;
  }
  return ctx.request.fetch(url, { method, headers, data });
}
async function login(page, login, password) {
  await page.goto(base + '/login');
  await page.locator('#login').fill(login); await page.locator('#password').fill(password);
  const responsePromise=page.waitForResponse(response=>response.url().includes('/auth.php?action=login') && response.request().method()==='POST');
  await page.locator('form').getByRole('button', { name: 'Đăng nhập', exact: true }).click();
  const response=await responsePromise;
  if(response.ok()) { const payload=await response.json(); await expect(page).toHaveURL(base+(payload.data.role==='admin'?'/admin':'/user')); }
}
async function logout(page) {
  await page.locator('.acc-trigger').click();
  await page.getByRole('button', { name: 'Đăng xuất', exact: true }).click();
  await expect(page).toHaveURL(/\/login$/);
}
async function mailFor(address) {
  const client = await request.newContext();
  try {
    const list = await (await client.get('http://127.0.0.1:8025/api/v1/messages')).json();
    const item = list.messages.find(m => m.To.some(to => to.Address === address));
    assert.ok(item, 'Mailpit delivery present');
    return await (await client.get('http://127.0.0.1:8025/api/v1/message/' + item.ID)).json();
  } finally { await client.dispose(); }
}
(async () => {
  fixture('cleanup-e2e');
  const channel = process.env.ACCEPTANCE_BROWSER || (process.platform === 'win32' ? 'msedge' : 'chromium');
  const browser = await chromium.launch({ channel, headless: true });
  const context = await browser.newContext({ viewport: { width: 1366, height: 900 } });
  const page = await context.newPage();
  const observe = page => {
    page.on('pageerror', error => browserErrors.push(error.name));
    page.on('console', message => { if (message.type() === 'error' && !message.text().includes('Failed to load resource')) browserErrors.push('console.error'); });
    page.on('requestfailed', req => { if (!String(req.failure()?.errorText).includes('ERR_ABORTED')) failureRequests.push(new URL(req.url()).pathname); });
    page.on('response', response => {
      const pathname=new URL(response.url()).pathname,status=response.status();
      const expectedBusinessError=pathname.startsWith('/app/controller/')&&[400,401,403,409,410,422,429].includes(status);
      if(status>=400&&!expectedBusinessError) badResponses.push({path:pathname,status});
    });
  };
  observe(page);
  try {
    if (process.env.ACCEPTANCE_VITE === '1') {
      const probe = JSON.parse(fixture('probe'));
      const response = await api(context, 'auth.php?action=login', 'POST', probe);
      assert.equal(response.status(), 200, 'Vite must use the same fixture database');
      await api(context, 'auth.php?action=logout', 'POST', {});
    } else {
      const probe = await (await context.request.get(base + '/__acceptance_runtime.php')).json(); assert.ok(probe.db_fixture); assert.equal(probe.sapi, 'apache2handler');
    }
    async function searchCatalog() {
      await page.locator('#opac-keyword').fill('Vue.js');
      await page.locator('#opac-availability').selectOption('available');
      await page.getByRole('button', { name: 'Tìm kiếm', exact: true }).click();
      await expect(page.locator('tbody tr')).toHaveCount(1);
      await expect(page.locator('tbody tr')).toContainText('Vue.js');
      await expect(page.locator('tbody tr')).toContainText(/Còn [1-9]\d* \/ \d+/);
      await page.getByRole('button', { name: 'Chi tiết', exact: true }).click();
      await expect(page.locator('.detail-modal-card')).toContainText('Vue.js');
      await page.keyboard.press('Escape');
      await expect(page.locator('.detail-modal-card')).toBeHidden();
    }
    await step('OPAC-GUEST', 'No17: tìm và xem chi tiết khi chưa đăng nhập', async () => {
      await page.goto(base + '/books');
      await searchCatalog();
    });
    await step('E2E01', 'Guest direct protected URL', async () => { await page.goto(base + '/admin/users'); await expect(page).toHaveURL(/\/login/); });
    await step('E2E02', 'Server validation on empty login and keyboard focus', async () => {
      await page.locator('#login').focus(); await page.keyboard.press('Tab'); await expect(page.locator('#password')).toBeFocused();
      await page.locator('form').getByRole('button', { name: 'Đăng nhập', exact: true }).click(); await expect(page.getByText('Hãy nhập login id', { exact: true })).toBeVisible();
      await screenshot(page, 'e2e-login');
    });
    await step('E2E03', 'Wrong password retains login', async () => { await login(page, 'admin001', 'Wrong@123'); await expect(page.getByRole('alert')).toContainText('không đúng'); await expect(page.locator('#login')).toHaveValue('admin001'); });
    await step('E2E04', 'Loading and double-submit protection', async () => {
      let count = 0;
      let resume;
      const pending = new Promise(resolve => { resume = resolve; });
      await page.route('**/app/controller/auth.php?action=login', async route => { count++; await pending; await route.continue(); });
      await page.locator('#password').fill('Admin123'); const button = page.locator('form button[type=submit]'); await button.click();
      try {
        await expect(button).toBeDisabled(); await page.keyboard.press('Enter');
        await page.getByRole('link', { name: 'Quên mật khẩu?' }).click();
        await expect(page).toHaveURL(base + '/login');
      } finally { resume(); }
      await expect(page).toHaveURL(/\/admin$/); assert.equal(count, 1); await page.unroute('**/app/controller/auth.php?action=login');
    });
    await step('E2E05', 'Refresh restores Admin session', async () => { await page.reload(); await expect(page.locator('.acc-name')).toHaveText('admin001'); });
    await step('E2E06', 'Account menu outside click and Escape', async () => { await page.locator('.acc-trigger').click(); await expect(page.locator('#account-dropdown')).toBeVisible(); await page.keyboard.press('Escape'); await expect(page.locator('#account-dropdown')).toBeHidden(); await expect(page.locator('.acc-trigger')).toBeFocused(); await page.locator('.acc-trigger').click(); await page.getByRole('heading', { name: 'Trang chủ Thủ thư' }).click(); await expect(page.locator('#account-dropdown')).toBeHidden(); });
    await step('HOME02', 'Tám liên kết thủ thư, quay lại và tải lại trên ba kích thước', async () => {
      const destinations = {
        categories: 'Thể loại sách', 'categories/new': 'Thêm thể loại mới',
        books: 'Kho sách', 'books/new': 'Thêm sách mới', users: 'Quản lý bạn đọc',
        'loans/borrow': 'Lập phiếu mượn', loans: 'Sổ cái mượn trả', history: 'Lịch sử mượn',
      };
      for (const width of [1366, 768, 390]) {
        await page.setViewportSize({ width, height: 900 });
        const tiles = page.locator('.home-links a');
        await expect(tiles).toHaveCount(8);
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
        for (const [path, heading] of Object.entries(destinations)) {
          const url = '/admin/' + path;
          await page.locator('.home-links a[href="' + url + '"]').click();
          await expect(page).toHaveURL(base + url);
          await expect(page.locator('main h1')).toHaveText(heading);
          await page.goBack();
          await expect(tiles).toHaveCount(8);
        }
        await page.reload();
        await expect(tiles).toHaveCount(8);
      }
      await page.setViewportSize({ width: 1366, height: 900 });
    });
    await step('E2E07', 'Admin denied reader page', async () => { await page.goto(base + '/user/profile'); await expect(page).toHaveURL(/\/login/); await expect(page.getByText('Tài khoản hiện tại không có quyền truy cập trang này.')).toBeVisible(); });
    await page.goto(base + '/admin/users');
    await step('READ-ERROR', 'Thông báo không thể xóa bạn đọc đang mượn', async () => {
      await page.locator('#reader-query').fill('GV001');
      await page.locator('.reader-filters button').click();
      await expect(page.locator('tbody tr')).toHaveCount(1);
      await expect(page.locator('tbody tr')).toContainText('GV001');
      const address = await page.locator('tbody tr td').nth(3).innerText();
      await page.getByRole('button', { name: 'Xóa', exact: true }).click();
      await expect(page.getByRole('dialog')).toHaveAccessibleName(`Bạn có chắc chắn muốn xóa tài khoản ${address}?`);
      await page.getByRole('dialog').getByRole('button', { name: 'Xác nhận' }).click();
      await expect(page.getByRole('dialog')).toBeHidden();
      await expect(page.getByRole('alert')).toContainText('đang mượn sách');
    });
    await step('E2E08', 'No8 search and pagination', async () => {
      await page.locator('#reader-query').fill('e2e'); await page.getByRole('button', { name: 'Tìm kiếm', exact: true }).click();
      await expect(page.locator('tbody tr')).toHaveCount(10); const first = await page.locator('tbody tr').first().textContent();
      await page.getByRole('button', { name: 'Sau', exact: true }).click(); await expect(page.getByText('Trang 2 / 3')).toBeVisible(); await expect(page.locator('tbody tr').first()).not.toHaveText(first);
      await expect(page.locator('tbody tr').first().locator('td').first()).toHaveText('11');
      await page.getByRole('button', { name: 'Trước', exact: true }).click(); await expect(page.getByText('Trang 1 / 3')).toBeVisible();
    });
    await step('E2E09', 'No8 type/status/page size filters', async () => {
      await page.locator('#reader-type').selectOption('2'); await page.locator('#reader-status').selectOption('1'); await page.getByRole('button', { name: 'Tìm kiếm', exact: true }).click();
      await expect(page.locator('tbody tr').first()).toContainText('Sinh viên');
      await page.locator('.pager select').selectOption('20'); await expect(page.locator('tbody tr')).toHaveCount(13); await screenshot(page, 'e2e-readers');
    });
    const initialPassword = 'reader9' + run;
    const readerCode = 'E' + run.slice(-8).toUpperCase();
    await step('E2E10', 'No9 validate, edit confirmation, create', async () => {
      await page.getByRole('link', { name: 'Thêm bạn đọc', exact: true }).click();
      await page.getByRole('button', { name: 'Xác nhận', exact: true }).click();
      await expect(page.locator('#reader-name')).toBeFocused();
      await expect(page.locator('#reader-avatar')).toHaveAttribute('aria-invalid','true');
      await page.locator('#reader-name').fill('Bạn đọc E2E mới'); await page.locator('#reader-email').fill(createdEmail);
      await page.locator('#reader-user_code').fill(` ${readerCode} `);
      await page.locator('#reader-password').fill('a'.repeat(32) + '1');
      await page.getByRole('radio', { name: 'Sinh viên' }).check();
      await page.locator('#reader-description').fill('Dữ liệu nghiệm thu độc lập');
      await page.locator('#reader-avatar').setInputFiles(image);
      await page.getByRole('button', { name: 'Xác nhận', exact: true }).click();
      await expect(page.getByText('Mật khẩu từ 8 đến 32 ký tự.', { exact: true })).toBeVisible();
      await expect(page.locator('#reader-password')).toHaveValue('a'.repeat(32) + '1');
      await page.locator('#reader-password').fill(initialPassword);
      await page.getByRole('button', { name: 'Xác nhận', exact: true }).click(); await expect(page.getByText('Bước 2/3', { exact: false })).toBeVisible();
      await page.getByRole('button', { name: 'Sửa lại', exact: true }).click(); await expect(page.locator('#reader-email')).toHaveValue(createdEmail); await expect(page.locator('#reader-avatar')).toHaveValue(/avatar\.gif$/); await page.getByRole('button', { name: 'Xác nhận', exact: true }).click();
      let creates=0;await page.route('**/app/controller/readers.php?action=create',async route=>{creates++;await new Promise(resolve=>setTimeout(resolve,200));await route.continue();});
      const createButton=page.locator('form .btn-primary');await createButton.click();await expect(createButton).toBeDisabled();await page.keyboard.press('Enter');
      await expect(page.getByText('Bạn đã đăng ký thành công người dùng.')).toBeVisible();assert.equal(creates,1);await page.unroute('**/app/controller/readers.php?action=create');assert.equal(Number(fixture('get-user', createdEmail).status), 1);
    });
    await page.goto(base + '/admin/users');
    async function searchCreated() { await page.locator('#reader-query').fill(createdEmail); await page.getByRole('button', { name: 'Tìm kiếm', exact: true }).click(); await expect(page.locator('tbody tr')).toHaveCount(1); await expect(page.locator('tbody tr')).toContainText(createdEmail); }
    const readerContext = await browser.newContext();
    const reader = await readerContext.newPage();
    observe(reader);
    await step('NO10', 'Sửa đúng ID, giữ ảnh, mật khẩu và mã; quay về danh sách', async () => {
      const before = fixture('get-user', createdEmail);
      await searchCreated();
      await page.getByRole('link', { name:'Sửa', exact:true }).click();
      await expect(page).toHaveURL(`${base}/admin/users/${before.id}/edit`);
      await expect(page.locator('#reader-user_code')).toHaveValue(readerCode);
      await expect(page.locator('#reader-email')).toHaveValue(createdEmail);
      await expect(page.getByRole('radio', { name: 'Sinh viên' })).toBeChecked();
      await expect(page.locator('img[alt="Ảnh đại diện hiện tại"]')).toHaveAttribute('src','/web/avatar/'+before.avatar);
      await expect(page.locator('#reader-password')).toHaveValue('');
      await page.locator('#reader-name').fill('Bạn đọc E2E đã sửa');
      await page.getByRole('button', {name:'Xác nhận', exact:true}).click();
      await expect(page.locator('.review-list')).toContainText('Không thay đổi');
      await page.getByRole('button', {name:'Cập nhật', exact:true}).click();
      await expect(page.locator('.done-title')).toHaveText('Bạn đã cập nhật thành công người dùng.');
      assert.deepEqual(fixture('get-user', createdEmail), before);
      await page.getByRole('link', {name:'Xem danh sách bạn đọc'}).click();
      await searchCreated();
      await expect(page.locator('tbody tr')).toContainText('Bạn đọc E2E đã sửa');
      const readerData = (await (await api(context, 'readers.php?id=' + before.id)).json()).data;
      const quotedEmail = `"created-${run}@reader"@acceptance.test`;
      assert.equal((await api(context, 'readers.php?action=update&id=' + before.id, 'POST',
        { ...readerData, email: quotedEmail, password: '' })).status(), 200);
      await page.goto(`${base}/admin/users/${before.id}/edit`);
      await expect(page.locator('#reader-email')).toHaveValue(quotedEmail);
      await page.locator('#reader-name').fill('Bạn đọc E2E email hợp lệ');
      await page.getByRole('button', { name: 'Xác nhận', exact: true }).click();
      await expect(page.locator('.review-list')).toContainText(quotedEmail);
      await page.getByRole('button', { name: 'Cập nhật', exact: true }).click();
      await expect(page.locator('.done-title')).toHaveText('Bạn đã cập nhật thành công người dùng.');
      const quotedReader = (await (await api(context, 'readers.php?id=' + before.id)).json()).data;
      assert.equal(quotedReader.email, quotedEmail);
      assert.equal(quotedReader.name, 'Bạn đọc E2E email hợp lệ');
      assert.equal((await api(context, 'readers.php?action=update&id=' + before.id, 'POST',
        { ...readerData, password: '' })).status(), 200);
      await page.goto(base + '/admin/users');
      await searchCreated();
      await login(reader, createdEmail, initialPassword);
      await expect(reader.locator('.acc-name')).toHaveText('Bạn đọc E2E đã sửa');
    });
    await step('E2E11', 'Lock modal cancel/confirm and unlock', async () => {
      await searchCreated(); await page.getByRole('button', { name: 'Khóa', exact: true }).click(); await expect(page.getByRole('dialog')).toBeVisible(); await expect(page.getByRole('button',{name:'Hủy',exact:true})).toBeFocused();
      await expect(page.getByRole('dialog')).toHaveAccessibleName(`Bạn có chắc chắn muốn khóa tài khoản ${createdEmail}?`);
      await page.keyboard.press('Shift+Tab'); await expect(page.getByRole('dialog').getByRole('button',{name:'Xác nhận',exact:true})).toBeFocused(); await page.keyboard.press('Tab'); await expect(page.getByRole('button',{name:'Hủy',exact:true})).toBeFocused();
      await page.keyboard.press('Escape'); await expect(page.getByRole('dialog')).toBeHidden(); await expect(page.getByRole('button',{name:'Khóa',exact:true})).toBeFocused(); assert.equal(Number(fixture('get-user', createdEmail).status), 1);
      await page.getByRole('button', { name: 'Khóa', exact: true }).click(); await page.getByRole('dialog').getByRole('button', { name: 'Xác nhận', exact: true }).click(); await expect(page.getByRole('button', { name: 'Mở khóa', exact: true })).toBeVisible();
      await reader.locator('.reader-menu a[href="/books"]').click();
      await expect(reader).toHaveURL(/\/login\?reason=session/);
      await expect(reader.locator('.acc-name')).toHaveCount(0);
      await readerContext.close();
      await page.getByRole('button', { name: 'Mở khóa', exact: true }).click();
      await expect(page.getByRole('dialog')).toHaveAccessibleName(`Mở khóa tài khoản ${createdEmail}?`);
      await page.getByRole('dialog').getByRole('button', { name: 'Xác nhận' }).click(); await expect(page.getByRole('button', { name: 'Khóa', exact: true })).toBeVisible();
    });
    await step('E2E12', 'Delete modal cancel then delete', async () => {
      await page.getByRole('button', { name: 'Xóa', exact: true }).click(); await page.getByRole('button', { name: 'Hủy', exact: true }).click(); assert.ok(fixture('get-user', createdEmail));
      await page.getByRole('button', { name: 'Xóa', exact: true }).click(); await page.getByRole('dialog').getByRole('button', { name: 'Xác nhận', exact: true }).click(); await expect(page.getByText('Không có bạn đọc phù hợp.')).toBeVisible(); assert.equal(fixture('get-user', createdEmail), false);
    });
    await step('E2E13', 'No3 tạo, No4 sửa và No2 xóa thể loại', async () => {
      await page.goto(base + '/admin/categories/new'); await page.locator('#cat-code').fill('E' + run.slice(-7).toUpperCase()); await page.locator('#cat-name').fill('Thể loại E2E ' + run); await page.locator('#cat-sort-order').fill('99');
      await page.getByRole('button', { name: 'Xác nhận', exact: true }).click(); await page.getByRole('button', { name: 'Đăng ký', exact: true }).click(); await expect(page.getByText('Bạn đã đăng ký thành công thể loại.')).toBeVisible();
      const found = await (await api(context,'categories.php?q='+encodeURIComponent('Thể loại E2E '+run))).json();
      const category = found.data.items[0];
      await page.goto(base + '/admin/categories/' + category.id + '/edit');
      await expect(page.locator('#edit-cat-name')).toHaveValue(category.name);
      await page.locator('#edit-cat-sort-order').fill('98');
      await page.getByRole('button',{ name:'Xác nhận', exact:true }).click();
      await page.getByRole('button',{ name:'Cập nhật', exact:true }).click();
      await expect(page.getByText('Bạn đã cập nhật thành công thể loại.')).toBeVisible();
      await page.goto(base+'/admin/categories'); await page.locator('#cat-keyword').fill('Thể loại E2E '+run); await page.getByRole('button',{name:'Tìm kiếm',exact:true}).click(); await expect(page.locator('tbody tr')).toHaveCount(1); await expect(page.locator('tbody tr')).toContainText('Thể loại E2E '+run);
      await page.getByRole('button',{name:'Xóa',exact:true}).click(); await page.getByRole('dialog').getByRole('button',{name:'Cancel',exact:true}).click(); await expect(page.locator('tbody tr')).toContainText('Thể loại E2E '+run);
      await page.getByRole('button',{name:'Xóa',exact:true}).click(); await page.getByRole('dialog').getByRole('button',{name:'OK',exact:true}).click();
      await expect(page.getByText(/^Đã xóa thể loại "/)).toBeVisible();
      const list=await(await api(context,'categories.php?q='+encodeURIComponent('Thể loại E2E '+run))).json(); assert.equal(list.data.items.length,0);
    });
    await step('CATALOG', 'No6 thêm, No7 sửa, No5 tìm sách và kiểm tra tồn kho', async () => {
      const title = 'Sách E2E ' + run;
      let book;
      try {
        await page.goto(base + '/admin/books/new');
        await page.locator('#book-category').selectOption('1');
        await page.locator('#book-name').fill(title);
        await page.locator('#book-author').fill('E2E');
        await page.locator('#book-quantity').fill('2');
        await page.getByRole('button',{name:'Xác nhận',exact:true}).click();
        await page.getByRole('button',{name:'Đăng ký',exact:true}).click();
        await expect(page.getByText('Bạn đã đăng ký thành công sách.')).toBeVisible();
        const result = await (await api(context,'books.php?q='+encodeURIComponent(title))).json();
        assert.equal(result.data.items.length,1);
        book = result.data.items[0];
        assert.equal(book.available_count,2);
        await page.goto(base + '/admin/books/' + book.id + '/edit');
        await expect(page.locator('#book-name')).toHaveValue(title);
        await page.locator('#book-quantity').fill('3');
        await page.getByRole('button',{name:'Xác nhận',exact:true}).click();
        await page.getByRole('button',{name:'Cập nhật',exact:true}).click();
        await expect(page.getByText('Bạn đã cập nhật thành công sách.')).toBeVisible();
        await page.goto(base + '/admin/books');
        await page.locator('#book-filter-keyword').fill(title);
        const search = page.locator('.filter-form button[type="submit"]');
        await expect(search).toBeEnabled();
        const filtered = page.waitForResponse(response => {
          const url = new URL(response.url());
          return url.pathname.endsWith('/books.php') && url.searchParams.get('q') === title;
        });
        await search.click();
        assert.equal((await filtered).status(), 200);
        await expect(page.locator('tbody tr')).toHaveCount(1);
        await expect(page.locator('tbody tr')).toContainText(title);
        const current = await (await api(context,'books.php?id='+book.id)).json();
        assert.equal(current.data.available_count,3);
      } finally {
        if (book?.name === title) assert.equal((await api(context,'books.php?id='+book.id,'DELETE')).status(),200);
      }
    });
    await step('E2E14', 'Logout and browser Back/Forward protected content', async () => { await logout(page); await page.goBack(); await expect(page).toHaveURL(/\/login/); assert.equal(await page.getByRole('heading', { name: 'Thêm thể loại mới' }).count(), 0); await page.goForward(); await expect(page).toHaveURL(/\/login/); await page.reload(); await expect(page).toHaveURL(/\/login/); });
    const registrationPassword = 'signup4' + run;
    await step('E2E15', 'Registration password rules, confirmation and avatar', async () => {
      await page.getByRole('link', { name: 'Đăng ký bạn đọc', exact: true }).click(); await page.locator('#register-name').fill('Bạn đọc đăng ký E2E'); await page.locator('#register-email').fill(email); await page.locator('#register-password').fill('abcdefgh');
      await page.locator('#register-confirmation').fill('abcdefgh'); await page.getByRole('button', { name: 'Xác nhận thông tin →' }).click(); await expect(page.locator('#password-error')).toBeVisible(); await expect(page.locator('#register-password')).toBeFocused();
      await page.locator('#register-password').fill(registrationPassword); await page.locator('#register-confirmation').fill(registrationPassword); await expect(page.locator('.password-rules .valid')).toHaveCount(3);
      await page.locator('#register-avatar').setInputFiles({name:'wrong.txt', mimeType:'text/plain', buffer:Buffer.from('invalid')});
      await expect(page.locator('#avatar-error')).toBeVisible();
      await page.getByRole('button', {name:'Bỏ ảnh'}).click();
      await page.getByRole('button', {name:'Xác nhận thông tin →'}).click();
      await expect(page.getByRole('heading', {name:'Kiểm tra thông tin'})).toBeVisible();
      await page.getByRole('button', {name:'Sửa lại', exact:true}).click();
      await expect(page.locator('#register-avatar')).toHaveValue('');
      await page.getByRole('button', { name: 'Hiện mật khẩu', exact: true }).click(); await expect(page.locator('#register-password')).toHaveAttribute('type', 'text'); await page.getByRole('button', { name: 'Ẩn mật khẩu', exact: true }).click();
      await page.locator('#register-avatar').setInputFiles(image); await page.getByRole('button', { name: 'Xác nhận thông tin →' }).click(); await expect(page.getByRole('heading', { name: 'Kiểm tra thông tin' })).toBeFocused();
      await page.getByRole('button', {name:'Sửa lại',exact:true}).click();
      await expect(page.locator('#register-avatar')).toHaveValue(/avatar\.gif$/);
      await page.getByRole('button', {name:'Xác nhận thông tin →'}).click();
      await expect(page.getByRole('heading', { name: 'Kiểm tra thông tin' })).toBeFocused();
      await screenshot(page, 'e2e-register-confirmation'); await page.getByRole('button', { name: 'Đăng ký tài khoản', exact: true }).click(); await expect(page.getByRole('heading', { name: 'Đăng ký thành công' })).toBeVisible();
    });
    await step('E2E16', 'Activation email link and one-time activation', async () => {
      const mail = await mailFor(email), match = mail.Text.match(/https?:\/\/[^\s]+\/activate\?token=([a-f0-9]{64})/); assert.ok(match);
      assert.equal(new URL(match[0]).origin, base, 'Mailpit link must point to the acceptance UI');
      await page.goto(match[0]);
      const confirm = page.getByRole('button', { name: 'Kích hoạt tài khoản', exact: true });
      await expect(confirm).toBeVisible();
      assert.equal(Number(fixture('get-user', email).status), 0);
      await confirm.click();
      await expect(page.getByRole('heading', { name: 'Kích hoạt thành công' })).toBeVisible();
      await expect(page).toHaveURL(base + '/activate');
      await page.goto(base + '/final-api/user/activate.php?token=' + match[1]);
      await confirm.click();
      await expect(page.getByRole('alert')).toHaveText('Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.');
      await expect(page).toHaveURL(base + '/activate');
      const reuse = await api(context, 'auth.php?action=activate', 'POST', { token: match[1] }); assert.equal(reuse.status(), 400);
    });
    await step('E2E17', 'Reader login, refresh and Admin URL denied', async () => { await login(page, email, registrationPassword); await expect(page).toHaveURL(/\/user$/); await page.reload(); await expect(page.locator('.acc-name')).toHaveText('Bạn đọc đăng ký E2E'); await page.goto(base + '/admin/users'); await expect(page).toHaveURL(/\/login/); });
    await step('OPAC-READER', 'No17: tra cứu từ trang chủ, giữ phiên bạn đọc', async () => {
      await page.goto(base + '/user');
      await page.locator('.reader-menu a[href="/books"]').click();
      await searchCatalog();
      await expect(page.locator('.acc-name')).toHaveText('Bạn đọc đăng ký E2E');
    });
    await step('E2E18', 'Profile upload/name updates header and preserves immutable fields', async () => {
      await page.goto(base + '/user');
      await page.locator('.acc-trigger').click();
      await expect(page.locator('.dd-t')).toHaveText(/\d{4}-\d\d-\d\d \d\d:\d\d/);
      await page.locator('#account-dropdown a').click();
      await expect(page.locator('.profile-details')).toContainText(email);
      await expect(page.locator('.profile-details')).toContainText('(chưa cấp)');
      await expect(page.locator('.profile-details')).toContainText('Giáo viên');
      await page.locator('#profile-name').fill('a'.repeat(101));
      await page.getByRole('button', { name: 'Cập nhật hồ sơ', exact: true }).click();
      await expect(page.getByText('Không nhập quá 100 ký tự.', {exact:true})).toBeVisible();
      await page.locator('#profile-name').fill('E2E' + 'a'.repeat(97));
      await page.getByRole('button', { name: 'Cập nhật hồ sơ', exact: true }).click();
      await expect(page.locator('.acc-name')).toHaveText('E2E' + 'a'.repeat(97));
      await page.setViewportSize({ width:390,height:844 });
      assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
      await page.setViewportSize({ width:1366,height:900 });
      await page.locator('#profile-name').fill('Bạn đọc E2E cập nhật'); await page.locator('#profile-avatar').setInputFiles(image);
      await page.getByRole('button', { name: 'Cập nhật hồ sơ', exact: true }).click(); await expect(page.locator('.acc-name')).toHaveText('Bạn đọc E2E cập nhật'); await expect(page.locator('.av img')).toBeVisible();
      await expect.poll(()=>page.locator('.av img').evaluate(img=>img.naturalWidth)).toBeGreaterThan(0);
      await page.reload(); await expect(page.locator('#profile-name')).toHaveValue('Bạn đọc E2E cập nhật'); await screenshot(page, 'e2e-profile');
    });
    async function changePassword(current, next) {
      await page.locator('#profile-current_password').fill(current);
      await page.locator('#profile-password').fill(next);
      await page.locator('#profile-password_confirmation').fill(next);
      await page.getByRole('button', { name: 'Đổi mật khẩu', exact: true }).click();
      await expect(page.getByText('Đã đổi mật khẩu.', { exact: true })).toBeVisible();
    }
    const second = await browser.newContext();
    assert.equal((await api(second, 'auth.php?action=login', 'POST', { login: email, password: registrationPassword })).status(), 200);
    await step('E2E19', 'Password change and revoke second session', async () => {
      await changePassword(registrationPassword, 'changed4'+run);
      assert.equal((await api(second, 'auth.php?action=me')).status(), 401);
    }); await second.close();
    await step('E2E20', 'Forgot request and Admin reset email modal', async () => {
      await logout(page); await page.getByRole('link', { name: 'Quên mật khẩu?', exact: true }).click();
      const send = page.getByRole('button', { name: 'Gửi yêu cầu', exact: true });
      await send.click();
      await expect(page.locator('#forgot-error')).toHaveText('Hãy nhập email.');
      await page.locator('#forgot-email').fill('invalid');
      await send.click();
      await expect(page.locator('#forgot-error')).toHaveText('Email không đúng định dạng.');
      const boundaryEmail = 'a'.repeat(60) + '@' + 'b'.repeat(34) + '.test';
      await page.locator('#forgot-email').fill(boundaryEmail.replace('.test', 'b.test'));
      await send.click();
      await expect(page.locator('#forgot-error')).toHaveText('Không nhập quá 100 ký tự.');
      await page.locator('#forgot-email').fill(boundaryEmail);
      await send.click();
      await expect(page.getByRole('status')).toContainText('Đã ghi nhận yêu cầu');
      await page.locator('#forgot-email').fill(email); await send.click(); await expect(page.getByRole('status')).toContainText('Đã ghi nhận yêu cầu');
      await login(page, 'admin001', 'Admin123'); await page.goto(base + '/admin/users'); await page.locator('#reader-query').fill(email); await page.locator('input[type=checkbox]').check(); await page.getByRole('button', { name: 'Tìm kiếm', exact: true }).click(); await expect(page.locator('tbody tr')).toHaveCount(1); await expect(page.locator('tbody tr')).toContainText(email); await expect(page.getByRole('button', { name: 'Reset mật khẩu', exact: true })).toBeVisible();
      await page.getByRole('button', { name: 'Reset mật khẩu', exact: true }).click();
      await expect(page.getByRole('dialog')).toHaveAccessibleName(`Cấp lại mật khẩu cho ${email}? Mật khẩu mới sẽ được gửi qua email.`);
      await expect(page.getByRole('dialog')).toContainText('không hiển thị', { ignoreCase: true }); await page.getByRole('dialog').getByRole('button', { name: 'Hủy', exact: true }).click();
      await page.getByRole('button', { name: 'Reset mật khẩu', exact: true }).click(); await page.getByRole('dialog').getByRole('button', { name: 'Xác nhận', exact: true }).click(); await expect(page.getByText('Đã gửi mật khẩu mới tới ' + email + '.')).toBeVisible();
      const mail = await mailFor(email), match = mail.Text.match(/Mật khẩu mới: ([^\r\n]+)/); assert.ok(match); await logout(page); await login(page, email, match[1]); await expect(page).toHaveURL(/\/user$/);
      await page.goto(base + '/user/profile');
      const next = 'profile7' + run;
      await changePassword(match[1], next);
      await logout(page);
      await login(page, email, next);
      await expect(page).toHaveURL(/\/user$/);
    });
    await step('E2E21', 'Desktop/tablet/mobile layout no horizontal overflow', async () => {
      for (const [label, width, height] of [['desktop',1366,900],['tablet',768,1024],['mobile',390,844]]) {
        await page.setViewportSize({ width, height }); await page.goto(base + '/user/profile'); await expect(page.locator('#profile-name')).toBeVisible();
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), label + ' overflow'); await screenshot(page, 'e2e-' + label);
      }
      await logout(page); await page.goto(base + '/register'); assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)); await screenshot(page, 'e2e-register-mobile');
    });
    await step('E2E23', 'Admin pages across desktop/tablet/mobile', async () => {
      await login(page,'admin001','Admin123');
      for(const [width,height] of [[1366,900],[768,1024],[390,844]]) {
        await page.setViewportSize({width,height});
        for(const route of ['/admin/users','/admin/users/new','/admin/categories']) {
          await page.goto(base+route);await expect(page.locator('main h1')).toBeVisible();
          assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'admin layout overflow');
        }
      }
      await page.goto(base+'/admin/users');await screenshot(page,'e2e-admin-mobile');await logout(page);
    });
    await step('E2E22', 'Browser console and network unexpected errors', async () => { assert.deepEqual(browserErrors, []); assert.deepEqual(badResponses, []); assert.deepEqual(failureRequests, []); });
  } catch (error) {
    await screenshot(page, 'e2e-failure');
    // Chỉ lưu tên lỗi, không dump URL có token, cookie, password hoặc response body.
    console.log('Failure details saved as sanitized screenshot; error type:', error.name); process.exitCode = 1;
  } finally {
    fs.writeFileSync(path.join(root, '.runtime/e2e/results.json'), JSON.stringify({ results, browserErrors, badResponses, failureRequests }, null, 2));
    await context.close(); await browser.close();
    fixture('cleanup-e2e');
  }
})();
