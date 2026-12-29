# Chạy phần A trên Windows / PowerShell 5.1

## Chạy lại T5 với Vite, PHP 8.6, MySQL và Mailpit

Từ thư mục gốc của một worktree sạch, kiểm tra `php -v`, `php -m` (pdo_mysql, curl, fileinfo, mbstring), `node -v` và `npm.cmd -v`. Dùng Node 26.x. Bật MySQL thử nghiệm riêng trên loopback, cùng cổng trong và ngoài nếu dùng Docker. Fixture dùng tài khoản root cục bộ không mật khẩu như cấu hình test của nhóm. Chỉ dùng với máy thử cô lập. Không trỏ vào DB đang có dữ liệu.

1. Dùng cổng 3317 cho lần chạy này. 3307 là mặc định cũ. Chạy prepare một lần cho DB mới, lệnh sẽ từ chối nếu đã có cấu hình. Với DB fixture có sẵn chỉ chạy check. Không chạy seed lên DB hiện hữu vì seed có TRUNCATE.
2. Bật Mailpit riêng với SMTP `127.0.0.1:1025` và giao diện `127.0.0.1:8025`. Fixture sao chép `mail.local.php.example`. Kiểm tra host và cổng trước khi chạy. Đặt `activation_url` trùng địa chỉ Vue, ví dụ `http://127.0.0.1:5173/activate`. Không dùng cấu hình gửi ra Internet cho các bộ test này.
3. Chạy phần khai báo biến môi trường trong từng cửa sổ PowerShell dùng cho PHP hoặc test. Mở server sau khi có fixture.

```powershell
$env:ACCEPTANCE_DB_PORT='3317'
$env:ACCEPTANCE_URL='http://127.0.0.1:5173'
if ('argon2id' -notin (php -r 'echo implode(PHP_EOL, password_algos());')) { throw 'PHP cần hỗ trợ Argon2id.' }
$env:LIBRARY_DB_CONFIG="$PWD\.runtime\acceptance\db.php"
$env:LIBRARY_MAIL_CONFIG="$PWD\.runtime\acceptance\mail.php"
# Chỉ tạo lần đầu
php tests/acceptance/fixture.php prepare
php tests/acceptance/fixture.php check
php database/migrate-member-a.php
php tests/acceptance/fixture.php seed-e2e
Push-Location final-frontend
npm.cmd ci
npm.cmd run build
Pop-Location
```

Trong hai cửa sổ dùng chung cấu hình fixture và thư mục session, lần lượt chạy `php -d opcache.enable=0 -S 127.0.0.1:8086 -t final-api` và lệnh tương tự cho 8087. Tắt opcache của hai server thử để nhận thay đổi cấu hình khi mô phỏng SMTP lỗi. Cửa sổ Vite chạy từ thư mục gốc.

```powershell
$env:VITE_API_PROXY_TARGET='http://127.0.0.1:8086'
npm.cmd --prefix final-frontend run dev -- --host 127.0.0.1
```

Cài Microsoft Edge và Playwright nếu máy chưa có. Giữ công cụ trong `.runtime`. Chạy từng nhóm theo thứ tự, tránh cùng sửa cấu hình SMTP khi đang thử rollback.

```powershell
npm.cmd install --prefix .runtime/browser-tools playwright@1.66.1
$env:ACCEPTANCE_PHP=(Get-Command php).Source
$env:ACCEPTANCE_VITE='1'
python tests/acceptance/run-matrix.py --php $env:ACCEPTANCE_PHP --base http://127.0.0.1:8086 --name t5
php tests/acceptance/batch.php
php tests/acceptance/error-logging.php
node tests/auth-store.mjs
node tests/member-a-ui.mjs
node tests/registration-render.mjs
node tests/profile-validation.mjs
node tests/acceptance/e2e.cjs
php tests/acceptance/t5-review.php
```

Để kiểm tra riêng API No18 và tổng quan, dùng `git archive --format=zip -o .runtime/review.zip 50c6f03 final-api` và `Expand-Archive .runtime/review.zip .runtime/review` vào thư mục mới. Chạy PHP trên 8088 với cùng cấu hình và `-t .runtime/review/final-api`. Thêm `--t5` cho t5-review.php. Script trả mã 1 khi có ca FAIL, xem [review C](review-member-c.md). Edge lưu ảnh và kết quả dưới `.runtime/e2e`. Không đưa tệp riêng, log hoặc thư vào Git.

Với DB nhóm, xem phần Database bên dưới và sao lưu trước migration. SMTP riêng cấu hình theo mẫu `mail.local.php.example`, dùng TLS, cổng và tài khoản do nhà cung cấp cấp. Chỉ ghi bí mật vào cấu hình local. Batch mặc định dry-run. Ví dụ cron sau khi nhóm phê duyệt lịch chạy và kiểm tra cấu hình DB của CLI là `0 * * * * /usr/bin/php /var/www/final-api/batch/delete_inactive_users.php --apply`. Trên Windows chọn php.exe, đường dẫn script tuyệt đối và `--apply`, lặp mỗi giờ vào phút 0. Chưa cài lịch trong đợt T5.

## Hướng dẫn lịch sử cho Apache và MariaDB

## Môi trường nghiệm thu đã chạy thực tế

Các blocker browser/runtime/Apache/Scheduler đã được nghiệm thu; xem [acceptance-report.md](acceptance-report.md). Dùng acceptance riêng để không thay cấu hình SMTP/DB đang phát triển.

Tại root, cài công cụ kiểm thử riêng (không commit node_modules):

```powershell
$env:Path = "$PWD\.runtime\node26\node-v26.14.0-win-x64;" + $env:Path
npm.cmd install --prefix .runtime/browser-tools --no-audit --no-fund playwright@1.66.1 7zip-bin@5.1.1
```

Edge đã cài tại máy này; Playwright dùng `channel: msedge`, không cần tải Chromium mới. Máy khác cần có Edge hoặc đổi channel có kiểm thử tương ứng.

Nếu chưa có PHP portable, chạy script đã đọc/kiểm tra. Với máy chặn thực thi .ps1, có thể thực thi nội dung script của repository trong PowerShell hiện tại, **không đổi Execution Policy**:

```powershell
$repo=$PWD.Path
& ([scriptblock]::Create([IO.File]::ReadAllText("$repo\scripts\member-a\prepare-php86.ps1"))) -RepoDirectory $repo
```

Script kiểm tra hash PHP archive chính thức, chữ ký Microsoft trên VC installer và DLL x64; không cài runtime hệ thống hoặc thay XAMPP. File PHP đang chạy chỉ được tái sử dụng sau khi so hash với archive, không ghi đè DLL đang được Windows nạp. Bản PHP NTS chỉ dùng CLI/built-in; Apache tiếp tục dùng TS của XAMPP.

DB3307 fixture phải đang chạy; **chỉ máy mới chưa có `.runtime/acceptance/db.php`** mới chạy `php tests/acceptance/fixture.php prepare` để tạo DB tên mới. Không chạy lại để ghi đè config đã tồn tại. Sau đó:

```powershell
& ([scriptblock]::Create([IO.File]::ReadAllText("$repo\scripts\member-a\start-acceptance.ps1"))) -RepoDirectory $repo
$env:LIBRARY_DB_CONFIG="$repo\.runtime\acceptance\db.php"
$env:LIBRARY_MAIL_CONFIG="$repo\.runtime\acceptance\mail.php"
& 'D:\xampp\php\php.exe' tests/acceptance/fixture.php seed-e2e
& '.\.runtime\node26\node-v26.14.0-win-x64\node.exe' tests/acceptance/e2e.cjs
& 'C:\Program Files\Python313\python.exe' tests/acceptance/run-matrix.py --php 'D:\xampp\php\php.exe' --base http://127.0.0.1:8080 --name apache81
& 'C:\Program Files\Python313\python.exe' tests/acceptance/run-matrix.py --php "$repo\.runtime\php86\php.exe" --base http://127.0.0.1:8086 --name php86
```

Apache configuration nằm `.runtime/apache/httpd.conf`, kiểm tra Syntax OK trước chạy; Vue production dist có FallbackResource cho router, Alias chỉ API/controller và avatar, Require local. Probe `/__acceptance_runtime.php` chỉ dành server fixture, trả SAPI/version/extensions và boolean DB fixture, không có credential. Access log không ghi query string/token. Không sửa `D:\xampp\apache\conf\httpd.conf`.

Nếu dữ liệu fixture đã chuẩn bị nhưng dịch vụ dừng sau reboot, chỉ chạy start-acceptance.ps1; script không tạo lại DB. PHP8.6 fixture tắt OPcache để các bài fault-injection đổi config SMTP tạm thời có hiệu lực ngay. Không dùng chế độ fault-injection này làm khuyến nghị cấu hình production.

Scheduler nghiệm thu có script đăng ký/gỡ: register-batch-task.ps1, unregister-batch-task.ps1. Test `tests/acceptance/scheduler.ps1` chỉ cho phép config fixture + một ID cụ thể, tạo lịch mỗi giờ, chạy ngay một lần, kiểm tra LastTaskResult0 rồi gỡ trong finally. Không để lại tác vụ xóa dữ liệu thật.

Gmail: mẫu `mail.gmail.php.example`, host smtp.gmail.com, port587/tls, username/from_email cùng Gmail, App Password nhập trực tiếp file local, acceptance_recipient là inbox bạn kiểm tra. Theo [Google](https://support.google.com/accounts/answer/185833?hl=en), cần bật Xác minh 2 bước để tạo App Password. Nghiệm thu hiện tại: `smtp-connect.php` connected=true/curl_code=0/tls_verify_result=0; activation và reset đã tới inbox, người nhận đã bấm link và đăng nhập mật khẩu mới. Không ghi password/token vào log hoặc tài liệu, không tắt xác minh TLS, và không suy từ SMTP_ACCEPTED thành INBOX_DELIVERED nếu chưa có xác nhận người nhận.

## Hướng dẫn local cũ (không dùng cho fault-injection khi đã cấu hình SMTP thật)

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

API tests kiểm tra đúng DB test A và cổng 3307 hoặc 3317, không chạy được trên DB B/production. Tests tự dọn fixture user/avatar/phiếu mượn/email của mình, khôi phục config. Mật khẩu demo xem seed.sql trên máy; không dùng dữ liệu cá nhân để test phá trạng thái.

## Batch nâng cao

`php final-api/batch/delete_inactive_users.php` mặc định dry-run, không xóa. Thêm `--apply` mới xóa pending quá 24h không có lịch sử; `--id=<ID>` giới hạn một ID. Script từ chối HTTP, ghi log số lượng không có email/token. Test chỉ apply ID fixture, chưa chạy apply toàn DB và chưa cài lịch.

Khi nhóm đã nghiệm thu BB và quyết định bật batch, Windows Task Scheduler: Program PHP CLI, Arguments đường dẫn tuyệt đối script + `--apply`, chạy mỗi giờ. Không tự cài tác vụ xóa định kỳ ở phiên này.

## SMTP sau khi thu hồi credential cũ

Không chạy smtp-connect.php hoặc smtp-live.php bằng App Password đã bị chia sẻ. Tại [Google App Passwords](https://myaccount.google.com/apppasswords), xóa mật khẩu cũ, bật 2-Step Verification nếu cần, tạo mật khẩu ứng dụng mới rồi nhập trực tiếp vào mail.local.php (không gửi qua chat). [Hướng dẫn Google](https://support.google.com/accounts/answer/185833?hl=en). Không đổi TLS verification; giữ smtp.gmail.com/587/tls, username và from_email cùng địa chỉ, acceptance_recipient là hộp thư chủ tài khoản kiểm tra.

Chỉ sau khi chủ tài khoản xác nhận đã lưu credential mới: smtp-connect → smtp-live activation → người dùng xác nhận thư và bấm kích hoạt → kiểm tra DB/token một lần → luồng forgot/Admin reset → người dùng xác nhận thư reset và login → kiểm tra password/session cũ bị thu hồi. Không dùng SMTP_ACCEPTED thay cho xác nhận inbox. Bộ test Mailpit hiện có kiểm tra rollback khi SMTP lỗi; nó không thay nghiệm thu Gmail thật.

Scheduler test chờ LastRunTime của lượt mới và exit code cuối; 0x41301/0x41303 chưa phải kết quả hoàn tất. Kết quả RUNNING/FAIL/PASS được ghi trong .runtime/acceptance/scheduler-results.json, task được dừng/gỡ trong finally. Chạy tests/acceptance/scheduler.ps1 riêng trên DB acceptance nếu cần kiểm chứng lại.
