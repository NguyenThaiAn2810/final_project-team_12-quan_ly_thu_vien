# Đăng ký bạn đọc và kích hoạt email

> [Kiểm thử T5](member-a/t5-integration-report.md) dùng Mailpit. Các lần thử SMTP bên ngoài được lưu riêng trong [báo cáo lịch sử](member-a/acceptance-report.md).

> API ghi dữ liệu yêu cầu CSRF token; `services/api.js` tự lấy/gửi token. Kiểm tra `users.auth_version` trước khi chạy. Xem [cách chuẩn bị fixture Linux](member-a/handover.md).

Chỉ bạn đọc được tự đăng ký. Tài khoản thủ thư do nhóm chuẩn bị trong cơ sở dữ liệu.

## Sử dụng

- Đăng nhập: http://localhost:5173/login, có liên kết **Đăng ký bạn đọc**.
- Đăng ký: http://localhost:5173/register.
- Nhập email, mật khẩu, nhập lại mật khẩu và họ tên; tùy chọn ảnh JPG/JPEG/PNG/GIF tối đa 2 MiB, mỗi chiều không quá 6000 px. Dùng **Bỏ ảnh** để tiếp tục mà không tải ảnh lên, kể cả sau khi chọn tệp sai.
- Nhấn **Xác nhận thông tin**, kiểm tra rồi nhấn **Đăng ký tài khoản**.
- Mở email kích hoạt, bấm liên kết rồi nhấn **Kích hoạt tài khoản**. Sau đó đăng nhập bằng email và mật khẩu vừa tạo.
- Hiện máy dùng SMTP kiểm thử local: xem thư tại **http://127.0.0.1:8025** (Mailpit). Dù nhập địa chỉ Gmail, thư chỉ xuất hiện trong Mailpit, chưa gửi ra Internet.
- Gửi tới hộp thư thật: cấu hình SMTP riêng trong `final-api/app/common/mail.local.php`, file này được Git bỏ qua. Không gửi mật khẩu SMTP qua chat hoặc commit vào Git.

## Điều kiện mật khẩu

No9, No10 (nếu thay), No14 và No16 yêu cầu **8–32 ký tự, ít nhất một chữ cái và một chữ số**. Không bắt buộc chữ hoa, chữ thường hay ký tự đặc biệt. Vue và PHP tính độ dài theo ký tự Unicode, giữ khoảng trắng và từ chối nhóm `\p{C}`.

PHP cần hỗ trợ `PASSWORD_ARGON2ID` cho mật khẩu bạn đọc mới: không cắt ở byte thứ 72. `password_verify()` vẫn đọc được hash bcrypt cũ, kể cả dữ liệu seed. Email kích hoạt không chứa mật khẩu. Chỉ khi thủ thư xác nhận yêu cầu reset mới gửi mật khẩu 10 ký tự gồm chữ hoa, chữ thường và số.

## API

| Endpoint | Method | Chức năng |
|---|---|---|
| `/app/controller/auth.php?action=register_validate` | POST | Kiểm tra trường, email trùng, ảnh trước bước xác nhận; không lưu DB/tệp |
| `/app/controller/auth.php?action=register` | POST | Kiểm tra lại, tạo bạn đọc và gửi email kích hoạt; thành công 201 |
| `/app/controller/auth.php?action=activate` | POST JSON | Kích hoạt bằng `{ "token": "..." }`; thành công 200, sai/dùng lại 400, hết hạn 410 |

Hai API đăng ký nhận JSON hoặc multipart/form-data. Trường: `name`, `email`, `password`, `password_confirmation`; file multipart `avatar` không bắt buộc. `role`, `status`, `type`, `user_code` do client gửi không quyết định dữ liệu hệ thống.

- Mặc định `status=0`, `type=1`, `user_code=NULL`, không tạo phiên đăng nhập sau đăng ký.
- Token `random_bytes(32)` có hiệu lực 24 giờ, dùng một lần; kích hoạt xóa token/hạn dùng và chuyển `status=1`.
- Từ chối login trước khi kích hoạt. Email đã đăng ký trả 422 tại trường email.
- Email của tài khoản chưa kích hoạt và tạo quá 24 giờ được đăng ký lại; thao tác thay tài khoản cũ nằm trong transaction, dọn avatar cũ sau commit.
- SMTP lỗi trả 503; rollback DB, xóa avatar mới, giữ bản ghi cũ nếu đang đăng ký lại.
- Giới hạn 5 lần đăng ký cuối cùng/10 phút trong một PHP session; quá hạn mức trả 429. Đây là giới hạn theo session, không phải hệ thống rate limit theo IP.
- Ảnh kiểm tra extension, MIME qua fileinfo, getimagesize, kích thước và dung lượng; tên tệp mới ngẫu nhiên, DB chỉ giữ tên.
- API không trả token kích hoạt trong JSON. Link dùng route `/activate`; Vue cũng nhận `/final-api/user/activate.php?token=…` trên máy chủ hỗ trợ SPA fallback. Mở link không tự thay đổi DB, cần bấm xác nhận (POST), tránh trình quét email dùng mất token. Không ghi query string vào access log.
- `no-referrer` trên trang ngăn token trong URL truyền sang request khác. Token bị bỏ khỏi URL sau kết quả kích hoạt cuối; không lưu localStorage.

## Chạy môi trường local trên Windows 10 / PowerShell

DB test A cổng 3307, cách chuẩn bị/chạy xem [T2_MEMBER_A.md](T2_MEMBER_A.md). Không import seed có TRUNCATE vào DB hiện có.

Từ root repository, terminal backend:

```powershell
Set-Location 'D:\web\final_project-team_12-quan_ly_thu_vien'
New-Item -ItemType Directory -Force .runtime\sessions,.runtime\uploads | Out-Null
& 'D:\xampp\php\php.exe' -d display_errors=0 -d session.save_path=D:/web/final_project-team_12-quan_ly_thu_vien/.runtime/sessions -d upload_tmp_dir=D:/web/final_project-team_12-quan_ly_thu_vien/.runtime/uploads -S 127.0.0.1:8000 -t final-api
```

`upload_tmp_dir` cần thiết nếu thư mục tmp mặc định XAMPP không ghi được. PHP cần pdo_mysql, mbstring, fileinfo, curl, openssl, session, json và Argon2id. Xem [hướng dẫn Windows T5](member-a/windows-setup.md) khi chạy với DB kiểm thử riêng.

Để gửi SMTP local, copy `final-api/app/common/mail.local.php.example` thành `mail.local.php` nếu chưa có cấu hình; không ghi đè cấu hình SMTP của máy khác. Mẫu dùng `127.0.0.1:1025`, không TLS, sender `library@example.test`, URL kích hoạt `http://localhost:5173/activate`.

Mailpit đã tải tại `.runtime/mailpit/mailpit.exe` (v1.35.1), checksum SHA256 khớp digest bản phát hành chính thức. Mở terminal khác:

```powershell
& '.\.runtime\mailpit\mailpit.exe' --listen 127.0.0.1:8025 --smtp 127.0.0.1:1025 --database .runtime/mailpit.db --disable-version-check
```

Chỉ bind localhost; không public hộp thư chứa link kích hoạt. Máy mới tải từ [Mailpit releases chính thức](https://github.com/axllent/mailpit/releases). Gửi email bằng SMTP libcurl có sẵn của PHP, không cần framework hoặc Composer.

Frontend, terminal khác:

```powershell
Set-Location 'D:\web\final_project-team_12-quan_ly_thu_vien\final-frontend'
$env:Path = "$PWD\..\.runtime\node26\node-v26.14.0-win-x64;" + $env:Path
npm.cmd run dev
```

SMTP thật: `host`, `port`, `username`, `password`, `from_email`, `from_name`, `activation_url` trong mail.local.php. Dùng `encryption='tls'` với STARTTLS (thường 587), hoặc `'ssl'` cho SMTPS (thường 465), URL kích hoạt HTTPS của frontend đã triển khai. Không tắt xác minh certificate. Chế độ không TLS chỉ được cho phép với loopback local. Không mặc định tự bật kích hoạt nếu thiếu SMTP.

## Kiểm thử có thể chạy lại

Tại root, DB/PHP/Vite/Mailpit đã chạy:

```powershell
& 'D:\xampp\php\php.exe' tests\registration-api.php
& 'D:\xampp\php\php.exe' tests\auth-api.php http://localhost:5173
& '.\.runtime\node26\node-v26.14.0-win-x64\node.exe' tests\auth-store.mjs
& '.\.runtime\node26\node-v26.14.0-win-x64\node.exe' tests\registration-render.mjs
```

`registration-api.php` chỉ chấp nhận tên DB test A, cổng 3307 hoặc 3317 và SMTP `127.0.0.1:1025`. Tạm đổi cổng SMTP sang cổng lỗi để kiểm tra rollback rồi phục hồi cấu hình ở `finally`. Chỉ chạy trên server kiểm thử riêng. Dùng `LIBRARY_DB_CONFIG` và `LIBRARY_MAIL_CONFIG` của fixture cho cả CLI và server.

## Kết quả hiện hành và lịch sử

[Ma trận Linux ngày 28/12/2026](member-a/test-report.md) gồm Chrome tương tác, mở URL Mailpit thực tế, avatar tùy chọn, token và rollback SMTP. Bảng dưới là **lịch sử trước T5**, không cộng lại vào kết quả mới:

- **57 ca API đăng ký/kích hoạt PASS**, gồm từng điều kiện mật khẩu, xác nhận, kiểu dữ liệu, email trùng, token/hạn dùng, SMTP gửi thành công/thất bại và rollback, login sau kích hoạt, avatar/MIME/dung lượng, đăng ký lại hết hạn, rate limit.
- **36 ca API auth cũ PASS**, **8 ca auth store PASS** sau thay đổi hỗ trợ multipart.
- **5 ca render Vue SSR PASS**: link login→register, trường đăng ký, checklist/mật khẩu ẩn/link quay lại, activation token sai, activation hợp lệ đợi xác nhận và không render token.
- PHP lint, build bằng Node 26.14.0 và Vue 3.5.47, `git diff --check`: PASS.
- Giao diện tương tác trong browser (click/typing/checklist động, mobile, ảnh, menu, F5/Back): **BLOCKED**. Công cụ CUA không có browser, native Computer Use không có pipe. Render SSR không chứng minh các ca browser này đạt.
- Gửi tới hộp thư Internet/SMTP TLS thật: **NOT RUN**, chưa có cấu hình máy chủ bên ngoài. SMTP local gửi và nhận email thật bằng Mailpit đã PASS.

Kết quả từng API nằm ở `.runtime/registration-results.json` (ignored), không chứa email/token/mật khẩu. Nội dung T2 đã push trước đó vẫn giữ báo cáo lịch sử; phần bổ sung này thuộc phạm vi đăng ký/kích hoạt mới, chưa đồng nghĩa toàn bộ T4 hoàn tất.
