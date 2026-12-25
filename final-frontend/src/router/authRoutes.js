// Nhánh route của A — phạm vi mốc T2 (No1: Đăng nhập + Trang chủ Admin/User)
export const authRoutes = [
  { path:'/forgot-password',name:'forgot-password',component:()=>import('@/views/auth/ForgotPasswordView.vue'),meta:{title:'Quên mật khẩu',public:true} },
  { path:'/user/profile',name:'user-profile',component:()=>import('@/views/auth/ProfileView.vue'),meta:{title:'Hồ sơ cá nhân',role:'user'} },
  { path:'/user/books',name:'user-books',component:()=>import('@/views/books/BookSearchView.vue'),meta:{title:'Tra cứu sách',role:'user'} },
  { path:'/user/my-loans',name:'user-my-loans',component:()=>import('@/views/loans/MyLoansView.vue'),meta:{title:'Sách của tôi',role:'user'} },
  { path:'/admin/users',name:'admin-users',component:()=>import('@/views/users/ReaderListView.vue'),meta:{title:'Quản lý bạn đọc',role:'admin'} },
  { path:'/admin/users/new',name:'admin-users-new',component:()=>import('@/views/users/ReaderCreateView.vue'),meta:{title:'Thêm bạn đọc',role:'admin'} },
  { path:'/admin/users/:id/edit',name:'admin-users-edit',component:()=>import('@/views/users/ReaderEditView.vue'),meta:{title:'Sửa bạn đọc',role:'admin'} },
  {
    path: '/register',
    name: 'register',
    component: () => import('@/views/auth/RegisterView.vue'),
    meta: { title: 'Đăng ký bạn đọc', public: true },
  },
  {
    path: '/activate',
    name: 'activate',
    component: () => import('@/views/auth/ActivateView.vue'),
    meta: { title: 'Kích hoạt tài khoản', public: true },
  },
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
