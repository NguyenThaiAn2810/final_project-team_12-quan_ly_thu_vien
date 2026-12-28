// Nhánh route của B (Thể loại No2-No4, Kho sách No5-No7, Sửa bạn đọc No10, Tra cứu sách No17)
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
  {
    path: '/admin/categories/:id/edit',
    name: 'admin-categories-edit',
    component: () => import('@/views/categories/CategoryEditView.vue'),
    meta: { title: 'Thể loại · Sửa', role: 'admin' },
  },
  {
    path: '/admin/books',
    name: 'admin-books',
    component: () => import('@/views/books/BookListView.vue'),
    meta: { title: 'Kho sách', role: 'admin' },
  },
  {
    path: '/admin/books/new',
    name: 'admin-books-new',
    component: () => import('@/views/books/BookFormView.vue'),
    meta: { title: 'Thêm sách', role: 'admin' },
  },
  {
    path: '/admin/books/:id/edit',
    name: 'admin-books-edit',
    component: () => import('@/views/books/BookFormView.vue'),
    meta: { title: 'Sửa sách', role: 'admin' },
  },
  {
    path: '/admin/users/:id/edit',
    name: 'admin-users-edit',
    component: () => import('@/views/users/ReaderEditView.vue'),
    meta: { title: 'Sửa thông tin bạn đọc', role: 'admin' },
  },
  {
    path: '/books',
    name: 'public-books',
    component: () => import('@/views/books/PublicBookCatalogView.vue'),
    meta: { title: 'Tra cứu sách', public: true },
  },
];
