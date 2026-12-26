# Nghiệm thu xử lý blocker phần A — cập nhật 22/12/2026

> Kết quả lịch sử. Xem [đợt T5 ngày 26/12/2026](t5-integration-report.md) để biết phiên bản, điều kiện mật khẩu, các ca đã chạy và phần còn chờ tích hợp.

## Hồi quy sau hợp nhất main mới

Main `7761dfd2202604094bcb8c72ed14af6477dba08b` đã được merge giữ lịch sử vào nhánh thử; commit merge `3b501c4f316b0869ca576a28e7b36ffb28113d7a`. Backup A `4c591797aa6f1a0759768f727e2ba8a49655e52c` còn nguyên. Cả main mới và A cũ đều là ancestor. Đã xử lý 19 conflict sau đối chiếu từng file; không merge nhánh B mới. Chi tiết từng file, nguyên nhân và khác biệt B: [git-integration-report.md](git-integration-report.md).

Đã chạy lại đầy đủ: API158 ca trên mỗi runtime (Apache/PHP8.1 và PHP8.6, không cộng trùng), lint30 file mỗi runtime, unit/SSR27, E2E23 trên Edge với No2–No3, batch9, logging1 trên hai PHP, build Vue, migration hai lần và kiểm tra Git/HTTP. Scheduler có hai lần false failure trước khi sửa poller: `LastTaskResult=267009` (0x41301, đang chạy) trong khi State đã Ready. Script mới chờ lượt chạy mới và exit code cuối, ghi kết quả FAIL khi lỗi thay vì để lại JSON PASS cũ, luôn dừng/gỡ task fixture. Sau sửa, ba lần liên tiếp PASS/LastTaskResult0; task đã được gỡ. Không cộng các lần chạy lại vào tổng224.

App Password mới đã được cấu hình trực tiếp tại máy và không ghi vào báo cáo. `smtp-connect.php` đạt `connected=true`, `curl_code=0`, `tls_verify_result=0`. `smtp-live.php` đã gửi activation và reset qua Gmail; người nhận xác nhận đã nhận cả hai thư, bấm liên kết activation và đăng nhập bằng mật khẩu mới. DB acceptance ghi `status=1`, `activation_token=NULL`, `reset_requested=0`, `auth_version=2`. BLOCK06 PASS.

`dtai168` được người dùng xác định là B và GitHub API xác minh là tác giả commit B `833e5c3`; quy ước B review A có trong assigne_list.md/CONVENTIONS.md. SMTP thật đã hoàn tất; PR vẫn Draft và chưa yêu cầu review khi chưa có sự đồng ý của người dùng. No10/13/18 chưa có; đây là BLOCK09 tích hợp toàn nhóm riêng.

**224 PASS / 0 FAIL / 1 BLOCKED**. Trong đó 219 assertion có mã và 5 kiểm tra bổ sung. Không cộng lặp 158 API assertion khi chạy lại trên hai runtime; BLOCK09 là phụ thuộc tích hợp, không cộng thêm lần nữa vào số PASS.

**Phần A độc lập: PASS**; SMTP Internet đã xác thực và người nhận đã xác nhận activation/reset. **Tích hợp toàn nhóm: PARTIAL** do No10 của B, No13/18 của C. PR #1 giữ Draft; không tự merge hoặc báo Ready khi chưa có sự đồng ý của người dùng.

## Tình trạng blocker

| Blocker | Trạng thái mới | Bằng chứng |
|---|---|---|
| BLOCK01 | PASS | Edge thật: login/logout, session, sai quyền, reload, Back/Forward |
| BLOCK02 | PASS | No8 search/filter/paging, modal; No9 ba bước, upload và chống submit lặp |
| BLOCK03 | PASS | Profile upload/name/header, password change, phiên khác bị thu hồi |
| BLOCK04 | PASS | Desktop1366, tablet768, mobile390; không tràn ngang; Tab/Escape/focus |
| BLOCK05 | PASS | Không pageerror/console.error ngoài HTTP lỗi nghiệp vụ mong đợi, không 5xx bất thường/requestfailed |
| BLOCK06 | PASS | Gmail STARTTLS/AUTH đạt; người nhận xác nhận activation/reset và đăng nhập mật khẩu mới; DB token/version đã kiểm tra |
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

## SMTP Internet — PASS

`smtp-connect.php` đạt `connected=true`, `curl_code=0`, `tls_verify_result=0`. `smtp-live.php` đã gửi activation và reset qua Gmail; người nhận xác nhận đã nhận cả hai thư, bấm liên kết activation và đăng nhập bằng mật khẩu mới. Không ghi credential/token vào báo cáo.

Credential mới đã được xác nhận tại máy; giữ nguyên TLS verification. Helper smtp-live.php dùng DB acceptance và link Apache8080, không in token/password, xóa bản sao config trong finally. Người nhận đã xác nhận cả thư activation/reset và đăng nhập bằng mật khẩu mới.

## Rà soát bảo mật và PR

Đã đọc lại thay đổi PR #1 (53 file trước đợt này); không có review/comment mới tại thời điểm kiểm tra API. Prepared statements/IDOR/session version/CSRF/status/token TTL-single-use/avatar whitelist+MIME+random filename tiếp tục được test. CORS bổ sung cùng-origin cho Apache, vẫn có allowlist cho devserver; origin ngoài bị từ chối. Modal A được sửa focus/trapTab/Escape và khôi phục focus, có E2E.

Exception logging chỉ ghi loại lỗi/tên file/dòng, không message/trace/arguments; LOG01 kiểm tra sentinel bí mật không xuất hiện trong JSON, stderr hoặc log. Reset password vẫn theo đặc tả No8: random10ký tự gửi email và yêu cầu đổi lại trong Hồ sơ; chuyển sang reset link sẽ cần nhóm chấp thuận thay đặc tả, không tự đổi trong đợt nghiệm thu. Rate limit hiện theo session, không tuyên bố là rate limiter theo IP/production.

No10 B, No13/No18 C chưa có trong remote main/feat/b-categories; giữ đường dẫn/interface và tài liệu bàn giao, không viết thay. Không dùng sự thiếu tích hợp này để đổi kết quả test A đã đạt thành FAIL, nhưng không kết luận cả nhóm COMPLETE.

## Giới hạn còn lại và PR

Chỉ phụ thuộc BLOCK09 còn mở. PR #1 tiếp tục Draft; không tự chuyển Ready, approve hoặc merge. Config thật, CA/runtime, DB/mailbox, log và dữ liệu cá nhân không commit; chỉ mã test, script, metadata và screenshot fixture được bàn giao.

## X?c minh GitHub sau push

GitHub PR #1 remains mergeable/clean and Draft per the prior snapshot; no force-push, approve, or merge was performed.
