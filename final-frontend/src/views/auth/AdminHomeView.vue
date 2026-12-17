<script setup>
import { RouterLink } from 'vue-router';
</script>

<template>
  <section class="card">
    <div class="page-head" style="margin-bottom: 14px">
      <div>
        <h1 class="page-title">Trang chủ Thủ thư</h1>
        <p class="page-subtitle">
          Khung trang chủ Admin (No1 · T2) — thành viên <strong>A</strong> hoàn thiện phân quyền ở Bước 03.
        </p>
      </div>
    </div>

    <div class="home-links">
      <RouterLink class="home-tile" to="/admin/categories">
        <strong>Thể loại · Tìm kiếm (No2)</strong>
        <span>Xem danh sách, tìm kiếm và xóa thể loại</span>
      </RouterLink>
      <RouterLink class="home-tile" to="/admin/categories/new">
        <strong>Thể loại · Đăng ký (No3)</strong>
        <span>Thêm thể loại mới (3 bước xác nhận)</span>
      </RouterLink>
      <RouterLink class="home-tile" to="/admin/history">
        <strong>Lịch sử mượn (No13)</strong>
        <span>Thống kê theo sách hoặc theo bạn đọc (C)</span>
      </RouterLink>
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
