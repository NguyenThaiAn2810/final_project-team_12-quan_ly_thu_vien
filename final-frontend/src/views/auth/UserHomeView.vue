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
      <RouterLink class="profile-tile" to="/user/books"><h2>Tra cứu sách</h2><p>Tìm sách còn bản có thể mượn.</p></RouterLink>
      <RouterLink class="profile-tile" to="/user/my-loans"><h2>Sách của tôi</h2><p>Xem phiếu đang mượn, đã trả và gia hạn.</p></RouterLink>
    </div>
  </section>
</template>
<style scoped>
.reader-menu{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:16px;margin-top:24px}
article,.profile-tile{border:1px solid var(--border);border-radius:var(--radius-md);padding:20px;background:var(--surface-muted)}
h2{font-size:16px;margin:0 0 8px}article p{color:var(--text-muted);margin:0}
</style>
