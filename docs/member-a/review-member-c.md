# Review phụ thuộc C — sau merge T5 A

Ngày 28/12/2026 · kiểm tra trên `feat/a-t5-home-integration` sau merge `160357f810766df3b32b73388bec3e7c4f59fd01`.

## Kết luận

Không tích hợp nguyên nhánh `origin/feat/t5-my-loans-dashboard` (`50c6f03`) vào PR A. Nhánh `origin/Dev` hiện chưa có `my_loans.php`/`dashboard.php` và chưa có route `/user/my-loans`; tạo route giả sẽ làm hỏng contract và điều hướng.

## Bằng chứng review

- `tests/acceptance/t5-review.php`: phần A (`A-reset-race`, `A-roles`, `A-batch-http`) PASS.
- Các ca lưu thông nền C chạy được: cuốn cuối, hết sách, rollback FK, ngày giáo viên/sinh viên, ownership, renew/return, giới hạn, history.
- Sáu ca vẫn FAIL trên bản Dev hiện tại: duplicate borrow, overdue borrow và bốn nhóm `overdue_group`. Đây là phần chưa ghép từ C, không phải lý do để sửa source A hoặc nới quyền API.
- No18/Dashboard chưa có trong Dev; trạng thái là BLOCKED chờ PR C riêng và review chéo.

## Hợp đồng cần giữ khi C mở PR

1. `require_user()`/`require_admin()` và CSRF của API hiện tại không được bỏ.
2. No18 phải lọc theo user từ session, không nhận `user_id` để đọc dữ liệu người khác.
3. Dashboard phải dùng route/API thật, không nối menu trước khi component và endpoint tồn tại.
4. Khi ghép C, chạy lại luồng mượn → gia hạn → trả → lịch sử cùng các ca cạnh tranh và quá hạn trên DB acceptance riêng.
