# Kết quả kiểm thử phần A

## Hồi quy sau hợp nhất main mới

Main `7761dfd2202604094bcb8c72ed14af6477dba08b` đã được merge giữ lịch sử vào nhánh thử; commit merge `3b501c4f316b0869ca576a28e7b36ffb28113d7a`. Backup A `4c591797aa6f1a0759768f727e2ba8a49655e52c` còn nguyên. Cả main mới và A cũ đều là ancestor. Đã xử lý 19 conflict sau đối chiếu từng file; không merge nhánh B mới. Chi tiết từng file, nguyên nhân và khác biệt B: [git-integration-report.md](git-integration-report.md).

Đã chạy lại đầy đủ: API158 ca trên mỗi runtime (Apache/PHP8.1 và PHP8.6, không cộng trùng), lint30 file mỗi runtime, unit/SSR27, E2E23 trên Edge với No2–No3, batch9, logging1 trên hai PHP, build Vue, migration hai lần và kiểm tra Git/HTTP. Scheduler có hai lần false failure trước khi sửa poller: `LastTaskResult=267009` (0x41301, đang chạy) trong khi State đã Ready. Script mới chờ lượt chạy mới và exit code cuối, ghi kết quả FAIL khi lỗi thay vì để lại JSON PASS cũ, luôn dừng/gỡ task fixture. Sau sửa, ba lần liên tiếp PASS/LastTaskResult0; task đã được gỡ. Không cộng các lần chạy lại vào tổng224.

App Password cũ đã bị chia sẻ theo thông tin người dùng: **không tái sử dụng trong đợt này**. Kết quả curl67/TLS0 là bằng chứng lịch sử, không phải một lượt AUTH mới. Hiện chờ chủ tài khoản thu hồi mật khẩu cũ, nhập App Password mới tại máy và xác nhận. Chưa gửi email Internet bằng credential cũ; chưa xác nhận inbox activation/reset. BLOCK06 tiếp tục BLOCKED.

`dtai168` được người dùng xác định là B và GitHub API xác minh là tác giả commit B `833e5c3`; quy ước B review A có trong assigne_list.md/CONVENTIONS.md. Chưa yêu cầu review và giữ Draft vì SMTP thật chưa hoàn tất. No10/13/18 chưa có; đây là BLOCK09 tích hợp toàn nhóm riêng. GitHub mergeability sau push được ghi ở cuối báo cáo khi xác minh xong.

Kết quả cuối được tạo từ các lần chạy lệnh thực tế trên Windows. Không cộng lặp một ca qua nhiều lần chạy.

**224 PASS / 0 FAIL / 2 BLOCKED** sau nghiệm thu blocker: 185 assertion cũ +23 Edge E2E +9 batch +1 Scheduler +1 log =219 assertion; thêm5 kiểm tra bổ sung. API chạy hai runtime không cộng lặp. [Chi tiết và screenshot](acceptance-report.md).

## API nghiệp vụ mới — DB thật, PHP thật, Vite proxy và SMTP Mailpit

| Test ID | Chức năng | Đầu vào | Kết quả mong đợi | Kết quả thực tế | Trạng thái |
|---|---|---|---|---|---|
| ENV01 | ENV | PHP/Vite/DB thật | GET me 401 | GET me 401 (assertion đạt) | PASS |
| SEC01 | SEC | POST login thiếu CSRF | 403 | 403 (assertion đạt) | PASS |
| AUTH01 | AUTH | Admin seed | 200 | 200 (assertion đạt) | PASS |
| SEC02 | SEC | Session fixation | Cookie ID được quay sau login | Cookie ID được quay sau login (assertion đạt) | PASS |
| READ01 | READ | Guest GET readers | 401 | 401 (assertion đạt) | PASS |
| READ02 | READ | Admin GET readers | 200 + 10 dòng/trang | 200 + 10 dòng/trang (assertion đạt) | PASS |
| READ03 | READ | Filter status=0 | Chỉ pending | Chỉ pending (assertion đạt) | PASS |
| READ04 | READ | type=2, page size20 | Chỉ sinh viên | Chỉ sinh viên (assertion đạt) | PASS |
| READ05 | READ | status[]=1 | 422 | 422 (assertion đạt) | PASS |
| SEC03 | SEC | SQL injection từ khóa | 200 không lộ lỗi SQL | 200 không lộ lỗi SQL (assertion đạt) | PASS |
| SEC04 | SEC | SQL injection login | 401 | 401 (assertion đạt) | PASS |
| READ06 | READ | User GET readers | 403 | 403 (assertion đạt) | PASS |
| SEC05 | SEC | User POST khóa tài khoản | 403 | 403 (assertion đạt) | PASS |
| SEC06 | SEC | Admin POST lock thiếu CSRF | 403 + không đổi status | 403 + không đổi status (assertion đạt) | PASS |
| SEC07 | SEC | Origin ngoài allowlist | 403 | 403 (assertion đạt) | PASS |
| READ07 | READ | Khóa pending | 409 | 409 (assertion đạt) | PASS |
| READ08 | READ | Khóa active | 200 | 200 (assertion đạt) | PASS |
| READ09 | READ | Phiên bị khóa | me 401 | me 401 (assertion đạt) | PASS |
| READ10 | READ1 | Khóa lặp | 409 | 409 (assertion đạt) | PASS |
| READ11 | READ11 | Mở khóa | 200 | 200 (assertion đạt) | PASS |
| CREATE01 | CREATE | Thiếu avatar bắt buộc | 422 | 422 (assertion đạt) | PASS |
| CREATE02 | CREATE | No9 validation | 200 không insert | 200 không insert (assertion đạt) | PASS |
| CREATE03 | CREATE | Mã sai định dạng | 422 | 422 (assertion đạt) | PASS |
| CREATE04 | CREATE | Phân loại giả | 422 | 422 (assertion đạt) | PASS |
| CREATE05 | CREATE | Mô tả trống | 422 | 422 (assertion đạt) | PASS |
| CREATE06 | CREATE | Admin thêm bạn đọc thật | 201 | 201 (assertion đạt) | PASS |
| CREATE07 | CREATE | Tài khoản admin thêm | Active/type/code đúng | Active/type/code đúng (assertion đạt) | PASS |
| CREATE08 | CREATE | Trùng mã/email | 422 | 422 (assertion đạt) | PASS |
| CREATE09 | CREATE | Login tài khoản mới | 200 | 200 (assertion đạt) | PASS |
| PROFILE01 | PROFILE | Admin đọc profile | 403 | 403 (assertion đạt) | PASS |
| PROFILE02 | PROFILE | User profile id của người khác | Chỉ trả chính mình | Chỉ trả chính mình (assertion đạt) | PASS |
| PROFILE03 | PROFILE | Tên trống | 422 | 422 (assertion đạt) | PASS |
| PROFILE04 | PROFILE | Đổi tên/avatar + id/email/role giả | 200, chỉ chính mình | 200, chỉ chính mình (assertion đạt) | PASS |
| PROFILE05 | PROFILE | Field quyền/email không được sửa | Bất biến | Bất biến (assertion đạt) | PASS |
| PROFILE06 | PROFILE | Header state | me tên mới | me tên mới (assertion đạt) | PASS |
| PROFILE07 | PROFILE | Mật khẩu hiện tại sai | 422 | 422 (assertion đạt) | PASS |
| PROFILE08 | PROFILE | Mật khẩu mới yếu | 422 | 422 (assertion đạt) | PASS |
| PROFILE09 | PROFILE | Mật khẩu không đổi | 422 | 422 (assertion đạt) | PASS |
| PROFILE10 | PROFILE1 | Đổi mật khẩu thật | 200 + quay session ID | 200 + quay session ID (assertion đạt) | PASS |
| PROFILE11 | PROFILE11 | Password cũ | 401 | 401 (assertion đạt) | PASS |
| PROFILE13 | PROFILE13 | Phiên khác sau đổi mật khẩu | 401 | 401 (assertion đạt) | PASS |
| PROFILE12 | PROFILE12 | Password mới | 200 | 200 (assertion đạt) | PASS |
| FORGOT01 | FORGOT | Email có/không tồn tại | Cùng thông báo | Cùng thông báo (assertion đạt) | PASS |
| FORGOT02 | FORGOT | Email sai định dạng | 422 | 422 (assertion đạt) | PASS |
| FORGOT03 | FORGOT | Email chưa kích hoạt | Không bật cờ | Không bật cờ (assertion đạt) | PASS |
| FORGOT04 | FORGOT | Lần thứ 6 trong 10 phút | 429 | 429 (assertion đạt) | PASS |
| RESET01 | RESET | Filter reset requests | Bao gồm yêu cầu mới | Bao gồm yêu cầu mới (assertion đạt) | PASS |
| RESET02 | RESET | SMTP lỗi | 503 + rollback hash/cờ | 503 + rollback hash/cờ (assertion đạt) | PASS |
| RESET03 | RESET | Reset gửi SMTP local | 200 + cờ tắt + hash mới | 200 + cờ tắt + hash mới (assertion đạt) | PASS |
| RESET07 | RESET | Phiên cũ sau reset | 401 | 401 (assertion đạt) | PASS |
| RESET04 | RESET | Mật khẩu email sinh ngẫu nhiên | 10 ký tự, hash đúng, API không lộ | 10 ký tự, hash đúng, API không lộ (assertion đạt) | PASS |
| RESET05 | RESET | Xử lý reset lặp | 409 | 409 (assertion đạt) | PASS |
| RESET06 | RESET | Login password được gửi | 200 | 200 (assertion đạt) | PASS |
| DELETE01 | DELETE | Bạn đọc đang mượn | 409 | 409 (assertion đạt) | PASS |
| DELETE02 | DELETE | Bạn đọc có lịch sử đã trả | 409 | 409 (assertion đạt) | PASS |
| DELETE03 | DELETE | Bạn đọc mới chưa có lịch sử | 200 + xóa avatar | 200 + xóa avatar (assertion đạt) | PASS |
| DELETE04 | DELETE | Avatar sau xóa | Không còn tệp | Không còn tệp (assertion đạt) | PASS |
| BREG01 | BREG | Admin GET categories | 200 | 200 (assertion đạt) | PASS |
| BREG02 | BREG | User GET categories | 403 | 403 (assertion đạt) | PASS |
| BATCH01 | BATCH | Dry run ID fixture hết hạn | Giữ nguyên DB | Giữ nguyên DB (assertion đạt) | PASS |
| BATCH02 | BATCH | Apply chỉ ID fixture hết hạn | Xóa 1 fixture | Xóa 1 fixture (assertion đạt) | PASS |
| BREG03 | BREG | No3 validate | 200 | 200 (assertion đạt) | PASS |
| BREG04 | BREG | No3 create | 201 | 201 (assertion đạt) | PASS |
| BREG05 | BREG | No2 delete | 200 | 200 (assertion đạt) | PASS |
| AUTH02 | AUTH | Profile sau logout | 401 | 401 (assertion đạt) | PASS |

## Hồi quy và logic Vue

API auth/registration dùng PHP/DB/Mailpit thật; test store và router/SSR dùng HTTP giả lập hoặc Vue memory router, không phải browser test. Mã test chi tiết trong thư mục tests; không đưa mật khẩu/cookie/token vào bảng.

| Test ID / assertion | Nhóm | Đầu vào | Mong đợi | Thực tế | Trạng thái |
|---|---|---|---|---|---|
| B01 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| C01 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| A01 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| A02 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| A03 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| A04 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| A05 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| A06 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| T01-types | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| T02-password-spaces | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| A07 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| T06-cookie | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| T07-role-ignored | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| B02 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| C03 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| E04 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| B05 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| B06 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| B07 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| A08 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| A14 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| B03 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| C02 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| B08 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| A09 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| A10 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| A11 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| T08-invalid-status | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| B09 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| A12 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| A13 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| B10 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| T03-method | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| T04-action | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| T05-no-secrets | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| E02 | auth | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-empty-name | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-empty-email | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-email-format | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-name-long | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-email-long | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-password-empty | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-too-short | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-too-long | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-no-upper | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-no-lower | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-no-digit | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-no-special | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-space-not-special | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-control-char | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-no-confirm | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-wrong-confirm | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-type-array | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-type-name | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-type-email | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-type-confirm | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-validate-no-write | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-created | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-server-owned-fields | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-hashed-password | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-token-expiry | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-no-secret-response | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-no-auto-login | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-unactivated-login | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-duplicate-email | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-smtp-delivery | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-activate-method | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-invalid-token | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-unknown-token | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-activation | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-token-cleared | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-one-use-token | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-login-after-activation | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-me-after-registration | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-avatar-validation | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-avatar-save | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-avatar-random-name | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-avatar-mime | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-avatar-extension | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-avatar-size | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-expired-token | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-replace-expired-registration | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-remove-expired-avatar | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-old-token-invalid-after-replace | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-smtp-failure | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-smtp-failure-rollback | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-password-not-trimmed | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-rate-limit-0 | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-rate-limit-1 | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-rate-limit-2 | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-rate-limit-3 | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-rate-limit-4 | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| R-rate-limit-5 | registration | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| STORE01 initialization/cache/concurrent requests | store | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| STORE02 expired session | store | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| STORE03 server error distinguished | store | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| STORE04 logout failure retains account | store | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| STORE05 invalid logout response retains account | store | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| STORE06 stale me cannot overwrite login | store | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| STORE07 successful logout clears account | store | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| STORE08 network error distinguished | store | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| UI-SSR01 link login → register | registration-ssr | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| UI-SSR02 registration fields rendered | registration-ssr | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| UI-SSR03 password rules, masked input, return link | registration-ssr | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| UI-SSR04 invalid activation link | registration-ssr | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| UI-SSR05 activation requires confirmation, token not rendered | registration-ssr | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| ROUTER01 guest protected page | router-ssr | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| ROUTER02 User → Admin denied | router-ssr | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| ROUTER03 User → own profile | router-ssr | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| ROUTER09 logged-in reader registration → profile | router-ssr | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| ROUTER04 Admin → User denied | router-ssr | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| ROUTER05 Admin create reader | router-ssr | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| ROUTER06 expired session on navigation | router-ssr | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| ROUTER07 login no redirect loop | router-ssr | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| ROUTER08 offline → login with connection reason | router-ssr | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| UI01 XSS escaped in inputs/textarea | router-ssr | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| UI02 list filters/new-reader link | router-ssr | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| UI03 No9 fields/confirmation | router-ssr | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| UI04 forgot-password workflow wording | router-ssr | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |
| UI05 profile header link | router-ssr | Fixture theo assertion trong test | Hợp đồng HTTP/state/render tương ứng | Assertion đã chạy đạt | PASS |

## Kiểm tra bổ sung đã chạy

| ID | Nội dung | Đầu vào | Mong đợi | Thực tế | Trạng thái |
|---|---|---|---|---|---|
| CHECK01 | Production build | Node26.14.0 / Vue3.5.47 / Vite | Exit0 | Build thành công | PASS |
| CHECK02 | PHP syntax | PHP8.1.25 và PHP8.6.1, toàn bộ file liên quan | Không lỗi cú pháp | Lint toàn bộ file liên quan đạt | PASS |
| CHECK03 | Migration idempotent | Chạy lại migrate-member-a.php | Không thay dữ liệu/cột trùng | already exists; no changes | PASS |
| CHECK04 | Git diff | git diff --check | Không lỗi whitespace | Exit0 | PASS |
| CHECK05 | Môi trường HTTP | Apache8080/PHP8086, DB3307, Mailpit1025/8025 | HTTP/DB/mail hoạt động | API và SMTP local thực tế đạt | PASS |

## Tình trạng BLOCK01–BLOCK10 sau nghiệm thu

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

Tổng **224 PASS / 0 FAIL / 2 BLOCKED**. Trạng thái blocker là tổng hợp, không cộng lại các test đã tính. Phần A độc lập PARTIAL do SMTP; tích hợp toàn nhóm PARTIAL. Xem acceptance-report.md cho 34 assertion mới và bằng chứng thực tế.

## Những lỗi đã phát hiện và sửa

- Sau merge: Scheduler poller từng đọc kết quả tạm 0x41301 là lỗi; đã sửa, ba lượt thử liên tiếp đạt. Hai lỗi harness trước sửa không được giấu hoặc cộng thành ca PASS mới.

- Build ban đầu báo thẻ option sai ở form bộ lọc và ReaderFields; đã sửa và build lại đạt.
- Fixture No2/No3 ban đầu chứa chữ thường trái quy tắc B; sửa fixture sang mã in hoa, giữ nguyên validation nghiệp vụ B, hồi quy đạt.
- SMTP lỗi được tạo có chủ đích để kiểm tra rollback; log lỗi gửi mail là kết quả mong đợi, không phải crash PHP.
- Migration chạy lại không thay DB. Test tự dọn fixture/ảnh/phiếu/email của mình; không xóa dữ liệu tài khoản cá nhân.

Log máy cục bộ tại .runtime/final-*.log và JSON kết quả (ignored). Bảng này là bằng chứng đã loại bỏ email cá nhân, password, cookie, session/activation token.

## X?c minh GitHub sau push

GitHub API x?c nh?n PR #1 t?i commit m?/b?ng ch?ng `00abcabf32add7a66fd83149432756d022af08aa`: **mergeable=true, mergeable_state=clean, draft=true**; base main gi? `7761dfd2202604094bcb8c72ed14af6477dba08b`. Nh?nh A ???c fast-forward t? nh?nh th? r?i push b?nh th??ng. Main/B kh?ng thay ??i. B `dtai168` ?? x?c minh, ch?a y?u c?u review v? BLOCK06 ch?a ho?n t?t. C?c c?p nh?t b?o c?o sau snapshot n?y kh?ng thay m? s?n ph?m ho?c test ?? ki?m ch?ng. Backup local gi? nguy?n; kh?ng force push, approve ho?c merge main.
