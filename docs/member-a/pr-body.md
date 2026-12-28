## T5 phần A — tích hợp `Dev` và hoàn thiện luồng tài khoản

Nhánh: `feat/a-t5-home-integration`
Base: `Dev`
Merge commit: `160357f810766df3b32b73388bec3e7c4f59fd01`
T5 code/test commit: `9dda71925fcd6fc301258584664f9ad70170ffe5`

### Đã làm

- Ghép `origin/Dev` đúng chiều và xử lý ba conflict ở `readers.php`, `ReaderFields.vue`, `ReaderListView.vue`.
- Hoàn thiện/kiểm tra No1, No8, No9, No14, No15, No16 và Batch.
- Nối link No10 tới `/admin/users/:id/edit`; password/avatar No10 để trống thì giữ nguyên.
- Giữ thay đổi B/No17 trên Dev; thêm endpoint OPAC chỉ đọc công khai cho guest.
- Đồng bộ validate PHP/Vue: password 8–32 ký tự, có chữ và số; giữ đúng tám thông báo No16.
- Batch mặc định dry-run, kiểm tra tuổi tài khoản/lịch sử mượn trước DELETE, ghi log và error log.
- Bổ sung ca No9/No10/No16/Forgot/Batch và test JavaScript cho No16.

### Bằng chứng

- API: member-a `92 PASS`, auth `37 PASS`, registration `58 PASS`.
- PHP lint: `40/40 PASS`.
- Frontend: build PASS; store/router/SSR/validation PASS.
- Batch `13 PASS`, error logging `PASS`, OPAC guest/detail/filter `PASS`.
- Browser Chromium: `/login` và `/books` ở 1366/768/390, filter và detail modal đạt, không page error/console error.
- Chi tiết: [t5-integration-report.md](t5-integration-report.md), [test-report.md](test-report.md), [git-integration-report.md](git-integration-report.md).

### Phụ thuộc / trạng thái

`origin/Dev` chưa có No18/Dashboard của `origin/feat/t5-my-loans-dashboard` (`50c6f03`). Sáu assertion C trong `t5-review.php` vẫn fail trên bản Dev nền; không kéo nguyên nhánh C vào PR A và không tạo route giả. PR/Issue chưa được cập nhật trên GitHub, chưa push, chưa approve hoặc merge.
