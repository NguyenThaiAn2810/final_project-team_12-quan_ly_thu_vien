// Nhánh route của A — phạm vi mốc T2 (No1: Đăng nhập + Trang chủ Admin/User)
export const authRoutes = [
  {
    path: '/login',
    name: 'login',
    component: () => import('@/views/auth/LoginView.vue'),
    meta: { title: 'Đăng nhập', public: true },
  },
  {
    path: '/admin',
    name: 'admin-home',
    component: () => import('@/views/auth/AdminHomeView.vue'),
    meta: { title: 'Trang chủ thủ thư', role: 'admin' },
  },
  {
    path: '/user',
    name: 'user-home',
    component: () => import('@/views/auth/UserHomeView.vue'),
    meta: { title: 'Trang chủ bạn đọc', role: 'user' },
  },
];
