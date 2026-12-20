# Chạy phần A trên Windows / PowerShell 5.1

Không đổi Execution Policy, không cần Docker/WSL/Composer. Từ root repository `D:\web\final_project-team_12-quan_ly_thu_vien`, dùng PHP XAMPP hiện có.

## Database

Cấu hình cá nhân trong `final-api/app/common/db.local.php` (ignored). Bản mẫu db.local.php.example mô tả key host/port/name/username/password. Không ghi đè config của thành viên khác.

Máy hiện tại đã có DB test A cổng 3307. Nếu instance đang dừng, terminal riêng:

```powershell
& 'D:\xampp\mysql\bin\mysqld.exe' --defaults-file=D:/web/final_project-team_12-quan_ly_thu_vien/.runtime/mysql/my.ini --bind-address=127.0.0.1 --port=3307
```

Máy mới muốn test riêng: tạo datadir MỚI với `mysql_install_db.exe --datadir=<thư mục riêng> --port=3307`, khởi động instance riêng. Khi chưa có db.local.php, chạy `php tests/prepare-test-db.php`. Script tạo DB tên mới, thay USE/CREATE của schema/seed trong bộ nhớ trước khi import. Không import seed gốc có TRUNCATE vào DB chứa dữ liệu.

**Bắt buộc trước chạy bản mới trên database đã có:**

```powershell
& 'D:\xampp\php\php.exe' database\migrate-member-a.php
```

Chỉ thêm users.auth_version khi chưa có; không xóa/truncate. Config backup của B giữ tại .runtime/db.local.before-a.php ở máy này, không đưa lên Git.

## Backend

Terminal riêng ở root:

```powershell
New-Item -ItemType Directory -Force .runtime\sessions,.runtime\uploads | Out-Null
& 'D:\xampp\php\php.exe' -d display_errors=0 -d session.save_path=D:/web/final_project-team_12-quan_ly_thu_vien/.runtime/sessions -d upload_tmp_dir=D:/web/final_project-team_12-quan_ly_thu_vien/.runtime/uploads -S 127.0.0.1:8000 -t final-api
```

Thư mục session/upload của XAMPP mặc định bị lỗi quyền ở môi trường agent nên dùng workspace ghi được; không thay php.ini hệ thống. Máy khác đổi đường dẫn runtime theo workspace của mình. PHP extensions: PDO/pdo_mysql, mbstring, session, json, fileinfo, curl, openssl.

Apache không bắt buộc để demo. `httpd -v` xác minh 2.4.58; config LoadModule/PHPIniDir trỏ XAMPP PHP. Chưa test HTTP qua Apache; không kết luận SAPI Apache PASS. Khi deploy Apache, trỏ document root đúng final-api, cấu hình PHP/upload/session tương ứng, dùng HTTPS để Secure cookie hoạt động.

## Frontend

Terminal khác:

```powershell
$env:Path = "$PWD\.runtime\node26\node-v26.14.0-win-x64;" + $env:Path
Set-Location final-frontend
# Máy mới chưa có node_modules: npm.cmd ci
npm.cmd run dev
```

Node portable chỉ là lựa chọn local; nếu Node phù hợp đã nằm trong PATH thì dùng npm.cmd như thường. Không đổi Node hệ thống.

Truy cập http://localhost:5173/login. Cùng một host frontend trong suốt phiên; proxy /app và /web/avatar gửi cookie. Các route phần A: /register, /activate, /forgot-password, /admin, /admin/users, /admin/users/new, /user, /user/profile.

## Email

Copy mail.local.php.example → mail.local.php chỉ khi chưa có config; không commit file thật. Máy này dùng Mailpit local, mở terminal khác:

```powershell
& '.\.runtime\mailpit\mailpit.exe' --listen 127.0.0.1:8025 --smtp 127.0.0.1:1025 --database .runtime/mailpit.db --disable-version-check
```

Hộp thư **http://127.0.0.1:8025** nhận email kích hoạt/reset. Không tìm thư này trong Gmail; Mailpit giữ thư local.

Muốn nghiệm thu email Internet: cấu hình SMTP do bạn quản lý với encryption tls/ssl, port, tài khoản SMTP, sender và activation_url HTTPS thật trong mail.local.php. Không đưa mật khẩu vào chat/tài liệu. Chế độ plaintext chỉ được phép ở localhost. Không tắt certificate verification. Gửi thư ra ngoài cần cấu hình thật, hiện chưa kiểm thử.

Quên mật khẩu chỉ ghi cờ; Admin vào /admin/users, lọc Yêu cầu reset rồi xác nhận reset. Chỉ email nhận mật khẩu mới, Admin không nhìn thấy mật khẩu trong JSON/UI.

## Chạy test

Đảm bảo PHP/Vite/MariaDB/Mailpit hoạt động, không chạy cùng lúc người khác đăng ký (test tạm đổi cấu hình SMTP để thử rollback rồi phục hồi trong finally):

```powershell
& 'D:\xampp\php\php.exe' tests\member-a-api.php
& 'D:\xampp\php\php.exe' tests\auth-api.php http://localhost:5173
& 'D:\xampp\php\php.exe' tests\registration-api.php
& '.\.runtime\node26\node-v26.14.0-win-x64\node.exe' tests\auth-store.mjs
& '.\.runtime\node26\node-v26.14.0-win-x64\node.exe' tests\registration-render.mjs
& '.\.runtime\node26\node-v26.14.0-win-x64\node.exe' tests\member-a-ui.mjs
Get-ChildItem final-api,database,tests -Filter *.php -Recurse | Where-Object Name -NotLike '*.local.php' | ForEach-Object { & 'D:\xampp\php\php.exe' -l $_.FullName }
git diff --check
Set-Location final-frontend
npm.cmd run build
```

API tests kiểm tra đúng DB test A tiền tố/cổng 3307; không chạy được trên DB B/production. Tests tự dọn fixture user/avatar/phiếu mượn/email của mình, khôi phục config. Mật khẩu demo xem seed.sql trên máy; không dùng dữ liệu cá nhân để test phá trạng thái.

## Batch nâng cao

`php final-api/batch/delete_inactive_users.php` mặc định dry-run, không xóa. Thêm `--apply` mới xóa pending quá 24h không có lịch sử; `--id=<ID>` giới hạn một ID. Script từ chối HTTP, ghi log số lượng không có email/token. Test chỉ apply ID fixture, chưa chạy apply toàn DB và chưa cài lịch.

Khi nhóm đã nghiệm thu BB và quyết định bật batch, Windows Task Scheduler: Program PHP CLI, Arguments đường dẫn tuyệt đối script + `--apply`, chạy mỗi giờ. Không tự cài tác vụ xóa định kỳ ở phiên này.
