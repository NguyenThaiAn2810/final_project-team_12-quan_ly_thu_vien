// Nhánh route của C — phạm vi mốc T2 (No13: Lịch sử mượn)
export const loanRoutes = [
  {
    path: '/admin/history',
    name: 'admin-history',
    component: () => import('@/views/loans/LoanHistoryView.vue'),
    meta: { title: 'Lịch sử mượn', role: 'admin' },
  },
];
