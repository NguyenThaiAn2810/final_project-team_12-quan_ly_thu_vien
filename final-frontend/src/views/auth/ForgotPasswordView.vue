<script setup>
import { ref } from 'vue';
import { RouterLink } from 'vue-router';
import api from '@/services/api';
const email=ref(''), message=ref(''), error=ref(''), busy=ref(false);
const requestError = ref('');
async function submit() {
  if(busy.value) return;
  error.value = message.value = requestError.value = '';
  const value = email.value.trim();
  if (!value) error.value = 'Hãy nhập email.';
  else if (Array.from(value).length > 100) error.value = 'Không nhập quá 100 ký tự.';
  // Cú pháp email do PHP kiểm tra để không loại nhầm local-part trong dấu nháy.
  if (error.value) return;
  busy.value = true;
  try {
    const response=await api.post('/app/controller/auth.php?action=forgot_password',{email:value}, {skipUnauthorizedHandler:true,skipForbiddenHandler:true});
    message.value=response.message;
  } catch (err) {
    if (err.errors?.email) error.value = err.errors.email;
    else requestError.value = !err.status || err.status >= 500 ? 'Không thể gửi yêu cầu. Vui lòng thử lại.' : err.message;
  }
  finally { busy.value=false; }
}
</script>
<template>
  <section class="card" style="max-width:560px;margin:32px auto">
    <h1 class="page-title">Quên mật khẩu</h1>
    <p class="page-subtitle">Gửi yêu cầu để thủ thư cấp lại mật khẩu qua email. Hệ thống chưa gửi mật khẩu ngay ở bước này.</p>
    <p v-if="message" class="alert alert-success" role="status">{{ message }}</p>
    <p v-if="requestError" class="alert alert-error" role="alert">{{ requestError }}</p>
    <form novalidate :aria-busy="busy" @submit.prevent="submit">
      <div class="field-group" style="margin-top:24px"><label class="field-label" for="forgot-email">Email đã đăng ký</label><input id="forgot-email" v-model="email" class="input" type="email" autocomplete="email" :disabled="busy" :aria-invalid="!!error" aria-describedby="forgot-error" /><span id="forgot-error" class="field-error" role="alert">{{ error }}</span></div>
      <button class="btn btn-primary" :disabled="busy">{{ busy?'Đang gửi…':'Gửi yêu cầu' }}</button>
    </form>
    <p><RouterLink to="/login">Trở lại đăng nhập</RouterLink></p>
  </section>
</template>
