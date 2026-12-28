<script setup>
import { onMounted, onBeforeUnmount } from 'vue';
import { RouterView, RouterLink, useRoute, useRouter } from 'vue-router';
import AppHeader from '@/components/AppHeader.vue';
import { authState, fetchCurrentAccount } from '@/stores/auth';
const route = useRoute();
const router = useRouter();
async function recheck() {
  if (route.meta.role || authState.account) {
    try {
      await fetchCurrentAccount({ force: true });
      if (!authState.account || (route.meta.role && authState.account.role !== route.meta.role)) {
        await router.replace({ path: '/login', query: { reason: 'session' } });
      }
    } catch { /* Hiển thị lỗi và cho phép thử lại. */ }
  }
}
function handlePageShow(event) {
  // Lần tải mới đã do router kiểm tra; chỉ kiểm tra lại khi phục hồi từ BFCache.
  if (event.persisted) recheck();
}
onMounted(() => window.addEventListener('pageshow', handlePageShow));
onBeforeUnmount(() => window.removeEventListener('pageshow', handlePageShow));
</script>
<template>
  <div class="app-shell">
    <AppHeader v-if="!route.meta.role || (!authState.loading && !authState.error && authState.account?.role === route.meta.role)" />
    <main class="app-main">
      <section v-if="route.meta.role && authState.loading" class="card" role="status">Đang kiểm tra phiên đăng nhập…</section>
      <section v-else-if="route.meta.role && authState.error" class="card" role="alert">
        Không thể kiểm tra phiên. Vui lòng kiểm tra kết nối.
        <button class="btn" @click="recheck">Thử lại</button>
      </section>
      <RouterView v-else-if="!route.meta.role || authState.account?.role === route.meta.role" />
      <section v-else class="card">Phiên đã kết thúc. <RouterLink to="/login">Đăng nhập lại</RouterLink></section>
    </main>
  </div>
</template>
