<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { authState, logout } from '@/stores/auth';

const router = useRouter();
const menuOpen = ref(false);
const accountMenuRef = ref(null);
const loggingOut = ref(false);
const logoutError = ref('');
const avatarFailed = ref(false);
const avatarUrl = computed(() => role.value === 'user' && account.value?.avatar
  ? `/web/avatar/${encodeURIComponent(account.value.avatar)}` : null);

const account = computed(() => authState.account);
const role = computed(() => account.value?.role || null);
watch(avatarUrl, () => { avatarFailed.value = false; });
const homeRoute = computed(() => {
  if (role.value === 'admin') return '/admin';
  if (role.value === 'user') return '/user';
  return '/login';
});
const displayName = computed(() => {
  if (!account.value) return '';
  return role.value === 'admin' ? account.value.login_id : account.value.name;
});

function toggleMenu() {
  menuOpen.value = !menuOpen.value;
}

function handleOutsideClick(event) {
  if (accountMenuRef.value && !accountMenuRef.value.contains(event.target)) {
    menuOpen.value = false;
  }
}

async function handleLogout() {
  if (loggingOut.value) return;
  loggingOut.value = true;
  logoutError.value = '';
  try {
    await logout();
    menuOpen.value = false;
    await router.replace('/login');
  } catch (err) {
    logoutError.value = !err.status || err.status >= 500 ? 'Chưa thể đăng xuất. Vui lòng thử lại.' : err.message;
  } finally {
    loggingOut.value = false;
  }
}
function handleEscape(event) {
  if (event.key === 'Escape' && menuOpen.value) {
    menuOpen.value = false;
    accountMenuRef.value?.querySelector('button')?.focus();
  }
}

onMounted(() => {
  document.addEventListener('click', handleOutsideClick);
  document.addEventListener('keydown', handleEscape);
});

onBeforeUnmount(() => {
  document.removeEventListener('click', handleOutsideClick);
  document.removeEventListener('keydown', handleEscape);
});
</script>

<template>
  <header class="app-header">
    <div class="header-inner">
      <div class="brand-group">
        <RouterLink class="brand" :to="homeRoute">
          <span class="brand-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
              <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
            </svg>
          </span>
          <span class="brand-text">Quản lý Thư viện</span>
        </RouterLink>

        <nav v-if="role === 'admin'" class="main-nav" aria-label="Điều hướng thủ thư">
          <RouterLink to="/admin">Trang chủ</RouterLink>
          <RouterLink to="/admin/categories">Thể loại</RouterLink>
          <RouterLink to="/admin/categories/new">Thêm thể loại</RouterLink>
          <RouterLink to="/admin/books">Sách</RouterLink>
          <RouterLink to="/admin/users">Bạn đọc</RouterLink>
          <RouterLink to="/admin/history">Lịch sử mượn</RouterLink>
          <RouterLink to="/admin/loans">Mượn / trả</RouterLink>
        </nav>

        <nav v-else-if="role === 'user'" class="main-nav" aria-label="Điều hướng bạn đọc">
          <RouterLink to="/user">Trang chủ</RouterLink>
          <RouterLink to="/books">Tra cứu sách</RouterLink>
          <RouterLink to="/user/profile">Hồ sơ</RouterLink>
        </nav>

        <nav v-else class="main-nav" aria-label="Điều hướng công khai">
          <RouterLink to="/books">Tra cứu sách</RouterLink>
        </nav>
      </div>

      <div class="header-right">
        <div v-if="account" ref="accountMenuRef" class="acc" :class="{ open: menuOpen }">
          <button type="button" class="acc-trigger" :aria-expanded="menuOpen" aria-controls="account-dropdown" @click.stop="toggleMenu">
            <span class="av" aria-hidden="true">
              <img v-if="avatarUrl && !avatarFailed" :src="avatarUrl" alt="" @error="avatarFailed = true" />
              <svg v-else viewBox="0 0 32 32">
                <circle cx="16" cy="12" r="5" fill="#fff" />
                <path d="M6 28c1.5-5.5 5.5-8 10-8s8.5 2.5 10 8z" fill="#fff" />
              </svg>
            </span>
            <span class="acc-name">{{ displayName }}</span>
            <svg class="chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
              <path
                fill-rule="evenodd"
                d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z"
                clip-rule="evenodd"
              />
            </svg>
          </button>

          <div id="account-dropdown" class="dd">
            <div v-if="account.logged_in_at" class="dd-t">
              Đăng nhập lúc: {{ account.logged_in_at }}
            </div>
            <RouterLink v-if="role === 'user'" class="dd-btn" to="/user/profile" @click="menuOpen=false">Hồ sơ cá nhân</RouterLink>
            <p v-if="logoutError" class="field-error" role="alert">{{ logoutError }}</p>
            <button type="button" class="dd-btn" :disabled="loggingOut" @click="handleLogout">{{ loggingOut ? 'Đang đăng xuất…' : 'Đăng xuất' }}</button>
          </div>
        </div>

        <RouterLink v-else class="btn btn-primary btn-sm" to="/login">Đăng nhập</RouterLink>
      </div>
    </div>
  </header>
</template>

<style scoped>
.app-header {
  background: var(--surface);
  border-bottom: 1px solid var(--border);
  position: sticky;
  top: 0;
  z-index: 30;
}

.header-inner {
  max-width: 1120px;
  margin: 0 auto;
  min-height: 60px;
  padding: 8px 24px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.brand-group {
  display: flex;
  align-items: center;
  gap: 24px;
  flex-wrap: wrap;
}

.brand {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  text-decoration: none;
  color: var(--text);
}

.brand:hover {
  text-decoration: none;
}

.brand-icon {
  width: 34px;
  height: 34px;
  border-radius: 9px;
  background: var(--primary);
  color: #fff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.brand-icon svg {
  width: 18px;
  height: 18px;
}

.brand-text {
  font-size: 15.5px;
  font-weight: 700;
  letter-spacing: -0.01em;
}

.main-nav {
  display: flex;
  align-items: center;
  gap: 4px;
  flex-wrap: wrap;
}

.main-nav a {
  padding: 6px 12px;
  border-radius: var(--radius-sm);
  font-size: 13.5px;
  font-weight: 500;
  color: var(--text-secondary);
  text-decoration: none;
  transition: background 0.15s ease, color 0.15s ease;
}

.main-nav a:hover {
  background: var(--surface-muted);
  color: var(--text);
  text-decoration: none;
}

.main-nav a.router-link-exact-active {
  background: var(--primary-soft);
  color: var(--primary);
  font-weight: 600;
}

.header-right {
  margin-left: auto;
  max-width: 100%;
}

.acc {
  position: relative;
}

.acc-trigger {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 4px 10px 4px 5px;
  border-radius: 999px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  cursor: pointer;
  transition: background 0.15s ease, border-color 0.15s ease;
}

.acc-trigger:hover,
.acc.open .acc-trigger {
  background: var(--surface-muted);
  border-color: var(--border-strong);
}

.av {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  overflow: hidden;
  display: inline-flex;
  background: #94a3b8;
}

.av svg, .av img {
  width: 100%;
  height: 100%;
  display: block;
  object-fit: cover;
}

.acc-name {
  max-width: min(220px, 52vw);
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
  font-size: 13.5px;
  font-weight: 600;
}

.chevron {
  width: 16px;
  height: 16px;
  color: var(--text-muted);
}

.dd {
  display: none;
  position: absolute;
  right: 0;
  top: calc(100% + 8px);
  min-width: 220px;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-md);
  box-shadow: var(--shadow-md);
  padding: 6px;
  z-index: 40;
}

.acc.open .dd {
  display: block;
}

.dd-t {
  padding: 8px 10px;
  font-size: 12px;
  color: var(--text-muted);
  border-bottom: 1px solid var(--border);
  margin-bottom: 4px;
  white-space: nowrap;
}

.dd-btn {
  display: block;
  width: 100%;
  text-align: left;
  background: none;
  border: 0;
  border-radius: var(--radius-sm);
  padding: 8px 10px;
  font: 500 13.5px "Inter", "Segoe UI", system-ui, sans-serif;
  color: var(--danger);
  cursor: pointer;
}

.dd-btn:hover {
  background: var(--danger-bg);
}
.dd-btn:disabled { color: var(--text-muted); cursor: not-allowed; }
</style>
