# Báo cáo triển khai toàn bộ phần A — Team 12

Kết luận **PARTIAL**: mã nghiệp vụ A đã triển khai và các bộ kiểm thử tự động hiện có đạt. Chưa đủ điều kiện COMPLETE vì chưa có bằng chứng tương tác browser, SMTP Internet/TLS thật và runtime PHP 8.6. Không đồng nhất SMTP Mailpit với thư đã tới Gmail.

## Git và nguồn yêu cầu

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

Windows 10 Pro 22H2 (10.0.19045), PowerShell 5.1. XAMPP PHP 8.1.25 với PDO/pdo_mysql/mbstring/session/json/openssl/fileinfo/curl. Apache CLI 2.4.58 có sẵn, cấu hình trỏ cùng XAMPP PHP; không chạy test HTTP bằng Apache, dùng PHP built-in server cổng 8000. Composer không có và dự án không cần Composer.

MariaDB 10.4.32 instance riêng loopback:3307, datadir .runtime/mysql; DB test A tiền tố quan_ly_thu_vien_test_a_. Không dùng dữ liệu XAMPP chính. Node hệ thống 24.19.0; build/test dùng portable Node 26.14.0; Vue 3.5.47/Vite 6.4.6. PHP và npm không được thêm tùy tiện vào PATH hệ thống.

PHP 8.6 đã được đối chiếu [trang phát hành chính thức](https://www.php.net/releases/8.6/en.php), không kết luận phiên bản này không tồn tại. Bản portable 8.6.1 tải trước đó chưa chạy được vì VC runtime 14.40 thay vì build cần 14.52; không tự nâng runtime hệ thống. [Node 26.14.0 chính thức](https://nodejs.org/en/download/archive/v26.14.0) chạy/build được trên máy này.

URLs: http://localhost:5173/login, /register, /forgot-password, /admin/users, /admin/users/new, /user/profile. Mailpit http://127.0.0.1:8025 chỉ để thử email local; không gửi tới hộp thư Internet.

## File mới/sửa trong đợt này

Mới: database/migrate-member-a.php; final-api/app/common/reader.php; controller/readers.php, profile.php; model/reader.php; batch/delete_inactive_users.php; frontend/components/ReaderFields.vue; views/users/ReaderListView.vue, ReaderCreateView.vue; views/auth/ForgotPasswordView.vue, ProfileView.vue; router/guard.js; tests/csrf.php, member-a-api.php, member-a-ui.mjs; docs/member-a/*.

Sửa: database/schema.sql; common/auth.php, mail.php; model/auth.php; controller/auth.php, categories.php (CSRF duy nhất); frontend services/api.js, router/index.js/authRoutes.js, AppHeader, Login/AdminHome/UserHome; tests/auth-api.php, registration-api.php, auth-store.mjs; README và tài liệu bàn giao/quy ước liên quan.

Không thay B model/category.php, catalogRoutes, C loanRoutes hoặc view lịch sử. File config local, avatar, runtime, log, DB, node_modules/dist không commit.

## Trạng thái còn lại

- Browser/console/mobile/Back-F5: BLOCKED, công cụ không có browser và native pipe không tồn tại. Memory router/SSR đạt nhưng không thay bằng chứng browser.
- SMTP Internet/TLS: BLOCKED do thiếu cấu hình SMTP thật; local transport Mailpit đã kiểm thử thành công và rollback khi fail.
- PHP đúng 8.6: BLOCKED bởi VC runtime. Chạy thực tế/lint trên 8.1.25, build đúng Node/Vue.
- No10 của B, No13/18 của C: phụ thuộc riêng; chưa thể nghiệm thu toàn nhóm.
- Batch có code/test CLI nhưng chưa cài Windows Task Scheduler; không tự bật tác vụ xóa định kỳ khi BB chưa nghiệm thu browser/email.

Chi tiết từng kiểm thử: [test-report.md](test-report.md). Chạy lại: [windows-setup.md](windows-setup.md). Contract tích hợp: [handover.md](handover.md).
