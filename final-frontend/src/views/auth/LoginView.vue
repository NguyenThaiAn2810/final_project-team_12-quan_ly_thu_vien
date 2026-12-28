<script setup>
import { computed, reactive, ref } from 'vue';
import { onBeforeRouteLeave, RouterLink, useRoute, useRouter } from 'vue-router';
import { authState, login } from '@/stores/auth';
const router = useRouter();
const route = useRoute();
const form = reactive({ account_type: 'auto', login: '', password: '' });
const errors = ref({});
const message = ref('');
const submitting = ref(false);
onBeforeRouteLeave(() => !submitting.value);
const visible = ref(false);
const identifierLabel = computed(() => form.account_type === 'admin' ? 'Mã đăng nhập thủ thư' : form.account_type === 'user' ? 'Email bạn đọc' : 'Email hoặc mã đăng nhập');
const identifierPlaceholder = computed(() => form.account_type === 'admin' ? 'Ví dụ: admin001' : form.account_type === 'user' ? 'Ví dụ: gv.lan@library.edu.vn' : 'Email hoặc mã đăng nhập');
const identifierType = computed(() => form.account_type === 'user' ? 'email' : 'text');
async function submit() {
  if (submitting.value) return;
  submitting.value = true;
  errors.value = {};
  message.value = '';
  try {
    const payload = { password: form.password, account_type: form.account_type };
    if (form.account_type === 'admin') payload.login_id = form.login.trim();
    else if (form.account_type === 'user') payload.email = form.login.trim();
    else payload.login = form.login.trim();
    const account = await login(payload);
    form.password = '';
    submitting.value = false;
    await router.replace(account.role === 'admin' ? '/admin' : '/user');
  } catch (err) {
    errors.value = err.errors || {};
    message.value = !err.status || err.status >= 500 ? 'Máy chủ đang gặp sự cố. Vui lòng thử lại sau.' : err.message;
  } finally { submitting.value = false; }
}
</script>
<template>
  <section class="login-layout">
    <aside class="login-intro">
      <span class="eyebrow">THƯ VIỆN · NHÓM 12</span>
      <svg class="book-mark" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M50 24C36 14 18 16 10 20v59c12-5 27-4 40 4 13-8 28-9 40-4V20c-8-4-26-6-40 4Zm0 0v59M22 33c7-1 13 0 19 3m-19 9c7-1 13 0 19 3m18-12c6-3 12-4 19-3m-19 15c6-3 12-4 19-3"/></svg>
      <h1>Mở trang sách.<br>Mở thêm tri thức.</h1>
      <p>Không gian kết nối bạn đọc và thư viện. Đăng nhập để bắt đầu hành trình khám phá của bạn.</p>
      <span class="intro-foot">Quản lý thư viện</span>
    </aside>
    <div class="login-form">
      <span class="badge badge-primary">CHÀO MỪNG TRỞ LẠI</span>
      <h2>Đăng nhập</h2>
      <p class="page-subtitle">Sử dụng tài khoản thư viện của bạn.</p>
      <p v-if="route.query.reason === 'forbidden'" class="alert alert-info">Tài khoản hiện tại không có quyền truy cập trang này.</p>
      <p v-if="authState.error || route.query.reason === 'connection'" class="alert alert-error">Không thể kiểm tra phiên đăng nhập. Vui lòng kiểm tra kết nối máy chủ.</p>
      <p v-if="route.query.reason === 'session'" class="alert alert-info">Vui lòng đăng nhập để tiếp tục.</p>
      <form novalidate :aria-busy="submitting" @submit.prevent="submit">
        <p v-if="message" class="alert alert-error" role="alert">{{ message }}</p>
        <div class="field-group">
          <label for="account-type" class="field-label">Loại tài khoản <span class="req">*</span></label>
          <select id="account-type" v-model="form.account_type" class="input" :disabled="submitting">
            <option value="auto">Tự nhận diện</option>
            <option value="admin">Thủ thư (admin)</option>
            <option value="user">Bạn đọc (user)</option>
          </select>
        </div>
        <div class="field-group">
          <label for="login" class="field-label">{{ identifierLabel }} <span class="req">*</span></label>
          <span v-if="errors.login" id="login-error" class="field-error">{{ errors.login }}</span>
          <span v-if="errors.login_id" id="login-id-error" class="field-error">{{ errors.login_id }}</span>
          <span v-if="errors.email" id="email-error" class="field-error">{{ errors.email }}</span>
          <input id="login" v-model="form.login" class="input" :class="{ 'has-error': errors.login || errors.login_id || errors.email }" :type="identifierType" autocomplete="username" :placeholder="identifierPlaceholder" :aria-invalid="!!(errors.login || errors.login_id || errors.email)" :aria-describedby="errors.login_id ? 'login-id-error' : errors.email ? 'email-error' : errors.login ? 'login-error' : undefined" :disabled="submitting" />
        </div>
        <div class="field-group">
          <label for="password" class="field-label">Mật khẩu <span class="req">*</span></label>
          <span v-if="errors.password" id="password-error" class="field-error">{{ errors.password }}</span>
          <div class="password-wrap">
            <input id="password" v-model="form.password" class="input" :class="{ 'has-error': errors.password }" :type="visible ? 'text' : 'password'" autocomplete="current-password" placeholder="Nhập mật khẩu" :aria-invalid="!!errors.password" :aria-describedby="errors.password ? 'password-error' : undefined" :disabled="submitting" />
            <button class="password-toggle" type="button" :aria-label="visible ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'" :aria-pressed="visible" @click="visible = !visible">{{ visible ? 'Ẩn' : 'Hiện' }}</button>
          </div>
        </div>
        <button class="btn btn-primary login-submit" type="submit" :disabled="submitting">{{ submitting ? 'Đang đăng nhập…' : 'Đăng nhập' }} <span aria-hidden="true">→</span></button>
      </form>
      <p style="text-align:right"><RouterLink to="/forgot-password">Quên mật khẩu?</RouterLink></p>
      <p class="register-prompt">Chưa có tài khoản? <RouterLink to="/register">Đăng ký bạn đọc</RouterLink></p>
      <p class="login-help">Cần hỗ trợ tài khoản? Vui lòng liên hệ thủ thư.</p>
    </div>
  </section>
</template>
<style scoped>
.login-layout{display:grid;grid-template-columns:1fr 1fr;max-width:960px;margin:40px auto;background:var(--surface);border:1px solid var(--border);border-radius:20px;overflow:hidden;box-shadow:var(--shadow-md)}
.login-intro{padding:48px 40px;color:white;background:linear-gradient(150deg,#172d64,#2563eb);display:flex;flex-direction:column;align-items:flex-start}
.eyebrow{font-size:11px;letter-spacing:.16em;opacity:.8}.book-mark{width:96px;height:96px;margin:42px 0 18px;color:#bfdbfe}.login-intro h1{font-size:34px;line-height:1.25;letter-spacing:-.035em;margin:0 0 18px}.login-intro p{color:#dbeafe;max-width:320px;line-height:1.8}.intro-foot{margin-top:38px;font-size:12px;opacity:.7}
.login-form{padding:50px 40px}.login-form h2{font-size:28px;margin:16px 0 6px;letter-spacing:-.03em}.login-form form{margin-top:28px}.password-wrap{position:relative}.password-wrap input{padding-right:60px}.password-toggle{position:absolute;right:8px;top:8px;border:0;background:none;color:var(--primary);cursor:pointer;padding:4px}.login-submit{width:100%;height:44px;justify-content:space-between}.login-help{font-size:12px;color:var(--text-muted);margin-top:24px}.login-form .alert{margin-top:16px}
.register-prompt{text-align:center;margin:22px 0 0;color:var(--text-secondary)}.register-prompt a{font-weight:600}
@media(max-width:700px){.login-layout{grid-template-columns:1fr;margin:8px auto}.login-intro{padding:24px}.book-mark,.intro-foot{display:none}.login-intro h1{font-size:26px;margin-top:16px}.login-intro p{margin-bottom:0}.login-form{padding:28px 24px}}
</style>
