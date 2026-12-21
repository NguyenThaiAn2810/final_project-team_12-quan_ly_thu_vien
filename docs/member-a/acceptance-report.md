# Nghiệm thu xử lý blocker phần A — cập nhật 21/12/2026

## Hồi quy sau hợp nhất main mới

Main `7761dfd2202604094bcb8c72ed14af6477dba08b` đã được merge giữ lịch sử vào nhánh thử; commit merge `3b501c4f316b0869ca576a28e7b36ffb28113d7a`. Backup A `4c591797aa6f1a0759768f727e2ba8a49655e52c` còn nguyên. Cả main mới và A cũ đều là ancestor. Đã xử lý 19 conflict sau đối chiếu từng file; không merge nhánh B mới. Chi tiết từng file, nguyên nhân và khác biệt B: [git-integration-report.md](git-integration-report.md).

Đã chạy lại đầy đủ: API158 ca trên mỗi runtime (Apache/PHP8.1 và PHP8.6, không cộng trùng), lint30 file mỗi runtime, unit/SSR27, E2E23 trên Edge với No2–No3, batch9, logging1 trên hai PHP, build Vue, migration hai lần và kiểm tra Git/HTTP. Scheduler có hai lần false failure trước khi sửa poller: `LastTaskResult=267009` (0x41301, đang chạy) trong khi State đã Ready. Script mới chờ lượt chạy mới và exit code cuối, ghi kết quả FAIL khi lỗi thay vì để lại JSON PASS cũ, luôn dừng/gỡ task fixture. Sau sửa, ba lần liên tiếp PASS/LastTaskResult0; task đã được gỡ. Không cộng các lần chạy lại vào tổng224.

App Password cũ đã bị chia sẻ theo thông tin người dùng: **không tái sử dụng trong đợt này**. Kết quả curl67/TLS0 là bằng chứng lịch sử, không phải một lượt AUTH mới. Hiện chờ chủ tài khoản thu hồi mật khẩu cũ, nhập App Password mới tại máy và xác nhận. Chưa gửi email Internet bằng credential cũ; chưa xác nhận inbox activation/reset. BLOCK06 tiếp tục BLOCKED.

`dtai168` được người dùng xác định là B và GitHub API xác minh là tác giả commit B `833e5c3`; quy ước B review A có trong assigne_list.md/CONVENTIONS.md. Chưa yêu cầu review và giữ Draft vì SMTP thật chưa hoàn tất. No10/13/18 chưa có; đây là BLOCK09 tích hợp toàn nhóm riêng. GitHub mergeability sau push được ghi ở cuối báo cáo khi xác minh xong.

**224 PASS / 0 FAIL / 2 BLOCKED**. Trong đó 219 assertion có mã và 5 kiểm tra bổ sung. Không cộng lặp 158 API assertion khi chạy lại trên hai runtime; 8 blocker được đóng là trạng thái tổng hợp, không cộng thêm lần nữa vào số PASS.

**Phần A độc lập: PARTIAL** vì SMTP Internet chưa xác thực được và chưa xác nhận inbox. **Tích hợp toàn nhóm: PARTIAL**, còn No10 của B, No13/18 của C. PR #1 giữ Draft; không tự merge hoặc báo Ready khi email bắt buộc chưa đạt.

## Tình trạng blocker

| Blocker | Trạng thái mới | Bằng chứng |
|---|---|---|
| BLOCK01 | PASS | Edge thật: login/logout, session, sai quyền, reload, Back/Forward |
| BLOCK02 | PASS | No8 search/filter/paging, modal; No9 ba bước, upload và chống submit lặp |
| BLOCK03 | PASS | Profile upload/name/header, password change, phiên khác bị thu hồi |
| BLOCK04 | PASS | Desktop1366, tablet768, mobile390; không tràn ngang; Tab/Escape/focus |
| BLOCK05 | PASS | Không pageerror/console.error ngoài HTTP lỗi nghiệp vụ mong đợi, không 5xx bất thường/requestfailed |
| BLOCK06 | BLOCKED | Chờ thu hồi credential cũ/nhập App Password mới; curl67/TLS0 là lịch sử; chưa xác nhận inbox |
| BLOCK07 | PASS | PHP8.6.1 x64 NTS chính thức/hash đúng; signed VC14.52 app-local; 158 API assertion và lint đạt |
| BLOCK08 | PASS | Apache2.4.58/PHP8.1.25 TS apache2handler, production Vue/API/cookie/CSRF/upload/DB qua HTTP8080 |
| BLOCK09 | BLOCKED (toàn nhóm) | main/feat/b-categories chưa có No10/13/18; đã tách phụ thuộc, không phải thiếu nghiệp vụ A độc lập |
| BLOCK10 | PASS | Batch khóa DB chống trùng; TaskScheduler Limited chạy fixture exit0, repeat1h, gỡ ngay |

## Môi trường và tính xác thực

- PHP archive x64 NTS 8.6.1 khớp SHA256 `48dc7691fd204713785e348f1556abf799524ef53694d5b237de388342dbe397` từ [PHP Windows chính thức](https://www.php.net/downloads.php?os=windows).
- VC installer [Microsoft](https://learn.microsoft.com/en-us/cpp/windows/latest-supported-vc-redist) có Authenticode Valid; DLL amd64 cũng xác minh chữ ký Microsoft. VC14.52.37025 được đặt app-local trong .runtime/php86, DLL hệ thống vẫn14.40.33816. Không cài/gỡ hoặc thay đổi XAMPP.
- NTS dùng CLI/built-in HTTP8086; không nạp làm Apache module. Apache XAMPP dùng PHP8.1.25 TS, probe báo apache2handler/x64/DBfixture=true. Cả hai runtime chạy cùng schema fixture; extension PDO/pdo_mysql/mbstring/session/json/openssl/fileinfo/curl đạt.
- Edge đã cài trên Windows, Playwright1.66.1 chạy headless qua Node26.14.0. Vue production build được Apache phục vụ ở loopback8080, không dùng CUA. DB acceptance mới tại MariaDB3307, config riêng bằng LIBRARY_DB_CONFIG/LIBRARY_MAIL_CONFIG. Không thay config hay dữ liệu DB đang phát triển.
- Chỉ 127.0.0.1; không mở listener ra Internet. Source/hash/signature metadata: [runtime-provenance.json](evidence/runtime-provenance.json).

## E2E thực tế, có thể chạy lại

`tests/acceptance/e2e.cjs`; command/hạ tầng xem windows-setup.md. Fixture là tài khoản giả @acceptance.test, avatar GIF1pixel, tự dọn user/category E2E. Không lưu trace/storageState/cookie hoặc payload password/token. Screenshot che password và chỉ chứa dữ liệu giả. API/HTTP lỗi có chủ đích (401/403/422) không bị nhầm là lỗi console của ứng dụng.

| ID | Nội dung | Kết quả |
|---|---|---|
| E2E01 | Guest direct protected URL | PASS |
| E2E02 | Server validation on empty login and keyboard focus | PASS |
| E2E03 | Wrong password retains login | PASS |
| E2E04 | Loading and double-submit protection | PASS |
| E2E05 | Refresh restores Admin session | PASS |
| E2E06 | Account menu outside click and Escape | PASS |
| E2E07 | Admin denied reader page | PASS |
| E2E08 | No8 search and pagination | PASS |
| E2E09 | No8 type/status/page size filters | PASS |
| E2E10 | No9 validate, edit confirmation, create | PASS |
| E2E11 | Lock modal cancel/confirm and unlock | PASS |
| E2E12 | Delete modal cancel then delete | PASS |
| E2E13 | No3 create category from Vue then No2 delete | PASS |
| E2E14 | Logout and browser Back/Forward protected content | PASS |
| E2E15 | Registration password rules, confirmation and avatar | PASS |
| E2E16 | Activation email link and one-time activation | PASS |
| E2E17 | Reader login, refresh and Admin URL denied | PASS |
| E2E18 | Profile upload/name updates header and preserves immutable fields | PASS |
| E2E19 | Password change and revoke second session | PASS |
| E2E20 | Forgot request and Admin reset email modal | PASS |
| E2E21 | Desktop/tablet/mobile layout no horizontal overflow | PASS |
| E2E23 | Admin pages across desktop/tablet/mobile | PASS |
| E2E22 | Browser console and network unexpected errors | PASS |

### Bằng chứng hình ảnh

- [Login/validation](evidence/e2e-login.png)
- [No8 danh sách](evidence/e2e-readers.png), [Admin mobile](evidence/e2e-admin-mobile.png)
- [Đăng ký xác nhận](evidence/e2e-register-confirmation.png), [Đăng ký mobile](evidence/e2e-register-mobile.png)
- [Profile desktop](evidence/e2e-desktop.png), [tablet](evidence/e2e-tablet.png), [mobile](evidence/e2e-mobile.png)

## API/runtime và regression

Mỗi matrix: 65 ca member-a-api, 36 auth-api, 57 registration-api =158 PASS. Chạy riêng trên Apache/PHP8.1 và PHP8.6 HTTP; không nhân đôi số ca trong tổng. 8 store,5 registration SSR,14 memory-router/SSR cũng chạy lại đạt. Cả hai runtime lint toàn bộ file PHP liên quan; số file chi tiết trong acceptance-summary.json. Build, migration idempotent, diff --check, môi trường HTTP/DB đạt.

Fault-injection SMTP lỗi trong fixture kiểm tra rollback hash/cờ/avatar. PHP8.6 fixture tắt OPcache để việc thay file cấu hình tạm trong test có hiệu lực ngay; không sửa/tắt OPcache XAMPP hệ thống. Lời gọi curl_close deprecated đã bỏ để log PHP8.6 không còn cảnh báo này.

## Scheduler/batch

9 ca bổ sung BATCH03–BATCH11 đạt: chống đồng thời bằng DB GET_LOCK/exit75, không kết hợp apply+dry-run, giữ active/recent/history, xóa fixture hết hạn, chạy lặp idempotent, có log. Scheduler thực tế tạo task Team12A-AcceptanceBatch quyền Limited/IgnoreNew, trigger mỗi giờ, chạy ngay một lần trên đúng ID fixture, LastTaskResult0, kiểm tra user đã xóa, gỡ task trong finally. Không để lại lịch xóa dữ liệu thật. Kết quả Scheduler được lưu trong summary.

## SMTP Internet — chưa nghiệm thu đạt

Cấu hình Gmail đã có host smtp.gmail.com/587/tls, username/password/recipient và sender trùng username. Kết nối STARTTLS và kiểm tra certificate có tls_verify_result=0, nhưng Gmail từ chối AUTH (curl67). Lượt gửi kích hoạt bị từ chối, hệ thống rollback; không có bằng chứng email kích hoạt/reset tới inbox. Không coi SMTP_ACCEPTED là INBOX_DELIVERED.

Chủ tài khoản cần kiểm tra đúng Gmail/App Password16ký tự/2-Step Verification; nếu bị chính sách tổ chức hoặc Advanced Protection hạn chế thì dùng SMTP hợp lệ khác do mình quản lý. Không gửi password qua chat. Helper smtp-live.php dùng DB acceptance và link Apache8080, không in token/password, xóa bản sao config trong finally. Sau sửa config cần gửi activation → người nhận xác nhận/bấm link → reset → người nhận xác nhận và đăng nhập bằng mật khẩu nhận được.

## Rà soát bảo mật và PR

Đã đọc lại thay đổi PR #1 (53 file trước đợt này); không có review/comment mới tại thời điểm kiểm tra API. Prepared statements/IDOR/session version/CSRF/status/token TTL-single-use/avatar whitelist+MIME+random filename tiếp tục được test. CORS bổ sung cùng-origin cho Apache, vẫn có allowlist cho devserver; origin ngoài bị từ chối. Modal A được sửa focus/trapTab/Escape và khôi phục focus, có E2E.

Exception logging chỉ ghi loại lỗi/tên file/dòng, không message/trace/arguments; LOG01 kiểm tra sentinel bí mật không xuất hiện trong JSON, stderr hoặc log. Reset password vẫn theo đặc tả No8: random10ký tự gửi email và yêu cầu đổi lại trong Hồ sơ; chuyển sang reset link sẽ cần nhóm chấp thuận thay đặc tả, không tự đổi trong đợt nghiệm thu. Rate limit hiện theo session, không tuyên bố là rate limiter theo IP/production.

No10 B, No13/No18 C chưa có trong remote main/feat/b-categories; giữ đường dẫn/interface và tài liệu bàn giao, không viết thay. Không dùng sự thiếu tích hợp này để đổi kết quả test A đã đạt thành FAIL, nhưng không kết luận cả nhóm COMPLETE.

## Giới hạn còn lại và PR

Chỉ BLOCK06 và phụ thuộc BLOCK09 còn mở. PR #1 tiếp tục Draft, chưa yêu cầu dtai168 review vì email bắt buộc chưa đạt. Không merge main. Config thật, CA/runtime, DB/mailbox, log và dữ liệu cá nhân không commit; chỉ mã test, script, metadata và screenshot fixture được bàn giao.

## X?c minh GitHub sau push

GitHub API x?c nh?n PR #1 t?i commit m?/b?ng ch?ng `00abcabf32add7a66fd83149432756d022af08aa`: **mergeable=true, mergeable_state=clean, draft=true**; base main gi? `7761dfd2202604094bcb8c72ed14af6477dba08b`. Nh?nh A ???c fast-forward t? nh?nh th? r?i push b?nh th??ng. Main/B kh?ng thay ??i. B `dtai168` ?? x?c minh, ch?a y?u c?u review v? BLOCK06 ch?a ho?n t?t. C?c c?p nh?t b?o c?o sau snapshot n?y kh?ng thay m? s?n ph?m ho?c test ?? ki?m ch?ng. Backup local gi? nguy?n; kh?ng force push, approve ho?c merge main.
