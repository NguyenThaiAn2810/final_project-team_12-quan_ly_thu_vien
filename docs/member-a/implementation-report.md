# Báo cáo triển khai toàn bộ phần A — Team 12

## Hồi quy sau hợp nhất main mới

Main `7761dfd2202604094bcb8c72ed14af6477dba08b` đã được merge giữ lịch sử vào nhánh thử; commit merge `3b501c4f316b0869ca576a28e7b36ffb28113d7a`. Backup A `4c591797aa6f1a0759768f727e2ba8a49655e52c` còn nguyên. Cả main mới và A cũ đều là ancestor. Đã xử lý 19 conflict sau đối chiếu từng file; không merge nhánh B mới. Chi tiết từng file, nguyên nhân và khác biệt B: [git-integration-report.md](git-integration-report.md).

Đã chạy lại đầy đủ: API158 ca trên mỗi runtime (Apache/PHP8.1 và PHP8.6, không cộng trùng), lint30 file mỗi runtime, unit/SSR27, E2E23 trên Edge với No2–No3, batch9, logging1 trên hai PHP, build Vue, migration hai lần và kiểm tra Git/HTTP. Scheduler có hai lần false failure trước khi sửa poller: `LastTaskResult=267009` (0x41301, đang chạy) trong khi State đã Ready. Script mới chờ lượt chạy mới và exit code cuối, ghi kết quả FAIL khi lỗi thay vì để lại JSON PASS cũ, luôn dừng/gỡ task fixture. Sau sửa, ba lần liên tiếp PASS/LastTaskResult0; task đã được gỡ. Không cộng các lần chạy lại vào tổng224.

App Password cũ đã bị chia sẻ theo thông tin người dùng: **không tái sử dụng trong đợt này**. Kết quả curl67/TLS0 là bằng chứng lịch sử, không phải một lượt AUTH mới. Hiện chờ chủ tài khoản thu hồi mật khẩu cũ, nhập App Password mới tại máy và xác nhận. Chưa gửi email Internet bằng credential cũ; chưa xác nhận inbox activation/reset. BLOCK06 tiếp tục BLOCKED.

`dtai168` được người dùng xác định là B và GitHub API xác minh là tác giả commit B `833e5c3`; quy ước B review A có trong assigne_list.md/CONVENTIONS.md. Chưa yêu cầu review và giữ Draft vì SMTP thật chưa hoàn tất. No10/13/18 chưa có; đây là BLOCK09 tích hợp toàn nhóm riêng. GitHub mergeability sau push được ghi ở cuối báo cáo khi xác minh xong.

Kết luận cập nhật **PARTIAL**: đã nghiệm thu Edge/Playwright, Apache, PHP 8.6.1 và Scheduler fixture. SMTP Gmail kết nối STARTTLS/xác minh chứng chỉ đạt nhưng xác thực bị từ chối (curl67), chưa có thư tới inbox để xác nhận. Tích hợp B/C vẫn PARTIAL; không dùng phụ thuộc B/C để chặn các chức năng A độc lập.

Đợt xử lý blocker bắt đầu từ `f43c3fae01395e0e9d22fd162038a80d77784af1`, tiếp tục PR #1. [Báo cáo nghiệm thu mới nhất](acceptance-report.md) là nguồn trạng thái hiện tại; các số liệu T2/T4 trước đây được giữ làm lịch sử. Tổng hiện tại: **224 PASS, 0 FAIL, 2 BLOCKED** theo cách đếm trong test-report.md.

## Git và nguồn yêu cầu (lịch sử các đợt trước; trạng thái mới ở đầu báo cáo)

- Repository `NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien`; tích hợp chính thức `main` theo remote default branch và quy ước nhóm.
- Commit gốc của đợt này: `48593b47781a683ae1e786ee4635e3ebd4cd7218`; nhánh làm việc tiếp tục `feat/a-login-home`.
- Fetch toàn bộ remote: main và feat/b ở `f302789`; nhánh A ở `48593b4` trước thay đổi. Không có thay đổi local chưa commit khi bắt đầu.
- GitHub API xác nhận chưa có PR mở của nhánh A tại thời điểm kiểm tra. Không tự merge.
- Nguồn nghiệp vụ: `assigne_list.md`, `No4_quan_ly_thu_vien.md` và bản HTML; mã/SQL/quy ước hiện có. Không gán No10 của B, No13/18 của C cho A.

## Bảng phạm vi đã xác minh trước triển khai

| Mã | Yêu cầu | Chủ sở hữu | File chính | Ban đầu | Đã bổ sung / nghiệm thu |
|---|---|---|---|---|---|
| No1 T2 | Login gộp, home, logout, session/role | A | common/auth.php, model/auth.php, controller/auth.php, auth views/store/router | Đã có | CSRF và thu hồi phiên; auth regression 36 PASS |
| No1 T4 | Quên mật khẩu | A | auth.php, ReaderModel, ForgotPasswordView | Thiếu | Cờ yêu cầu, phản hồi không phân biệt email, 5 lần/10 phút; admin mới gửi mail reset |
| No8 | Tìm kiếm/phân trang/lọc bạn đọc; khóa/mở/xóa/reset | A | readers.php, model/reader.php, ReaderListView | Thiếu | Đã triển khai; không xóa bạn đọc đang mượn hoặc có lịch sử |
| No9 | Thủ thư thêm bạn đọc, 3 bước | A | common/reader.php, ReaderFields, ReaderCreateView | Thiếu | Họ tên/type/mã/email/password/mô tả/avatar; kích hoạt ngay; không gửi mail kích hoạt |
| No14 | User đăng ký, 3 bước và email | A | RegistrationModel/RegisterView | Đã có | Giữ quy tắc mật khẩu mạnh theo yêu cầu người dùng; CSRF; 57 ca registration PASS |
| No15 | Kích hoạt dùng một lần/24h | A | auth.php/ActivateView | Đã có | Giữ nguyên xác nhận bằng POST; token hết hạn/dùng lại bị từ chối |
| No16 | Hồ sơ chính mình và đổi password | A | profile.php, ProfileView, ReaderModel | Thiếu | Bỏ qua ID/email/type/role từ client; đổi tên/ảnh; verify current password; rotate session/revoke phiên khác |
| Batch NC | Dọn user chưa kích hoạt quá 24h | A (tùy chọn) | batch/delete_inactive_users.php | Thiếu | CLI, dry-run mặc định; --apply/--id; test chỉ xóa fixture; chưa cài lịch tự động |
| No10 | Admin sửa bạn đọc | B | ReaderFields/common validate để B tái dùng | Chưa có | Không viết nghiệp vụ thay B; UI ghi chờ tích hợp, không tạo link hỏng |
| No2/3 | Quản lý thể loại | B | categories.php/catalogRoutes | Đã có | Chỉ thêm kiểm tra CSRF; regression validate/create/delete thật đạt |
| No13/18, thống kê | Lịch sử, sách của tôi, tổng quan | C | loanRoutes/LoanHistoryView | Khung, thiếu API | Giữ route; không viết nghiệp vụ thay C |

## Kiến trúc và xử lý chính

Giữ PHP thuần Model–Controller/PDO/session và Vue Composition API/Router/Vite/CSS chung. Không thêm framework, Composer, state library hoặc SQL reset dữ liệu.

`ReaderModel` tập trung tìm kiếm, tạo, khóa/mở, xóa có kiểm tra lịch sử, cờ reset và gửi mail trong transaction, hồ sơ và password. Validation dùng lại registration/avatar; No9 có thêm type, mã ASCII 1–10 ký tự, mô tả tối đa 1000 và avatar bắt buộc. `ReaderFields.vue` là form trường dùng chung cho B tái sử dụng ở No10.

Reset mật khẩu tạo chuỗi ngẫu nhiên 10 ký tự có chữ hoa/thường/số/ký tự đặc biệt bằng random_int, password_hash vào DB, chỉ gửi plaintext qua email theo đặc tả. Không trả password qua API, không ghi log/tài liệu. SMTP lỗi rollback hash và cờ. User không có quyền reset qua readers API.

Mọi API có quyền kiểm tra backend: readers chỉ Admin; profile chỉ User và id từ session. Tên/ảnh header cập nhật qua auth store sau sửa hồ sơ. Vue template escape dữ liệu; không v-html cho dữ liệu người dùng. Prepared statements cho input và filter; bind integer cho LIMIT/OFFSET.

CSRF synchronizer token theo PHP session: client lấy `GET auth.php?action=csrf` rồi gửi header `X-CSRF-Token` khi ghi. Vue tự lấy và chia sẻ Promise cho request đồng thời. Token không lưu localStorage; lỗi CSRF 403 không bị nhầm với sai role. CORS allowlist và SameSite giữ nguyên.

## Thay đổi DB

Thêm **một cột** `users.auth_version INT UNSIGNED NOT NULL DEFAULT 1`. Lý do: khi đổi/reset mật khẩu hoặc khóa/mở tài khoản, phiên cũ phải mất quyền kể cả người dùng chưa gửi request trong lúc bị khóa. Session chỉ giữ số phiên bản (không password/hash); mỗi request so với DB.

- Migration CLI `database/migrate-member-a.php`: kiểm tra cột tồn tại trước ALTER; chạy lại không thay dữ liệu. Schema cho máy mới có cột này.
- Đã chạy migration thành công và chạy lại để kiểm tra idempotence trên DB test A đang cấu hình.
- Không thay đổi seed, bảng B/C, FK hoặc database khác. Dữ liệu tài khoản đã có được giữ nguyên.
- Những phiên User trước nâng cấp cần đăng nhập lại. Đây là thay đổi dự kiến; Admin không bị đổi cấu trúc tài khoản.

## Môi trường thực tế

Windows 10 Pro 22H2 (10.0.19045), PowerShell 5.1. XAMPP PHP 8.1.25 với PDO/pdo_mysql/mbstring/session/json/openssl/fileinfo/curl. Apache CLI 2.4.58 có sẵn, cấu hình trỏ cùng XAMPP PHP; ở đợt đầu dùng PHP built-in cổng8000; nghiệm thu hiện tại chạy HTTP Apache8080 và PHP8.6 HTTP8086. Composer không có và dự án không cần Composer.

MariaDB 10.4.32 instance riêng loopback:3307, datadir .runtime/mysql; DB test A tiền tố quan_ly_thu_vien_test_a_. Không dùng dữ liệu XAMPP chính. Node hệ thống 24.19.0; build/test dùng portable Node 26.14.0; Vue 3.5.47/Vite 6.4.6. PHP và npm không được thêm tùy tiện vào PATH hệ thống.

PHP 8.6 đã đối chiếu [nguồn chính thức](https://www.php.net/downloads.php?os=windows). Archive PHP8.6.1 x64 NTS khớp SHA256 chính thức. Đã dùng DLL VC14.52 x64 trích từ gói có chữ ký Microsoft, chỉ đặt app-local trong .runtime/php86; hệ thống vẫn VC14.40. PHP8.6.1 CLI/built-in HTTP8086 chạy đủ API và lint. Apache XAMPP sử dụng PHP8.1.25 TS (`apache2handler`) và đã kiểm thử production Vue/API trên HTTP8080; không nạp NTS làm Apache module. Chi tiết chữ ký/hash trong evidence/runtime-provenance.json.

URLs: http://localhost:5173/login, /register, /forgot-password, /admin/users, /admin/users/new, /user/profile. Mailpit http://127.0.0.1:8025 chỉ để thử email local; không gửi tới hộp thư Internet.

## File mới/sửa trong đợt này

Mới: database/migrate-member-a.php; final-api/app/common/reader.php; controller/readers.php, profile.php; model/reader.php; batch/delete_inactive_users.php; frontend/components/ReaderFields.vue; views/users/ReaderListView.vue, ReaderCreateView.vue; views/auth/ForgotPasswordView.vue, ProfileView.vue; router/guard.js; tests/csrf.php, member-a-api.php, member-a-ui.mjs; docs/member-a/*.

Sửa: database/schema.sql; common/auth.php, mail.php; model/auth.php; controller/auth.php, categories.php (CSRF duy nhất); frontend services/api.js, router/index.js/authRoutes.js, AppHeader, Login/AdminHome/UserHome; tests/auth-api.php, registration-api.php, auth-store.mjs; README và tài liệu bàn giao/quy ước liên quan.

Không thay B model/category.php, catalogRoutes, C loanRoutes hoặc view lịch sử. File config local, avatar, runtime, log, DB, node_modules/dist không commit.

## Trạng thái còn lại

- Browser/console/mobile/Back-F5: PASS — 23 ca Edge headless/Playwright qua Apache production, có screenshot fixture.
- SMTP thật: BLOCKED — cấu hình Gmail có đủ trường, STARTTLS/chứng chỉ đạt; AUTH bị từ chối curl67. Cần chủ tài khoản sửa App Password rồi xác nhận hai email tới inbox thật và luồng kích hoạt/reset. Chưa thể đánh dấu COMPLETE hoặc Ready for review.
- PHP8.6: PASS — runtime portable chính thức đã xác minh, chạy toàn bộ 158 API assertion và lint; 27 unit/SSR chung đạt.
- No10 B, No13/18 C: phụ thuộc chưa có trên remote; giữ interface/route. Đây là hạn chế tích hợp toàn nhóm, không phải thiếu nghiệp vụ A độc lập.
- Scheduler: PASS trên fixture — tạo/chạy task quyền Limited, kết quả0, xóa đúng một ID fixture, kiểm tra gỡ task. Không để lại lịch xóa dữ liệu thật.

Chi tiết từng kiểm thử: [test-report.md](test-report.md). Chạy lại: [windows-setup.md](windows-setup.md). Contract tích hợp: [handover.md](handover.md).

## X?c minh GitHub sau push

GitHub API x?c nh?n PR #1 t?i commit m?/b?ng ch?ng `00abcabf32add7a66fd83149432756d022af08aa`: **mergeable=true, mergeable_state=clean, draft=true**; base main gi? `7761dfd2202604094bcb8c72ed14af6477dba08b`. Nh?nh A ???c fast-forward t? nh?nh th? r?i push b?nh th??ng. Main/B kh?ng thay ??i. B `dtai168` ?? x?c minh, ch?a y?u c?u review v? BLOCK06 ch?a ho?n t?t. C?c c?p nh?t b?o c?o sau snapshot n?y kh?ng thay m? s?n ph?m ho?c test ?? ki?m ch?ng. Backup local gi? nguy?n; kh?ng force push, approve ho?c merge main.
