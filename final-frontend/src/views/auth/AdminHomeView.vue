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
      <RouterLink class="home-tile" to="/admin/books">
        <strong>Kho sách</strong>
        <span>Tìm sách và xem số cuốn còn có thể cho mượn</span>
      </RouterLink>
      <RouterLink class="home-tile" to="/admin/books/new">
        <strong>Thêm sách</strong>
        <span>Nhập thông tin đầu sách mới vào kho</span>
      </RouterLink>
      <RouterLink class="home-tile" to="/admin/users">
        <strong>Bạn đọc</strong>
        <span>Quản lý tài khoản và cấp lại mật khẩu</span>
      </RouterLink>
      <RouterLink class="home-tile" to="/admin/loans/borrow">
        <strong>Lập phiếu mượn</strong>
        <span>Nhập ID sách, ID bạn đọc và ghi chú</span>
      </RouterLink>
      <RouterLink class="home-tile" to="/admin/loans">
        <strong>Sổ cái mượn – trả</strong>
        <span>Theo dõi phiếu mượn, nhận trả và gia hạn</span>
      </RouterLink>
      <RouterLink class="home-tile" to="/admin/history">
        <strong>Lịch sử mượn</strong>
        <span>Tra cứu theo sách hoặc bạn đọc</span>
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
