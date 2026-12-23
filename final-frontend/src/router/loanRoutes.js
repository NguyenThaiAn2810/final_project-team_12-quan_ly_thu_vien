// Nhánh route của C — phạm vi mốc T2 (No13: Lịch sử mượn)
export const loanRoutes = [
  {
    path: '/admin/history',
    name: 'admin-history',
    component: () => import('@/views/loans/LoanHistoryView.vue'),
    meta: { title: 'Lịch sử mượn', role: 'admin' },
  },
  { path: '/admin/loans', name: 'admin-loans', component: () => import('@/views/loans/LoanLedgerView.vue'), meta: { title: 'Sổ cái mượn trả', role: 'admin' } },
  { path: '/admin/loans/borrow', name: 'admin-loans-borrow', component: () => import('@/views/loans/LoanBorrowView.vue'), meta: { title: 'Lập phiếu mượn', role: 'admin' } },
];
