<script setup>
import { RouterLink } from 'vue-router';
</script>

<template>
  <section class="card">
    <div class="page-head" style="margin-bottom: 14px">
      <div>
        <h1 class="page-title">Trang chủ Thủ thư</h1>
        <p class="page-subtitle">
          Không gian làm việc của thủ thư. Chọn chức năng để bắt đầu.
        </p>
      </div>
    </div>

    <div class="home-links">
      <RouterLink class="home-tile" to="/admin/categories">
        <strong>Thể loại · Tìm kiếm</strong>
        <span>Xem danh sách, tìm kiếm và xóa thể loại</span>
      </RouterLink>
      <RouterLink class="home-tile" to="/admin/categories/new">
        <strong>Thể loại · Đăng ký</strong>
        <span>Thêm thể loại mới (3 bước xác nhận)</span>
      </RouterLink>
      <RouterLink class="home-tile" to="/admin/history">
        <strong>Lịch sử mượn</strong>
        <span>Tra cứu theo sách hoặc bạn đọc · Đang được bổ sung</span>
      </RouterLink>
      <RouterLink class="home-tile" to="/admin/users"><strong>Người dùng · Bạn đọc</strong><span>Tìm kiếm, thêm mới, khóa/mở khóa và cấp lại mật khẩu</span></RouterLink>
      <div v-for="item in ['Sách', 'Mượn / trả']" :key="item" class="home-tile" aria-disabled="true">
        <strong>{{ item }}</strong><span>Sẽ có trong phiên bản tiếp theo · T4</span>
      </div>
    </div>
  </section>
</template>

<style scoped>
.home-links {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 14px;
}

.home-tile {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 16px 18px;
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  background: var(--surface-muted);
  color: var(--text);
  text-decoration: none;
  transition: border-color 0.15s ease, background 0.15s ease;
}

.home-tile:hover {
  border-color: var(--primary-border);
  background: var(--primary-soft);
  text-decoration: none;
}

.home-tile span {
  font-size: 13px;
  color: var(--text-muted);
}
</style>
