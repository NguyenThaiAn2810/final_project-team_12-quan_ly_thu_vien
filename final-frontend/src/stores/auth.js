import { reactive, readonly } from 'vue';
import api from '@/services/api';
const state = reactive({ account: null, initialized: false, loading: false, error: null });
let pending = null;
let revision = 0;
export function setAccount(account) {
  revision++;
  state.account = account || null;
  state.initialized = true;
  state.error = null;
}
export function clearAuth() { setAccount(null); }
export function fetchCurrentAccount({ force = false } = {}) {
  if (pending) return pending;
  if (state.initialized && !force) return Promise.resolve(state.account);
  state.loading = true;
  const started = revision;
  pending = (async () => {
    try {
      const response = await api.get('/app/controller/auth.php', { action: 'me' },
        { skipUnauthorizedHandler: true, skipForbiddenHandler: true });
      if (started === revision) setAccount(response.data);
    } catch (err) {
      if (started === revision) {
        if (err.status === 401) clearAuth();
        else { state.error = err; throw err; }
      }
    } finally { state.loading = false; pending = null; }
    return state.account;
  })();
  return pending;
}
export async function login(values) {
  const response = await api.post('/app/controller/auth.php?action=login', values,
    { skipUnauthorizedHandler: true, skipForbiddenHandler: true });
  setAccount(response.data);
  return response.data;
}
export async function logout() {
  await api.post('/app/controller/auth.php?action=logout', {},
    { skipUnauthorizedHandler: true, skipForbiddenHandler: true });
  clearAuth();
}
export const authState = readonly(state);
