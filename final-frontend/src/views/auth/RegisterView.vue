<script setup>
import { computed, nextTick, onBeforeUnmount, reactive, ref } from 'vue';
import { RouterLink } from 'vue-router';
import api from '@/services/api';

const step = ref(1);
const form = reactive({ name: '', email: '', password: '', password_confirmation: '' });
const errors = ref({});
const message = ref('');
const submitting = ref(false);
const visible = ref(false);
const avatar = ref(null);
const avatarPreview = ref('');
const formElement = ref(null);
const stepHeading = ref(null);
const emailSent = ref('');
const rules = computed(() => [
  { label: 'Từ 8 đến 32 ký tự', valid: Array.from(form.password).length >= 8 && Array.from(form.password).length <= 32 },
  { label: 'Có chữ hoa (A–Z)', valid: /\p{Lu}/u.test(form.password) },
  { label: 'Có chữ thường (a–z)', valid: /\p{Ll}/u.test(form.password) },
  { label: 'Có số (0–9)', valid: /\p{Nd}/u.test(form.password) },
  { label: 'Có ký tự đặc biệt (ví dụ: ! @ # $)', valid: /[\p{P}\p{S}]/u.test(form.password) },
]);
const confirmationMatches = computed(() => form.password_confirmation !== '' && form.password === form.password_confirmation);

function releasePreview() {
  if (avatarPreview.value) URL.revokeObjectURL(avatarPreview.value);
  avatarPreview.value = '';
}
onBeforeUnmount(() => {
  releasePreview();
  form.password = '';
  form.password_confirmation = '';
});
function selectAvatar(event) {
  delete errors.value.avatar;
  releasePreview();
  avatar.value = null;
  const file = event.target.files?.[0];
  if (!file) return;
  if (file.size > 2 * 1024 * 1024) errors.value.avatar = 'Avatar không vượt quá 2MB.';
  else if (!/\.(jpe?g|png|gif)$/i.test(file.name) || !['image/jpeg', 'image/png', 'image/gif'].includes(file.type)) {
    errors.value.avatar = 'Avatar phải là ảnh jpg, jpeg, png hoặc gif.';
  } else {
    avatar.value = file;
    avatarPreview.value = URL.createObjectURL(file);
  }
  if (errors.value.avatar) event.target.value = '';
}
function validateForm() {
  const next = {};
  const name = form.name.trim();
  const email = form.email.trim();
  if (!name) next.name = 'Hãy nhập họ và tên.';
  else if (Array.from(name).length > 100 || /\p{C}/u.test(name)) next.name = 'Họ và tên không quá 100 ký tự và không chứa ký tự điều khiển.';
  if (!email) next.email = 'Hãy nhập email.';
  else if (email.length > 100 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) next.email = 'Email phải đúng định dạng và không quá 100 ký tự.';
  if (!form.password) next.password = 'Hãy nhập mật khẩu.';
  else if (rules.value.some(rule => !rule.valid)) next.password = 'Mật khẩu phải đủ 8–32 ký tự, có chữ hoa, chữ thường, số và ký tự đặc biệt.';
  else if (new TextEncoder().encode(form.password).length > 72 || /\p{C}/u.test(form.password)) next.password = 'Mật khẩu tối đa 72 byte và không chứa ký tự điều khiển.';
  if (!form.password_confirmation) next.password_confirmation = 'Hãy nhập lại mật khẩu.';
  else if (!confirmationMatches.value) next.password_confirmation = 'Mật khẩu nhập lại không khớp.';
  if (errors.value.avatar) next.avatar = errors.value.avatar;
  errors.value = next;
  return Object.keys(next).length === 0;
}
async function focusFirstError() {
  await nextTick();
  formElement.value?.querySelector('[aria-invalid="true"]')?.focus();
}
async function changeStep(value) {
  step.value = value;
  await nextTick();
  stepHeading.value?.focus();
}
function payload() {
  const data = new FormData();
  for (const [key, value] of Object.entries(form)) data.append(key, value);
  if (avatar.value) data.append('avatar', avatar.value);
  return data;
}
async function submit() {
  if (submitting.value) return;
  message.value = '';
  if (!validateForm()) { await changeStep(1); await focusFirstError(); return; }
  submitting.value = true;
  try {
    const action = step.value === 1 ? 'register_validate' : 'register';
    const response = await api.post(`/app/controller/auth.php?action=${action}`, payload(),
      { skipUnauthorizedHandler: true, skipForbiddenHandler: true });
    if (step.value === 1) {
      form.name = form.name.trim();
      form.email = form.email.trim();
      visible.value = false;
      await changeStep(2);
    } else {
      emailSent.value = response.data.email;
      form.password = '';
      form.password_confirmation = '';
      avatar.value = null;
      releasePreview();
      await changeStep(3);
    }
  } catch (err) {
    errors.value = err.errors || {};
    message.value = err.status >= 500 ? 'Chưa thể hoàn tất đăng ký hoặc gửi email kích hoạt. Vui lòng thử lại sau.' : err.message;
    if (err.status === 422) { await changeStep(1); await focusFirstError(); }
  } finally { submitting.value = false; }
}
</script>

<template>
  <section class="register-layout">
    <aside class="register-intro">
      <span class="eyebrow">THƯ VIỆN · NHÓM 12</span>
      <svg viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M50 24C36 14 18 16 10 20v59c12-5 27-4 40 4 13-8 28-9 40-4V20c-8-4-26-6-40 4Zm0 0v59M22 33c7-1 13 0 19 3m18 0c6-3 12-4 19-3"/></svg>
      <h1>Hành trình tri thức<br>bắt đầu từ đây.</h1>
      <p>Tạo tài khoản bạn đọc để kết nối với thư viện và khám phá kho sách dành cho bạn.</p>
      <ol class="steps" aria-label="Các bước đăng ký">
        <li v-for="(label, index) in ['Nhập thông tin', 'Xác nhận', 'Hoàn tất']" :key="label" :class="{ active: step === index + 1, done: step > index + 1 }" :aria-current="step === index + 1 ? 'step' : undefined"><span>{{ step > index + 1 ? '✓' : index + 1 }}</span>{{ label }}</li>
      </ol>
      <p class="intro-note">Chúng tôi sẽ gửi email để xác nhận tài khoản của bạn.</p>
    </aside>
    <div class="register-form">
      <span class="badge badge-primary">TÀI KHOẢN BẠN ĐỌC</span>
      <h2 ref="stepHeading" tabindex="-1">{{ step === 1 ? 'Đăng ký tài khoản' : step === 2 ? 'Kiểm tra thông tin' : 'Đăng ký thành công' }}</h2>
      <p v-if="step === 1" class="page-subtitle">Điền thông tin của bạn. Các mục có dấu * là bắt buộc.</p>
      <p v-if="message" class="alert alert-error" role="alert">{{ message }}</p>
      <form v-if="step < 3" ref="formElement" novalidate :aria-busy="submitting" @submit.prevent="submit">
        <fieldset :disabled="submitting">
          <template v-if="step === 1">
            <div class="field-group">
              <label class="field-label" for="register-name">Họ và tên <span class="req">*</span></label>
              <input id="register-name" v-model="form.name" name="name" class="input" autocomplete="name" maxlength="100" :aria-invalid="!!errors.name" :aria-describedby="errors.name ? 'name-error' : undefined" placeholder="Nhập họ và tên" />
              <span v-if="errors.name" id="name-error" class="field-error">{{ errors.name }}</span>
            </div>
            <div class="field-group">
              <label class="field-label" for="register-email">Email <span class="req">*</span></label>
              <input id="register-email" v-model="form.email" name="email" class="input" type="email" autocomplete="email" maxlength="100" :aria-invalid="!!errors.email" :aria-describedby="errors.email ? 'email-error' : 'email-hint'" placeholder="ban@example.com" />
              <span v-if="errors.email" id="email-error" class="field-error">{{ errors.email }}</span>
              <span v-else id="email-hint" class="field-hint">Dùng để đăng nhập và nhận email kích hoạt tài khoản.</span>
            </div>
            <div class="field-group">
              <label class="field-label" for="register-password">Mật khẩu <span class="req">*</span></label>
              <div class="password-wrap">
                <input id="register-password" v-model="form.password" name="password" class="input" :type="visible ? 'text' : 'password'" autocomplete="new-password" :aria-invalid="!!errors.password" :aria-describedby="errors.password ? 'password-error password-rules' : 'password-rules'" placeholder="Tạo mật khẩu an toàn" />
                <button type="button" class="password-toggle" :aria-label="visible ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'" :aria-pressed="visible" @click="visible = !visible">{{ visible ? 'Ẩn' : 'Hiện' }}</button>
              </div>
              <span v-if="errors.password" id="password-error" class="field-error">{{ errors.password }}</span>
              <ul id="password-rules" class="password-rules" aria-label="Điều kiện mật khẩu"><li v-for="rule in rules" :key="rule.label" :class="{ valid: rule.valid }"><span aria-hidden="true">{{ rule.valid ? '✓' : '○' }}</span><span class="sr-only">{{ rule.valid ? 'Đã đạt:' : 'Chưa đạt:' }}</span>{{ rule.label }}</li></ul>
            </div>
            <div class="field-group">
              <label class="field-label" for="register-confirmation">Nhập lại mật khẩu <span class="req">*</span></label>
              <input id="register-confirmation" v-model="form.password_confirmation" name="password_confirmation" class="input" :type="visible ? 'text' : 'password'" autocomplete="new-password" :aria-invalid="!!errors.password_confirmation" :aria-describedby="errors.password_confirmation ? 'confirmation-error' : undefined" placeholder="Nhập lại mật khẩu vừa tạo" />
              <span v-if="errors.password_confirmation" id="confirmation-error" class="field-error">{{ errors.password_confirmation }}</span>
              <span v-else-if="confirmationMatches" class="confirmation-ok">✓ Mật khẩu trùng khớp</span>
            </div>
            <div class="field-group">
              <label class="field-label" for="register-avatar">Ảnh đại diện <span class="optional">(không bắt buộc)</span></label>
              <input id="register-avatar" type="file" name="avatar" accept=".jpg,.jpeg,.png,.gif" :aria-invalid="!!errors.avatar" :aria-describedby="errors.avatar ? 'avatar-error' : 'avatar-hint'" @change="selectAvatar" />
              <span v-if="errors.avatar" id="avatar-error" class="field-error">{{ errors.avatar }}</span>
              <span v-else id="avatar-hint" class="field-hint">JPG, PNG hoặc GIF · Tối đa 2MB.</span>
              <img v-if="avatarPreview" class="avatar-preview" :src="avatarPreview" alt="Xem trước ảnh đại diện" />
            </div>
          </template>
          <template v-else>
            <p class="page-subtitle">Kiểm tra thông tin trước khi tạo tài khoản.</p>
            <dl class="confirmation"><dt>Họ và tên</dt><dd>{{ form.name }}</dd><dt>Email</dt><dd>{{ form.email }}</dd><dt>Mật khẩu</dt><dd>•••••••• <span class="field-hint">Đáp ứng các điều kiện bảo mật</span></dd><dt>Nhập lại mật khẩu</dt><dd>••••••••</dd><dt>Ảnh đại diện</dt><dd><img v-if="avatarPreview" class="avatar-preview" :src="avatarPreview" alt="Ảnh đại diện đã chọn" /><span v-else>Dùng ảnh mặc định</span></dd></dl>
            <p class="alert alert-info">Sau khi đăng ký, hãy mở email kích hoạt trong vòng 24 giờ để có thể đăng nhập.</p>
          </template>
          <div class="actions"><button v-if="step === 2" class="btn" type="button" @click="changeStep(1)">Sửa lại</button><button class="btn btn-primary submit" type="submit">{{ submitting ? 'Đang xử lý…' : step === 1 ? 'Xác nhận thông tin →' : 'Đăng ký tài khoản' }}</button></div>
        </fieldset>
      </form>
      <div v-else class="complete" role="status"><span class="success-mark" aria-hidden="true">✓</span><p>Email kích hoạt đã được gửi tới <strong>{{ emailSent }}</strong>.</p><p>Kiểm tra hộp thư đến và thư rác. Liên kết có hiệu lực trong 24 giờ.</p><RouterLink class="btn btn-primary" to="/login">Đến trang đăng nhập</RouterLink></div>
      <p v-if="step < 3" class="login-prompt">Đã có tài khoản? <RouterLink to="/login">Đăng nhập</RouterLink></p>
    </div>
  </section>
</template>

<style scoped>
.register-layout{display:grid;grid-template-columns:minmax(260px,.8fr) minmax(0,1.2fr);max-width:1000px;margin:24px auto;background:var(--surface);border:1px solid var(--border);border-radius:20px;overflow:hidden;box-shadow:var(--shadow-md)}
.register-intro{padding:40px 34px;color:white;background:linear-gradient(150deg,#172d64,#2563eb)}.eyebrow{font-size:11px;letter-spacing:.16em;color:#dbeafe}.register-intro svg{display:block;width:80px;height:80px;color:#bfdbfe;margin:48px 0 24px}.register-intro h1{font-size:30px;line-height:1.3;letter-spacing:-.03em;margin:0 0 18px}.register-intro p{color:#dbeafe;line-height:1.8}.intro-note{font-size:12px;margin-top:32px}
.steps{list-style:none;margin:34px 0 0;padding:0;display:grid;gap:18px}.steps li{display:flex;align-items:center;gap:12px;color:#cbd5e1}.steps li span{width:30px;height:30px;border:1px solid #93b4fa;border-radius:50%;display:grid;place-items:center}.steps li.active{color:white;font-weight:700}.steps li.active span{background:white;color:var(--primary)}.steps li.done{color:#bbf7d0}
.register-form{padding:40px}.register-form h2{font-size:26px;letter-spacing:-.02em;margin:14px 0 8px}.register-form form{margin-top:24px}.register-form fieldset{border:0;margin:0;padding:0;min-width:0}.register-form .alert{margin-top:18px}.password-wrap{position:relative}.password-wrap input{padding-right:60px}.password-toggle{position:absolute;right:8px;top:8px;border:0;background:none;color:var(--primary);cursor:pointer;padding:4px}.password-rules{list-style:none;margin:6px 0 0;padding:12px 14px;background:var(--surface-muted);border-radius:8px;display:grid;gap:5px;font-size:12px;color:var(--text-muted)}.password-rules li{display:flex;gap:8px}.password-rules .valid,.confirmation-ok{color:var(--success-text)}.confirmation-ok{font-size:12px}.optional{font-weight:400;color:var(--text-muted);font-size:12px}.avatar-preview{width:64px;height:64px;object-fit:cover;border-radius:50%;border:1px solid var(--border);margin-top:6px}.actions{display:flex;gap:12px;margin-top:24px}.submit{flex:1;height:44px}.login-prompt{text-align:center;color:var(--text-secondary);margin:24px 0 0}.login-prompt a{font-weight:600}.confirmation{margin:24px 0;display:grid;gap:8px}.confirmation dt{color:var(--text-muted);font-size:12px}.confirmation dd{margin:0 0 12px;overflow-wrap:anywhere}.complete{padding-top:28px}.complete p{overflow-wrap:anywhere;line-height:1.8}.success-mark{display:grid;place-items:center;width:48px;height:48px;border-radius:50%;background:var(--success-bg);color:var(--success-text);font-size:28px}.complete .btn{margin-top:16px}.sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}input[aria-invalid=true]{border-color:var(--danger)}input[type=file]{max-width:100%;font:inherit;font-size:12px}input[type=file]::file-selector-button{padding:8px 12px;border:1px solid var(--border-strong);border-radius:6px;background:var(--surface-muted);margin-right:12px;cursor:pointer}
@media(max-width:720px){.register-layout{grid-template-columns:1fr;margin:8px auto}.register-intro{padding:24px}.register-intro svg,.intro-note{display:none}.register-intro h1{font-size:24px;margin-top:16px}.register-intro p{margin-bottom:0}.steps{display:flex;flex-wrap:wrap;gap:14px;margin-top:22px;font-size:12px}.steps li{gap:6px}.steps li span{width:24px;height:24px}.register-form{padding:28px 22px}}
</style>
