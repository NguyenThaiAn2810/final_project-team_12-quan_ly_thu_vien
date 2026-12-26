<script setup>
import { computed, ref } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import api from '@/services/api';
const route = useRoute();
const router = useRouter();
const token = typeof route.query.token === 'string' ? route.query.token : '';
const validToken = /^[a-f0-9]{64}$/.test(token);
const status = ref(validToken ? 'ready' : 'invalid');
const message = ref(validToken ? 'Xác nhận để kích hoạt tài khoản bạn đọc của bạn.' : 'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.');
const submitting = ref(false);
const canActivate = computed(() => validToken && ['ready', 'retry'].includes(status.value));
async function activate() {
  if (submitting.value || !canActivate.value) return;
  submitting.value = true;
  try {
    const response = await api.post('/app/controller/auth.php?action=activate', { token },
      { skipUnauthorizedHandler: true, skipForbiddenHandler: true });
    status.value = 'success';
    message.value = response.message;
  } catch (err) {
    status.value = err.errors?.csrf || err.status === 0 || err.status >= 500 ? 'retry' : 'invalid';
    message.value = err.status >= 500 ? 'Máy chủ đang gặp sự cố. Vui lòng thử lại.' : err.message;
  } finally {
    submitting.value = false;
    // Giữ URL cho phép F5 trước khi xác nhận; xóa token sau kết quả cuối cùng.
    if (['success', 'invalid'].includes(status.value)) await router.replace({ path: '/activate', query: {} });
  }
}
</script>
<template>
  <section class="card activation-card">
    <span class="badge badge-primary">TÀI KHOẢN BẠN ĐỌC</span>
    <h1 class="page-title">{{ status === 'success' ? 'Kích hoạt thành công' : 'Kích hoạt tài khoản' }}</h1>
    <p :role="status === 'invalid' || status === 'retry' ? 'alert' : 'status'">{{ message }}</p>
    <button v-if="canActivate" class="btn btn-primary" :disabled="submitting" @click="activate">{{ submitting ? 'Đang kích hoạt…' : 'Kích hoạt tài khoản' }}</button>
    <div class="activation-links"><RouterLink to="/login">Đến trang đăng nhập</RouterLink><RouterLink v-if="status === 'invalid'" to="/register">Đăng ký lại</RouterLink></div>
  </section>
</template>
<style scoped>
.activation-card{max-width:560px;margin:40px auto;padding:36px}.activation-card h1{margin-top:18px}.activation-card p{line-height:1.8;margin:18px 0 24px}.activation-links{display:flex;gap:24px;margin-top:24px;flex-wrap:wrap}
</style>
