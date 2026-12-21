# Bàn giao A cho B/C

## Hồi quy sau hợp nhất main mới

Main `7761dfd2202604094bcb8c72ed14af6477dba08b` đã được merge giữ lịch sử vào nhánh thử; commit merge `3b501c4f316b0869ca576a28e7b36ffb28113d7a`. Backup A `4c591797aa6f1a0759768f727e2ba8a49655e52c` còn nguyên. Cả main mới và A cũ đều là ancestor. Đã xử lý 19 conflict sau đối chiếu từng file; không merge nhánh B mới. Chi tiết từng file, nguyên nhân và khác biệt B: [git-integration-report.md](git-integration-report.md).

Đã chạy lại đầy đủ: API158 ca trên mỗi runtime (Apache/PHP8.1 và PHP8.6, không cộng trùng), lint30 file mỗi runtime, unit/SSR27, E2E23 trên Edge với No2–No3, batch9, logging1 trên hai PHP, build Vue, migration hai lần và kiểm tra Git/HTTP. Scheduler có hai lần false failure trước khi sửa poller: `LastTaskResult=267009` (0x41301, đang chạy) trong khi State đã Ready. Script mới chờ lượt chạy mới và exit code cuối, ghi kết quả FAIL khi lỗi thay vì để lại JSON PASS cũ, luôn dừng/gỡ task fixture. Sau sửa, ba lần liên tiếp PASS/LastTaskResult0; task đã được gỡ. Không cộng các lần chạy lại vào tổng224.

App Password cũ đã bị chia sẻ theo thông tin người dùng: **không tái sử dụng trong đợt này**. Kết quả curl67/TLS0 là bằng chứng lịch sử, không phải một lượt AUTH mới. Hiện chờ chủ tài khoản thu hồi mật khẩu cũ, nhập App Password mới tại máy và xác nhận. Chưa gửi email Internet bằng credential cũ; chưa xác nhận inbox activation/reset. BLOCK06 tiếp tục BLOCKED.

`dtai168` được người dùng xác định là B và GitHub API xác minh là tác giả commit B `833e5c3`; quy ước B review A có trong assigne_list.md/CONVENTIONS.md. Chưa yêu cầu review và giữ Draft vì SMTP thật chưa hoàn tất. No10/13/18 chưa có; đây là BLOCK09 tích hợp toàn nhóm riêng. GitHub mergeability sau push được ghi ở cuối báo cáo khi xác minh xong.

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
5. Browser/mobile/console/F5/Back và PHP đã chạy lại đạt sau merge; SMTP thật còn chờ credential mới và xác nhận inbox. Không coi PR nháp là COMPLETE.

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

Task Scheduler fixture đã chạy và gỡ; không để lại task định kỳ. Chỉ bật --apply định kỳ sau khi có quyết định của nhóm và đủ nghiệm thu BB; dry-run sẵn có.

## Phối hợp B sau khi main được dựng lại

Không lấy nguyên controller categories từ B để ghi đè: nó trùng code A hiện có ngoại trừ thiếu `auth_require_csrf()` cho non-GET. Giữ guard đó; client dùng services/api.js sẽ tự lấy token cùng cookie. Ba file model/view giống hệt, không có khác biệt nghiệp vụ cần quyết định. B cần mở PR riêng trên main mới; C review B theo quy ước. No10 dùng lại ReaderFields và validation reader, không đổi field/schema hoặc dùng id client cho Hồ sơ. No13/18 gọi auth guard theo role và migration auth_version trước khi tích hợp.

## X?c minh GitHub sau push

GitHub API x?c nh?n PR #1 t?i commit m?/b?ng ch?ng `00abcabf32add7a66fd83149432756d022af08aa`: **mergeable=true, mergeable_state=clean, draft=true**; base main gi? `7761dfd2202604094bcb8c72ed14af6477dba08b`. Nh?nh A ???c fast-forward t? nh?nh th? r?i push b?nh th??ng. Main/B kh?ng thay ??i. B `dtai168` ?? x?c minh, ch?a y?u c?u review v? BLOCK06 ch?a ho?n t?t. C?c c?p nh?t b?o c?o sau snapshot n?y kh?ng thay m? s?n ph?m ho?c test ?? ki?m ch?ng. Backup local gi? nguy?n; kh?ng force push, approve ho?c merge main.
