# Kết quả kiểm thử T5

## Lượt mới ngày 29/12/2026 — sau review B

Mã ứng dụng và test: `a338a267046d2b1e01b7d7aaec07b92f4b4ab3be`; nền Dev: `9c4a348ee2b7ed3413ceb443c7aadc6f331285df`. Test chạy trên snapshot cô lập từ A `9f7f3ac` cộng đúng sáu tệp sửa; đã đối chiếu byte với sáu tệp được commit. Không dùng lại kết quả 28/12.

Ubuntu 24.04.5 LTS; PHP 8.6.1 CLI/cli-server có `pdo_mysql`, `mbstring`, `curl`, `ctype`, `fileinfo`, OpenSSL và Argon2id; MySQL 8.4.13; Mailpit 1.35.1; Node 26.14.0; npm 11.21.3; Vue 3.5.47; Vite 6.4.6; Playwright 1.66.1; Google Chrome 157.0.8103.38.

### Cô lập và lệnh đã chạy

MySQL được khởi tạo mới trong `.runtime/review-20261229/mysql-data`, chỉ loopback 3317. A dùng DB `quan_ly_thu_vien_test_a_20261229_140328`; đối chứng Dev dùng `quan_ly_thu_vien_test_a_20261229_140341`. Cả hai khởi tạo schema/seed rồi `fixture.php seed-e2e`, không dùng DB nhóm. Mailpit riêng 1025/8025, không relay; PHP hai tiến trình 8086/8087, Vite 5173. Đã đọc cấu hình thực tế bằng CLI và HTTP probe trên **cả hai server của từng bản** trước khi chạy test ghi dữ liệu: đúng tên DB/cổng, SMTP loopback, link `/activate`, PHP/Argon2id và thư mục session riêng A/Dev. Probe tạm đã xóa.

Các lệnh dưới chạy ở gốc snapshot A, với biến môi trường theo [handover](handover.md). `$ACCEPTANCE_PHP` là wrapper PHP 8.6.1 app-local đã kiểm tra; PATH trỏ Node 26.

| Lệnh/runner | PASS | FAIL |
|---|---:|---:|
| `run-matrix.py --php "$ACCEPTANCE_PHP" --base http://127.0.0.1:8086 --name review-20261229` → `tests/member-a-api.php` | 109 | 0 |
| Cùng matrix → `tests/auth-api.php` | 39 | 0 |
| Cùng matrix → `tests/registration-api.php` | 61 | 0 |
| Cùng matrix → `php -l` | 40 tệp | 0 |
| `node tests/auth-store.mjs` | 8 | 0 |
| `node tests/member-a-ui.mjs` | 16 | 0 |
| `node tests/registration-render.mjs` | 5 | 0 |
| `node tests/profile-validation.mjs` | 10 | 0 |
| `php tests/acceptance/batch.php` | 14 | 0 |
| `php tests/acceptance/error-logging.php` | 1 | 0 |
| `ACCEPTANCE_VITE=1 ACCEPTANCE_BROWSER=chrome node tests/acceptance/e2e.cjs` | 29 | 0 |
| `php tests/acceptance/t5-review.php` · A | 3 | 0 |
| Cùng T5 · C | 16 | 6 |

`npm ci` và `npm run build` đạt trên snapshot A, 76 module được build. Có cảnh báo allowScripts của esbuild; không đổi dependency/chính sách. E2E ghi 0 lỗi browser, 0 HTTP bất thường, 0 request thất bại.

### Ca biên và tích hợp đã chạy

- API: 100 ký tự sau trim được nhận; 101 ký tự trả đúng lỗi email 422. Sáu lần email quá dài không tiêu tốn hạn mức; lần gửi hợp lệ thứ 6 vẫn bị 429 theo ca cũ. Không bỏ assertion cũ; cập nhật kỳ vọng email quá dài theo hợp đồng mới.
- Hồ sơ: ID không tồn tại, chưa kích hoạt, bị khóa đều 401 trước khi lưu ảnh; transaction được rollback, tệp nguồn giữ nguyên. Các ca giữ/thay ảnh và dọn ảnh cũ, đổi mật khẩu/thu hồi phiên vẫn đạt.
- Bổ sung **10 kiểm tra biên đạt**, không cộng vào số runner ở bảng: trên cùng bạn đọc giả, thêm No9 → No10 giữ dữ liệu → thay ảnh GIF sang PNG và mật khẩu → mật khẩu cũ bị từ chối/mới đăng nhập được → hồ sơ đúng → khóa/thu hồi phiên → mở khóa → quên/reset qua Mailpit → đăng nhập và hồ sơ đúng. Sau đó tạo trigger chỉ cho ID giả để ép lỗi SQL khi UPDATE hồ sơ sau upload: HTTP 500 chung, toàn bộ hàng DB giữ nguyên, ảnh cũ còn và không có ảnh mới rò rỉ; bỏ trigger rồi cập nhật lại thành công, ảnh cũ được dọn. Đã dọn trigger, tài khoản, ảnh và script tạm; log kết quả local `handover-edge.log`.
- No9 → tìm No8 → Sửa đúng ID No10 → đổi tên giữ email/mã, bỏ trống ảnh/mật khẩu được giữ; trùng email/mã người khác bị chặn. API thử thay ảnh/mật khẩu, đăng nhập mới; Chrome thử email local-part trong dấu nháy giữ nguyên khi sửa tên. Khóa/mở, quên/reset, hồ sơ sau đổi và thu hồi phiên đều được chạy trong các runner.
- Khách và bạn đọc đều tìm, lọc còn sách và mở chi tiết `/books` trong Chrome. Các ca danh mục/kho trong E2E đạt; không suy ra đã nghiệm thu toàn bộ B/C.
- Chrome mở tám đích Admin, Back/F5 ở 1366/768/390 px; kiểm tra layout, ảnh thực tế hồ sơ và giao diện quên mật khẩu. Thử trực tiếp lỗi 101 ký tự trên trang quên mật khẩu, thấy đúng thông báo.
- Batch chỉ fixture giả: mặc định/`--dry-run` không xóa; `--apply --id` mới xóa tài khoản đủ điều kiện và ảnh, bỏ qua active/locked/recent/history, khóa chạy chồng, tham số lỗi và log. Không bật cron hệ thống.

### Đối chứng C mới trên Dev

Chạy nguyên `tests/acceptance/t5-review.php` trên hai PHP server của snapshot Dev, DB/session riêng. Chỉ chép harness `t5-review.php`, `fixture.php`, `csrf.php`, không chép mã nghiệp vụ A. Dev và A đều **exit 1**, mỗi bản A 3 PASS, C 16 PASS/6 FAIL; `diff -u review-dev.log review-a.log` không có khác biệt.

| Ca | Dev `9c4a348` và A `a338a26` |
|---|---|
| `C-duplicate` | HTTP 201 thay vì 409, tồn 5 → 4 |
| `C-overdue` | HTTP 201 thay vì 409, tồn 6 → 5 |
| `C-group-1-3` | SQL 2, API total 31 |
| `C-group-4-7` | SQL 1, API total 31 |
| `C-group-8-14` | SQL 1, API total 31 |
| `C-group-15+` | SQL 1, API total 31 |

Sáu lỗi nền thuộc #7–9; tham số `overdue_group` vẫn là đề xuất, cần C chốt hợp đồng thay vì sửa test để PASS. No18/Dashboard chưa vào Dev, không chạy `--t5` với API giả. Chưa kiểm thử lại các chức năng đó trên nhánh riêng C.

### Bằng chứng và giới hạn lượt này

Log/JSON/ảnh mới giữ local dưới `.runtime/review-20261229/`, không commit dữ liệu, thư, cookie, token hoặc ảnh thử. Báo cáo này ghi đầu ra đã quan sát; các kết quả Windows và ngày 28/12 bên dưới là lịch sử riêng. Không chạy SMTP Internet, Apache production, Windows/Edge, cron thật hoặc toàn bộ nghiệm thu trên Dev sau merge. Không có CI trong repo; local PASS không thay review B.

## Lịch sử ngày 28/12/2026

Ứng dụng `4f4803886a2ecc79d21a4ccd4fc8c61d9faba642`, bộ test `12f0471a1b6f171e54d7dfed0c6830fd9f88ecbe`. Chạy trên nội dung worktree trước khi tách commit; thay đổi cuối ở bộ SSR được chạy lại trên repo. Không cộng kết quả cũ, ca đối chứng hoặc thử bổ sung vào số ca của runner.

Ubuntu 24.04.5 LTS, PHP 8.6.1 CLI (`pdo_mysql`, `mbstring`, `curl`, `ctype`, `fileinfo`, `openssl`, Argon2id), MySQL 8.4.13, Mailpit 1.35.1, Node 26.14.0, npm 11.21.3, Python 3.12.3, Vue 3.5.47, Router 4.6.5, Vite 6.4.6, Playwright 1.66.1, Chrome 157.0.8103.38. [Lệnh chạy lại và cách cô lập](handover.md).

| Kiểm tra | PASS | FAIL | Phạm vi |
|---|---:|---:|---|
| `tests/member-a-api.php` | 103 | 0 | Phân quyền, CSRF, No8/9/10/16, quên/reset, Batch và thể loại |
| `tests/auth-api.php` | 39 | 0 | Đăng nhập gộp, va chạm định danh, phiên, quyền |
| `tests/registration-api.php` | 61 | 0 | No14/15, SMTP, upload, hết hạn và đăng ký lại |
| `php -l` qua `run-matrix.py` | 40 tệp | 0 | `final-api`, `database`, `tests` |
| `node tests/auth-store.mjs` | 8 | 0 | Cache, đồng thời, phản hồi cũ, đăng xuất |
| `node tests/member-a-ui.mjs` | 16 | 0 | Router, hai vai trò, SSR, 8 liên kết, phiên trên trang công khai |
| `node tests/registration-render.mjs` | 5 | 0 | SSR qua RouterView, cả hai đường dẫn kích hoạt |
| `node tests/profile-validation.mjs` | 10 | 0 | Mật khẩu mới, nhập lại, độ dài Unicode; mật khẩu cũ sai do PHP kiểm tra |
| `php tests/acceptance/batch.php` | 14 | 0 | CLI, khóa, tham số, trạng thái, lịch sử, ảnh, tệp log |
| `php tests/acceptance/error-logging.php` | 1 | 0 | Không lộ dữ liệu nhạy cảm trong lỗi 500 |
| `node tests/acceptance/e2e.cjs` | 29 | 0 | Chrome qua Vite → PHP → MySQL → Mailpit |
| `php tests/acceptance/t5-review.php` · A | 3 | 0 | Reset đồng thời 200/409 đúng một thư, quyền, HTTP Batch 404 |
| Cùng lệnh · C No11–13 | 16 | 6 | **Exit 1**, [6 KNOWN ISSUE có trên Dev](review-member-c.md) |

`npm ci` và `npm run build` thành công. npm cảnh báo chính sách `allowScripts` của esbuild; không thay chính sách hoặc dependency. Không có lỗi trình duyệt, HTTP bất thường hoặc request thất bại trong báo cáo E2E. Chạy đủ các nhóm trên, không bỏ qua ca lỗi. Không có số tổng gộp giữa các bộ có phạm vi chồng nhau.

## Đối chứng độc lập

Ba snapshot: `origin/Dev` tại `9c4a348`, A sau merge trước sửa tại `b350dac`, A cuối tại `4f48038`. Mỗi bản dùng schema/seed và `seed-e2e` trên **DB và session riêng**, cùng MySQL thử loopback `3317`. Ban đầu mỗi DB có 32 bạn đọc, 8 đầu sách, 11 phiếu, 5 thể loại. Bản sao tạm của Dev chỉ nhận harness kiểm thử, không nhận mã nghiệp vụ A. Đầu ra `t5-review.php` và kịch bản Chrome đối chứng khớp từng dòng giữa ba bản.

- No2/5: danh sách thể loại và sách có dữ liệu. No17: khách tìm `Vue.js`, mở chi tiết, lọc sách còn và kiểm tra bộ lọc sai 422. CRUD thể loại/kho và No17 cho bạn đọc được kiểm tra thêm trên A trong E2E; không coi đó là so sánh hai phía.
- No9 tạo hoạt động ngay, không thư. No8 tìm và mở No10 đúng ID 40 trên từng DB. Sửa tên, giữ mã/email/ảnh và phiên bản xác thực; mật khẩu cũ vẫn đăng nhập được. Trùng cả mã và email báo đủ hai trường. Thay mật khẩu và ảnh GIF → PNG: nội dung ảnh mới đúng, ảnh cũ mất, phiên cũ bị thu hồi, đăng nhập cũ 401, mới thành công. Hồ sơ và ảnh header đúng. Khóa, từ chối đăng nhập 403, mở khóa, đăng nhập lại, đặt cờ quên mật khẩu, xác nhận reset đúng một thư rồi đăng nhập được. Không lỗi JS hoặc HTTP 5xx trong kịch bản này.
- Hai lỗi B ghi nhận trên nhánh cũ (#5, #6) không tái hiện trong các ca trên. B quyết định phạm vi xác minh bổ sung trước khi đóng issue.

## Kiểm tra hành vi ngoài số đếm của runner

- Chrome 1366/768/390 px: `HOME02` mở từng đích, quay lại, F5; `E2E21/23` kiểm tra tràn trang. Đã xem ảnh thực tế danh sách, đăng ký và hồ sơ. No9/14/16 đều chấp nhận chỉ chữ thường và số. No16 thử trực tiếp đủ tám câu lỗi trên Chrome 390 px, chặn ảnh >3 MiB trước khi upload. Quên mật khẩu với email dài hợp lệ: lần 5 được nhận, lần 6 trả 429, không đánh dấu sai trường email.
- No15 không token: báo liên kết không hợp lệ. Dừng Mailpit thử trước khi xác nhận No14: Chrome hiển thị đúng câu SMTP 503, không còn bản ghi hoặc tệp mới. Kiểm tra log PHP có lỗi gửi kích hoạt và reset đã rút gọn. Không dùng SMTP Internet.
- Giữ khóa dòng MySQL trong khi login đang chờ: sau khi khóa tài khoản nhận 403, sau đổi mật khẩu/phiên bản nhận 401. Cả hai không ghi `last_login`, `me` trả 401. Mật khẩu 32 ký tự Unicode khác nhau sau byte 72 không được coi là một.
- Tạo bạn đọc No9, tìm No8, chọn sách No5, mượn → gia hạn → trả qua API: tồn 1 → 0 → 0 → 1, No13 có 1 phiếu, 0 đang mở.
- Batch: mặc định và `--dry-run` không xóa; `--apply --id` xóa đúng tài khoản chờ 25 giờ và ảnh, ghi `deleted 1 users`, chạy lại 0. Giữ bản ghi dưới 24 giờ, hoạt động, bị khóa và có lịch sử. Tham số sai thoát 1, chạy chồng thoát 75. Không thử xóa hàng loạt trên DB sử dụng thật.

## Giới hạn và lịch sử

**BLOCKED** trên Dev: No18 và Dashboard, không chạy `--t5` với API giả. Không chạy Apache production, Windows/Edge, SMTP Internet hoặc cron/Scheduler thật trong đợt Linux này. Chưa có bằng chứng B đã duyệt hay nhóm đã nghiệm thu bản ghép.

- [26/12, bằng chứng Windows](evidence/t5-results.json) và [bản bàn giao cũ](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/tree/26231ebd56d4306de53ce91f73f9de8495244a7e/docs/member-a) là lịch sử, không phải kết quả Linux mới.
- [28/12, trước audit](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/blob/b350dac21191482b590759fc640c9fede60a8050/docs/member-a/test-report.md): API 92/37/58, Batch 13; đã được thay bằng kết quả ở trên.
