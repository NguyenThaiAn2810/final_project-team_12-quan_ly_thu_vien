// Nhánh route của B — phạm vi mốc T2 (No2: Tìm kiếm thể loại, No3: Thêm thể loại)
export const catalogRoutes = [
  {
    path: '/admin/categories',
    name: 'admin-categories',
    component: () => import('@/views/categories/CategoryListView.vue'),
    meta: { title: 'Thể loại · Tìm kiếm', role: 'admin' },
  },
  {
    path: '/admin/categories/new',
    name: 'admin-categories-new',
    component: () => import('@/views/categories/CategoryCreateView.vue'),
    meta: { title: 'Thể loại · Đăng ký', role: 'admin' },
  },
];
