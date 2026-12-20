Phần A trước đó mới có login/registration, thiếu quản lý bạn đọc, quên/reset mật khẩu và hồ sơ. PR bổ sung No1 T4, No8, No9, No16; giữ No14/15, khung PHP/Vue/PDO/session và đường dẫn B/C.

- Admin tìm kiếm/lọc/phân trang, thêm bạn đọc qua 3 bước, khóa/mở, xóa có kiểm tra lịch sử, xử lý reset qua SMTP trong transaction.
- User gửi yêu cầu quên password, sửa hồ sơ chính mình, đổi password với verify mật khẩu cũ; header/menu được nối đầy đủ.
- Thêm synchronizer CSRF token, client tự gửi cho API ghi dữ liệu. categories.php chỉ thêm CSRF, không viết lại nghiệp vụ B.
- Migration tương thích ngược: users.auth_version; chạy `php database/migrate-member-a.php` trước API mới. Thu hồi phiên cũ sau password reset/change/khóa.
- Batch NC CLI dry-run mặc định, apply chỉ khi chỉ định; chưa cài tác vụ xóa định kỳ.

Validation: 65 API phần A + 36 auth + 57 registration + 8 store + 5 registration SSR + 14 router/SSR = 185 ca tự động PASS. PHP lint, migration chạy lại, production build Node26/Vue3.5 và diff --check đạt. Kiểm thử dùng DB A riêng/Mailpit, tự dọn fixture, không reset dữ liệu nhóm.

**PR nháp / PARTIAL**: chưa nghiệm thu browser/mobile/F5/Back/console, SMTP Internet/TLS thật, runtime PHP8.6 (VC runtime không phù hợp). Mailpit không phải email đã tới Gmail. No10 của B và history/books của C còn phụ thuộc riêng; không merge trước review/kiểm thử còn thiếu.

Hướng dẫn đầy đủ và từng ca: docs/member-a/implementation-report.md, test-report.md, windows-setup.md, handover.md. Reviewer theo quy ước: B review A. Không thay schema/seed B/C ngoài cột phiên bản của users; không commit config local/credential/runtime.
