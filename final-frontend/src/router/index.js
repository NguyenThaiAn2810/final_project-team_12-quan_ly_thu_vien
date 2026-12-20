import { createRouter, createWebHistory } from 'vue-router';
import { authRoutes } from './authRoutes';
import { catalogRoutes } from './catalogRoutes';
import { loanRoutes } from './loanRoutes';
import { setForbiddenHandler, setUnauthorizedHandler } from '@/services/api';
import { clearAuth } from '@/stores/auth';
import { authorizeRoute } from './guard';

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/',
      redirect: '/login',
    },
    ...authRoutes,
    ...catalogRoutes,
    ...loanRoutes,
    {
      path: '/:pathMatch(.*)*',
      redirect: '/login',
    },
  ],
});

router.beforeEach(authorizeRoute);

router.afterEach((to) => {
  document.title = to.meta?.title
    ? `${to.meta.title} | Quản lý thư viện`
    : 'Quản lý thư viện';
});

// Theo đặc tả No4: chưa đăng nhập (401) hoặc sai quyền (403) đều chuyển về màn hình ĐĂNG NHẬP.
setUnauthorizedHandler(() => {
  clearAuth();
  if (router.currentRoute.value.path !== '/login') {
    router.push({ path: '/login', query: { redirect: router.currentRoute.value.fullPath } });
  }
});

setForbiddenHandler(() => {
  if (router.currentRoute.value.path !== '/login') {
    router.push({
      path: '/login',
      query: { reason: 'forbidden', redirect: router.currentRoute.value.fullPath },
    });
  }
});

export default router;
