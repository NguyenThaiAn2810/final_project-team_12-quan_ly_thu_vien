import { authState, fetchCurrentAccount } from '@/stores/auth';

// Tách để kiểm thử bằng memory router; router trình duyệt dùng đúng hàm này.
export async function authorizeRoute(to) {
  const signedIn = Boolean(authState.account);
  try {
    await fetchCurrentAccount({ force: signedIn || Boolean(to.meta.role) || to.name === 'register' });
  } catch {
    return to.name === 'login' ? true : { path: '/login', query: { reason: 'connection' } };
  }
  if (signedIn && !authState.account && to.name !== 'login') {
    return { path: '/login', query: { reason: 'session' } };
  }
  if (to.meta.role && authState.account?.role !== to.meta.role) {
    return { path: '/login', query: { reason: authState.account ? 'forbidden' : 'session' } };
  }
  if (to.name === 'register' && authState.account?.role === 'user') return { path: '/user/profile' };
  return true;
}
