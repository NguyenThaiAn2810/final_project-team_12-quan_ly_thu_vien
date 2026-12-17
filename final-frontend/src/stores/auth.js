import { reactive, readonly } from 'vue';
import api from '@/services/api';

/**
 * Trạng thái đăng nhập dùng chung (A phụ trách chính — nối API auth.php ở Bước 03).
 */
const state = reactive({
  account: null, // { id, role: 'admin'|'user', login_id?, name?, email?, avatar?, logged_in_at? }
  initialized: false,
  loading: false,
});

export function setAccount(account) {
  state.account = account || null;
  state.initialized = true;
}

export function clearAuth() {
  state.account = null;
  state.initialized = true;
}

export async function fetchCurrentAccount() {
  state.loading = true;
  try {
    const response = await api.get(
      '/app/controller/auth.php',
      { action: 'me' },
      { skipUnauthorizedHandler: true }
    );
    state.account = response?.data || null;
  } catch {
    // Ở Bước 01 auth.php chưa triển khai hoặc chưa đăng nhập -> giữ trạng thái khách.
    state.account = null;
  } finally {
    state.initialized = true;
    state.loading = false;
  }
  return state.account;
}

export const authState = readonly(state);
