<script setup>
import { RouterLink } from 'vue-router';
</script>
<template>
  <section class="card">
    <h1 class="page-title" style="margin-bottom: 8px">Trang chủ Bạn đọc</h1>
    <p class="page-subtitle">
      Chào mừng bạn đến thư viện. Việc mượn và trả sách được thực hiện tại quầy thủ thư.
    </p>
    <div class="reader-menu">
      <RouterLink class="profile-tile" to="/user/profile"><h2>Hồ sơ cá nhân</h2><p>Cập nhật họ tên, ảnh đại diện và đổi mật khẩu</p></RouterLink>
      <article v-for="item in ['Tra cứu sách', 'Sách của tôi']" :key="item" aria-disabled="true">
        <h2>{{ item }}</h2><p>Chức năng sẽ có ở mốc T5.</p>
      </article>
    </div>
  </section>
</template>
<style scoped>
.reader-menu{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:16px;margin-top:24px}
article,.profile-tile{border:1px solid var(--border);border-radius:var(--radius-md);padding:20px;background:var(--surface-muted)}
h2{font-size:16px;margin:0 0 8px}article p{color:var(--text-muted);margin:0}
</style>
