import { authState, fetchCurrentAccount } from '@/stores/auth';

// Tách để kiểm thử bằng memory router; router trình duyệt dùng đúng hàm này.
export async function authorizeRoute(to) {
  try {
    await fetchCurrentAccount({ force: Boolean(to.meta.role) });
  } catch {
    return to.path === '/login' ? true : { path: '/login', query: { reason: 'connection' } };
  }
  if (to.meta.role && authState.account?.role !== to.meta.role) {
    return { path: '/login', query: { reason: authState.account ? 'forbidden' : 'session' } };
  }
  if (to.path === '/register' && authState.account?.role === 'user') return { path: '/user/profile' };
  return true;
}
