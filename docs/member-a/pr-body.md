Phần A gồm login/logout/role/session, đăng ký/kích hoạt, No8 quản lý bạn đọc, No9 thêm bạn đọc, quên/reset mật khẩu và No16 hồ sơ. Giữ PHP thuần/PDO/session và Vue3/Vite; không viết nghiệp vụ No10 của B hoặc No13/18 của C.

## Nghiệm thu cập nhật

- **224 PASS / 0 FAIL / 2 BLOCKED**: 185 assertion cũ chạy lại, 23 E2E Edge/Playwright, 9 batch, 1 TaskScheduler, 1 log-sanitization và 5 kiểm tra bổ sung. API lặp trên hai runtime chỉ tính một lần.
- Apache2.4.58/PHP8.1.25 TS `apache2handler` phục vụ Vue production và API thật qua loopback8080; DB/SMTP fixture riêng, không sửa cấu hình hoặc dữ liệu đang phát triển.
- PHP8.6.1 x64 NTS chính thức, hash archive khớp; signed VC14.52 app-local, hệ thống giữ14.40. Toàn bộ158 API assertion/lint chạy trên8.6 HTTP và Apache8.1; unit/SSR27 ca đạt.
- E2E: login/logout/role/session, reload/Back/Forward, No8 search/filter/paging/modal, No9 ba bước/submit lặp, registration/email activation, profile/avatar/header/password/session revoke, desktop/tablet/mobile/keyboard focus, console/network và hồi quy No2–No3 qua UI.
- Scheduler Limited tạo/chạy trên đúng ID fixture, LastTaskResult0 rồi gỡ ngay. Batch có DB advisory lock, idempotence và bảo vệ lịch sử.

## Thay đổi cần review

- Migration `users.auth_version`: chạy `php database/migrate-member-a.php` trước bản mới; không reset seed hoặc dữ liệu.
- CSRF tự gửi qua services/api.js, backend kiểm tra quyền; categories.php chỉ bổ sung CSRF. CORS hỗ trợ cùng-origin Apache, vẫn chặn origin ngoài allowlist.
- Đợt nghiệm thu bổ sung quản lý focus modal, sanitize exception logs/ignore arguments, bỏ curl_close deprecated và config override qua biến môi trường server để cô lập test.
- Script/tests trong scripts/member-a và tests/acceptance; screenshots chỉ có dữ liệu giả, password đã che. Không trace/cookie/token/credential trong Git.

## Điều kiện còn thiếu — giữ PR Draft

**BLOCK06**: Gmail STARTTLS/certificate verification đạt, nhưng AUTH bị từ chối curl67. Chưa gửi/nhận thành công activation/reset tại inbox thật. Chủ tài khoản cần sửa App Password, sau đó xác nhận hai thư và luồng nghiệp vụ. Không đánh dấu Ready for review trước nghiệm thu email bắt buộc.

**BLOCK09**: remote chưa có No10/No13/No18. Đây là phụ thuộc tích hợp toàn nhóm, được tách khỏi nghiệm thu chức năng A độc lập; không tự viết thay B/C.

Phần A độc lập **PARTIAL do SMTP**; tích hợp toàn nhóm **PARTIAL**. Không tự merge. Reviewer theo quy ước: B review A khi đủ điều kiện và có GitHub handle chính thức.

Chi tiết và lệnh chạy lại: docs/member-a/acceptance-report.md, test-report.md, windows-setup.md, implementation-report.md và handover.md. Evidence runtime/screenshot: docs/member-a/evidence/.
