# Bàn giao A cho B/C

## Cập nhật nghiệm thu blocker

Xem [acceptance-report.md](acceptance-report.md): 23 E2E Edge/Playwright, Apache production, PHP8.6.1 chính thức app-local và Scheduler fixture đã đạt. Tổng 224 PASS/0 FAIL/2 BLOCKED. PR #1 tiếp tục Draft vì Gmail AUTH curl67, chưa chứng minh thư tới inbox thật; B/C chưa có No10/13/18 là phụ thuộc toàn nhóm riêng. Không tạo PR mới hoặc tự merge.

DB/mailer nghiệm thu dùng `LIBRARY_DB_CONFIG` và `LIBRARY_MAIL_CONFIG` trỏ `.runtime/acceptance/*`, không ghi đè db.local.php/mail.local.php đang dùng. Production code mặc định vẫn đọc các file local cũ. Apache fixture chỉ nghe 127.0.0.1:8080, PHP8.6 HTTP8086; scripts/member-a/start-acceptance.ps1 khởi động môi trường này.

Security review đợt này: CORS cho phép origin trùng scheme/Host của chính server để production cùng origin chạy được; vẫn từ chối origin khác ngoài allowlist. CSRF/session/IDOR được giữ. Thêm trap Tab/Escape/khôi phục focus modal, khóa advisory DB cho batch và sanitize exception logs. Bỏ curl_close deprecated để tương thích PHP8.6.

Reset vẫn theo đặc tả No8: mật khẩu ngẫu nhiên qua email, chỉ hash trong DB. Liên kết reset một lần an toàn hơn cho triển khai thực tế nhưng chưa được nhóm cho phép thay luồng đặc tả; không tự đổi kiến trúc trong đợt nghiệm thu. Hạn chế rate limit theo session được ghi rõ, không tuyên bố chống abuse theo IP.

Nhánh `feat/a-login-home`, base tích hợp `main`, commit gốc đợt toàn bộ A `48593b4`. Review chéo: B review A. Không tự merge.

## Thứ tự tích hợp

1. Bảo toàn config/local changes; fetch nhánh A, review PR nháp.
2. Backup DB theo quy trình nhóm, dùng db.local.php của máy mình; chạy `php database/migrate-member-a.php` trước khi chạy API mới. Không import lại seed vào DB đang có dữ liệu.
3. Dùng services/api.js mới để tự gửi cookie và CSRF token. Client tự viết cần GET auth.php?action=csrf bằng cùng cookie jar rồi gửi X-CSRF-Token cho request ghi dữ liệu.
4. Test Admin → thể loại → validate/create/delete; User bị chặn. Test quản lý bạn đọc, quên/reset mail, profile, đổi mật khẩu và phiên cũ bị từ chối.
5. SMTP thật, browser/mobile/console/F5/Back và PHP đúng runtime vẫn cần nghiệm thu; không coi PR nháp là COMPLETE.

## Contract API

Tất cả prefix `/app/controller/`, chuẩn success/code/message/data/errors. Không có JWT/localStorage auth, role không nhận từ client.

| API | Quyền | Method/action |
|---|---|---|
| auth.php?action=csrf | Public | GET → data.csrf_token, gắn cookie guest nếu cần |
| auth.php?action=login/me/logout | Public/Auth | POST login, GET me, POST logout |
| auth.php?action=register_validate/register | Public | POST JSON hoặc multipart, avatar tùy chọn |
| auth.php?action=activate | Public | POST JSON token |
| auth.php?action=forgot_password | Public | POST email, luôn thông báo chung cho email có/không có; tối đa5/10phút theo session |
| readers.php | Admin | GET q,type,status,reset_requested=1,page,per_page=10/20; danh sách id giảm dần |
| readers.php?action=validate/create | Admin | POST multipart name,email,type,user_code,password,description,avatar bắt buộc |
| readers.php?action=lock/unlock/reset_password | Admin | POST JSON id; kiểm tra trạng thái/cờ trước update |
| readers.php?id=... | Admin | DELETE, chặn mọi lịch sử mượn; avatar xóa sau DB |
| profile.php | User | GET hồ sơ chính mình; POST multipart name + avatar tùy chọn, bỏ qua id/email/type/status từ client |
| profile.php?action=change_password | User | POST current_password,password,password_confirmation |

403 sai quyền; 401 không có/phiên bị thu hồi; 422 validate; 409 trạng thái đã đổi/lịch sử/đã reset; 429 rate; 503 gửi SMTP lỗi (rollback). Riêng 403 có errors.csrf là lỗi xác nhận request, Vue không chuyển sang login như lỗi role.

## B tái sử dụng No9 cho No10

`src/components/ReaderFields.vue` nhận `form`, `errors`, phát event avatar; trường snake_case khớp DB. `common/reader.php::validate_reader()` kiểm tra trường thêm mới; B cần điều chỉnh policy optional password/avatar khi sửa, không dùng nguyên điều kiện bắt buộc của thêm mới. `store_reader_avatar`, `validate_registration_avatar`, `delete_registration_avatar` dùng chung cho upload/cleanup. Trường description bắt buộc khi thêm, tối đa1000; mã ASCII tối đa10.

No10 chưa có backend/view/route ở remote B; UI A hiển thị Sửa · Chờ tích hợp. Không viết endpoint sửa user dưới quyền Admin để tránh trùng phần B. Khi B ghép route thì nối nút Sửa sang route chính thức.

## C tích hợp

`require_admin()`/`require_user()` xác minh DB mỗi request; gọi `auth_require_csrf()` sau kiểm tra quyền trước thao tác ghi. Không vô hiệu hóa guard để demo. Users.id/type/user_code/status được giữ đúng schema; bổ sung auth_version không làm thay FK.

Giữ `/admin/history` cho C; ledger_history.php và nghiệp vụ view vẫn chưa có. Tra cứu sách thuộc B, sách của tôi và tổng quan thuộc C. Không tạo số liệu giả hoặc link mới tới trang chưa triển khai.

## Dữ liệu và runtime

Không commit db.local.php, mail.local.php, .runtime, node_modules, dist, avatar upload và log. Không copy credential của máy này sang máy khác. Mailpit chỉ loopback:8025; thư không đi Gmail nếu SMTP cấu hình vẫn local. Config B cũ tại .runtime/db.local.before-a.php được giữ nguyên, không mất dữ liệu B.

Migration auth_version khiến phiên User cũ cần login lại; reset/đổi password và khóa/mở tài khoản tăng phiên bản. Hồ sơ chỉ nhận id từ session. Mật khẩu mới áp dụng policy mạnh theo yêu cầu người dùng; seed login giữ tương thích.

Task Scheduler batch chưa được cài. Chỉ bật --apply định kỳ sau khi có quyết định của nhóm và đủ nghiệm thu BB; dry-run sẵn có.
