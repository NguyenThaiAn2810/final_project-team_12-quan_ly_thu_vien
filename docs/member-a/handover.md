# Bàn giao phần A — chạy lại T5 trên Linux

[Checklist BB/NC](t5-integration-report.md) · [Kết quả theo bộ test](test-report.md) · [Ba conflict](git-integration-report.md) · [Review C](review-member-c.md) · [Windows](windows-setup.md)

## Trạng thái bàn giao ngày 29/12/2026

B đã approve `9f7f3ac`; mã/test mới `a338a267046d2b1e01b7d7aaec07b92f4b4ab3be` cần B xem lại. Dev vẫn `9c4a348ee2b7ed3413ceb443c7aadc6f331285df`, đã là ancestor nên không merge lại. Tên/phân công đầy đủ trong README và assigne_list tại `9b1cbc7`.

Lượt mới dùng hai snapshot, hai DB/session riêng trong `.runtime/review-20261229/`; **không tái sử dụng hoặc ghi đè** `.runtime/acceptance`/cấu hình đã có của người dùng. Khi chạy lại, tạo checkout và instance thử mới; lệnh dưới giả định checkout đó chưa có cấu hình fixture. Dừng nếu đã có config, chọn checkout thử khác. Trước test ghi DB phải xác minh cấu hình CLI và cả PHP 8086/8087; không chỉ suy ra từ biến môi trường của terminal.

Email quên mật khẩu tối đa 100 ký tự sau trim; Vue để PHP kiểm tra cú pháp email. Hồ sơ chỉ lưu ảnh sau khi khóa/đọc được tài khoản hoạt động. No9 giữ `avatar.name` vì bước xác nhận yêu cầu ảnh hợp lệ. API/Chrome đã kiểm tra các trường hợp này; xem [báo cáo 29/12](test-report.md).

## 1. Cô lập trước khi ghi

Dùng một checkout sạch, **MySQL thử riêng** tại `127.0.0.1:3317` (hoặc 3307) và Mailpit riêng. Không dùng database đang phát triển. `fixture.php prepare` cần tài khoản `root` cục bộ không mật khẩu theo cấu hình thử của nhóm; chỉ dùng trên instance cô lập, không nới quyền trên DB thật. Lệnh tạo `quan_ly_thu_vien_test_a_YYYYMMDD_HHMMSS` rồi nhập schema/seed vào DB mới. Không nhập `seed.sql` trực tiếp vào DB có dữ liệu. Không ghi đè cấu hình đã tồn tại.

Cần PHP CLI 8.6 có `pdo_mysql`, `mbstring`, `curl`, `ctype`, `fileinfo`, `openssl`, session và **Argon2id**, Node 26, npm, Python 3, Google Chrome và Playwright. Đặt các công cụ trên `PATH`; bản thử đã dùng PHP app-local. Từ gốc repo, dùng cùng biến môi trường cho CLI và cả hai server PHP:

```bash
export ACCEPTANCE_DB_PORT=3317 ACCEPTANCE_URL=http://127.0.0.1:5173
export ACCEPTANCE_PHP="$(command -v php)" ACCEPTANCE_BROWSER=chrome ACCEPTANCE_VITE=1
export LIBRARY_DB_CONFIG="$PWD/.runtime/acceptance/db.php"
export LIBRARY_MAIL_CONFIG="$PWD/.runtime/acceptance/mail.php"
export VITE_API_PROXY_TARGET=http://127.0.0.1:8086
mkdir -p .runtime/acceptance .runtime/sessions
php -v; php -m; php -r 'echo implode(", ", password_algos()), PHP_EOL;'
node -v; npm -v; python3 --version; google-chrome --version
```

Kiểm tra đầu ra có `argon2id` trước khi tiếp tục. Không đưa `.runtime` vào Git. Mở Mailpit trong terminal riêng: `mailpit --smtp 127.0.0.1:1025 --listen 127.0.0.1:8025`. Không dùng hộp thư đang có người khác thử nghiệm.

```bash
# Chỉ tạo khi cả hai cấu hình chưa tồn tại, sau khi xác minh instance thử.
if [[ ! -e "$LIBRARY_DB_CONFIG" && ! -e "$LIBRARY_MAIL_CONFIG" ]]; then
  php tests/acceptance/fixture.php prepare
fi
php tests/acceptance/fixture.php check
php -r 'require "final-api/app/common/db.php"; $m=require getenv("LIBRARY_MAIL_CONFIG"); echo implode(" ",db()->query("SELECT DATABASE(), @@port")->fetch(PDO::FETCH_NUM))," ",$m["host"],":",$m["port"]," ",$m["activation_url"],PHP_EOL;'
```

**Dừng nếu sai tên DB/cổng, SMTP khác `127.0.0.1:1025` hoặc link khác `http://127.0.0.1:5173/activate`.** `prepare` lấy URL từ `ACCEPTANCE_URL` trước khi tạo, mặc định Apache `http://127.0.0.1:8080`. Fixture cũ cần kiểm tra lại URL trong config thử. Cả PHP và CLI phải trỏ đến cùng fixture. Schema mới đã có `users.auth_version`; chỉ chạy `php database/migrate-member-a.php` trên fixture cũ đã kiểm tra nếu thiếu cột này.

## 2. Build, khởi động và kiểm thử

```bash
php tests/acceptance/fixture.php seed-e2e
(cd final-frontend && npm ci && npm run build)
# Nếu chưa có Playwright, cài riêng, không thêm dependency vào frontend:
npm install --prefix .runtime/browser-tools playwright@1.66.1
for t in auth-store member-a-ui registration-render profile-validation; do
  node "tests/$t.mjs" || break
done
```

Mở ba terminal từ gốc repo, khai báo lại khối `export` ở mỗi terminal. Chạy mỗi dòng sau ở một terminal, tắt bằng Ctrl+C khi xong. Chỉ bind loopback.

```bash
php -d opcache.enable_cli=0 -d session.save_path="$PWD/.runtime/sessions" -S 127.0.0.1:8086 -t final-api
php -d opcache.enable_cli=0 -d session.save_path="$PWD/.runtime/sessions" -S 127.0.0.1:8087 -t final-api
npm --prefix final-frontend run dev -- --host 127.0.0.1
```

Chạy **tuần tự** trong terminal có cùng biến môi trường. Ma trận API đổi tạm cổng SMTP của fixture để thử rollback rồi phục hồi. Không chạy đồng thời với Chrome. `t5-review.php` kiểm tra hai tiến trình PHP để tránh kết quả giả do server đơn luồng.

```bash
python3 tests/acceptance/run-matrix.py --php "$ACCEPTANCE_PHP" --base http://127.0.0.1:8086 --name audit-t5-linux
php tests/acceptance/batch.php
php tests/acceptance/error-logging.php
node tests/acceptance/e2e.cjs
php tests/acceptance/t5-review.php
```

`run-matrix.py` chạy cả `php -l`. `e2e.cjs` dùng Chrome khi đặt `ACCEPTANCE_BROWSER=chrome`; có thể dùng `chromium` nếu Playwright đã cài trình duyệt tương ứng. Kết quả và ảnh nằm trong `.runtime/acceptance` và `.runtime/e2e`. Không commit cookie, token, thư, mật khẩu, ảnh hay log. Lệnh cuối **trả 1 trên nền Dev `9c4a348`**: so từng tên ca và dữ liệu với [review C](review-member-c.md), không bỏ qua lỗi khác.

## 3. Kịch bản demo

1. Khách mở `/books`, tìm và xem chi tiết. Thủ thư đăng nhập bằng tài khoản seed trên DB thử, mở đủ 8 ô Admin, thử Back và F5.
2. Tạo bạn đọc có ảnh ở No9, sửa lại trước khi xác nhận. Tìm ở No8 → Sửa đúng ID → giữ mã, email, mật khẩu và ảnh → lưu → tìm lại. Sau đó đổi ảnh và mật khẩu, xác minh từ cửa sổ bạn đọc. Khóa tài khoản rồi thử điều hướng; mở khóa và đăng nhập lại.
3. Tự đăng ký ở `/register`, mở thư tại `http://127.0.0.1:8025`, xác nhận kích hoạt rồi thử dùng lại. Đăng nhập, sửa tên/ảnh và đổi mật khẩu tại `/user/profile`. Thử phiên thứ hai.
4. Đăng xuất → Quên mật khẩu → thủ thư lọc yêu cầu → reset → đăng nhập bằng mật khẩu trong Mailpit → đổi mật khẩu. Không trình chiếu bí mật.
5. Mượn, gia hạn và trả một đầu sách trên fixture, đối chiếu tồn và lịch sử. Xem trước Batch. Không demo số liệu Dashboard hoặc No18 như tính năng đã tích hợp.

## 4. Batch và cron Linux (mẫu, chưa cài)

`php final-api/batch/delete_inactive_users.php` và `--dry-run` đều chỉ thống kê. Kiểm tra ID fixture, thời điểm tạo, `status=0`, không có lịch sử mượn rồi mới dùng `--apply --id=<ID_thử>`. Đối chiếu DB, ảnh và `final-api/batch/log/delete_inactive_users.log`. Mã 0 là thành công, 1 là lỗi, 75 là đang có lượt khác.

Khác ví dụ đề: muốn xóa phải dùng **`--apply`**. Chỉ sau khi người vận hành duyệt, xác minh PHP CLI, cấu hình DB riêng của cron, quyền ghi log và quyền dọn ảnh, thay đường dẫn cho đúng máy. Mẫu crontab của tài khoản chạy dịch vụ, phút 0 mỗi giờ:

```cron
0 * * * * /usr/bin/php /var/www/final-api/batch/delete_inactive_users.php --apply
```

## 5. Sau review

B (`dtai168`) đã approve bản `9f7f3ac` trên PR #4; nhờ B review phần mới sau đó, không tự approve hoặc merge. [Nội dung cập nhật Issue #3](issue-update.md) tách kiểm thử nhánh A khỏi nghiệm thu Dev.

C cung cấp bản sửa #7–9 và tích hợp #10–11 qua PR riêng. No18/Dashboard còn tại `50c6f03`; không kéo cả nhánh đó vào A. Khi ghép phải tránh route sửa No10 trùng của B, giữ `/books` công khai; đồng bộ tham số lọc quá hạn giữa ledger, Dashboard và API; thử quyền chủ phiếu, hạn/lượt gia hạn, thứ tự/phân trang No18, bốn thẻ và năm phiếu quá hạn lâu nhất. Nhánh C hiện chưa đủ các yêu cầu UI này; có mã không đồng nghĩa đã nghiệm thu.

B đối chiếu hồ sơ PR #14; các issue #5–11 vẫn giữ nguyên trạng thái. Sáu lỗi C đã tái hiện giống từng dòng trên Dev/A bằng DB riêng ngày 29/12. Chỉ nhóm quyết định merge và nghiệm thu lại trên SHA Dev mới; Issue #3 giữ mở đến lúc đó.
