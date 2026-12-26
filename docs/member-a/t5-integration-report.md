# Nghiệm thu và tích hợp T5 của thành viên A

Ngày 26/12/2026 · Nhánh `feat/a-t5-home-integration` · [Issue #3](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/issues/3) · [Draft PR #4](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/4) vào `Dev`

**Kết luận** — Có thể demo riêng luồng tài khoản với Mailpit. Chưa nghiệm thu toàn hệ thống. Cần ghép T5, xử lý tám ca lỗi ở B/C và chạy lại trên Dev. Báo cáo này dùng mã ứng dụng `fbcc8f7` và bộ test `7df8054f1e166178cddfc043902e1f876e081daf`. Bản nền Dev là `ec62133`. Không cộng kết quả từ tháng 12 trước đợt này.

## Đối chiếu 18 màn hình

DONE áp dụng cho luồng đã kiểm tra trong phạm vi ghi rõ. PARTIAL còn thiếu nghiệp vụ hoặc tích hợp. MISSING là chưa có màn hình trong nhánh A, dù có thể có mã ở nhánh khác. BLOCKED và NOT TESTED dùng khi thiếu điều kiện hoặc chưa kiểm thử. Cột bằng chứng chỉ ghi những gì đã kiểm tra.

| No | Phụ trách | Màn hình | Trạng thái | Bằng chứng và phần còn thiếu |
|---|---|---|---|---|
| 1 | A, C thống kê | Login và Home | PARTIAL | Hai vai trò, quên mật khẩu, đăng xuất, F5, truy cập trái quyền và 8 liên kết Admin đạt. Thiếu tổng quan và liên kết No17–18 |
| 2 | B | Tìm thể loại | DONE | E2E13 tìm, hủy xóa và xóa thể loại thử |
| 3 | B | Thêm thể loại | DONE | API validate, tạo và luồng ba bước trên Edge |
| 4 | B | Sửa thể loại | DONE | Mở đúng ID, đổi thứ tự, xác nhận và lưu qua Vue |
| 5 | B | Kho sách | DONE | CATALOG tìm sách, đối chiếu tồn, xóa bản thử qua API. Chưa kiểm tra popup ảnh lớn |
| 6 | B | Thêm sách | DONE | CATALOG tạo mới không ảnh, kiểm tra tồn bằng API |
| 7 | B | Sửa sách | DONE | CATALOG sửa từ 2 lên 3 cuốn, đối chiếu API. Chưa thử cạnh tranh với mượn |
| 8 | A, B phụ trách sửa | Quản lý bạn đọc | PARTIAL | Tìm 4 trường, lọc, thứ tự, phân trang, khóa, mở, xóa, reset đạt. Nút sửa chờ No10 |
| 9 | A | Thêm bạn đọc | DONE | Nhập, quay lại giữ ảnh, xác nhận, chặn trùng và đăng nhập ngay |
| 10 | B | Sửa bạn đọc | MISSING | API riêng cập nhật tên nhưng bỏ qua mật khẩu. Chưa có trên A |
| 11 | C | Mượn sách | PARTIAL | Đạt ca cuốn cuối, hết sách và giới hạn. Sai ở quá hạn và trùng đầu sách. Thiếu bước xác nhận |
| 12 | C | Sổ cái | PARTIAL | Trả lặp, gia hạn sai điều kiện bị chặn. Thiếu bốn nhóm quá hạn và điều hướng trang |
| 13 | C | Lịch sử | PARTIAL | Hai tổng hợp khớp SQL. Thiếu lọc độc lập và chi tiết |
| 14 | A | Tự đăng ký | DONE | Ba bước, trùng email, đăng ký lại khi hết hạn, SMTP Mailpit và rollback |
| 15 | A | Kích hoạt | DONE | Token sai, hết hạn, dùng lại bị chặn. Link 24 giờ có bước xác nhận POST |
| 16 | A | Hồ sơ | DONE | Kiểm tra chủ sở hữu, trường cố định, giữ và thay ảnh, cập nhật header, đổi mật khẩu và thu hồi phiên khác |
| 17 | B | Tra cứu công khai | MISSING | GET nhánh riêng trả 401 cho khách. Chưa có trên A |
| 18 | C | Sách của tôi | MISSING | API riêng lọc đúng chủ. UI và tổng quan chưa ghép vào A |

## Phạm vi và đóng góp của A

| Checklist | Khối lượng | Nội dung đã làm và kiểm tra |
|---|---:|---|
| No1 | 3 BB | Dùng chung đăng nhập và tám ô Admin từ PR #4. Sửa trường hợp chọn Admin bỏ qua users. Tên dài không đẩy menu ra ngoài màn hình. Chờ liên kết và tổng quan |
| No8 | 2 BB | Đóng hộp thoại khi có lỗi, tải lại trạng thái khi tranh chấp, tách lỗi tải khỏi danh sách rỗng. Reset dùng đúng 10 ký tự hoa, thường, số. Chờ No10 |
| No9 | 1 BB | Kiểm tra phía Vue và PHP, giữ ảnh khi sửa lại, loại truy vấn kiểm tra trùng lặp thừa khi tạo |
| No14 | 2 BB | Chia sẻ kiểm tra tên, email, mật khẩu và ảnh với No9. Gửi thư bằng curl SMTP, xử lý lỗi gửi |
| No15 | 1 BB | Cho thử lại khi xác nhận CSRF lỗi. Không đưa token vào JSON trả về |
| No16 | 2 BB | Kiểm tra dữ liệu trong form, ưu tiên thông tin từ session, dọn ảnh sau giao dịch và đồng bộ tên với header |
| Batch | 1 NC | Kiểm tra CLI, chặn HTTP, khóa chống chạy chồng, tài khoản hoạt động/bị khóa/có lịch sử, ảnh và log. Không bật lịch thật |

11 BB và 1 NC là **khối lượng được giao**. Không phải điểm giảng viên đã chấm. A thực hiện tích hợp điều hướng, mã tài khoản, bộ hồi quy và review. Kho sách, sửa bạn đọc, tra cứu thuộc B. Nghiệp vụ lưu thông, No18 và số liệu tổng quan thuộc C.

### Luồng dữ liệu và quy ước

Vue Router kiểm tra phiên qua store và `auth.php?action=me`. API client gửi cookie, lấy CSRF khi ghi. Controller PHP kiểm tra phương thức, vai trò và dữ liệu. Model dùng PDO với prepared statement. Vue nhận JSON theo `success/code/message/data/errors`. Sai phiên trả 401, sai vai trò 403, CSRF có trường lỗi riêng. PHP phân biệt hai khóa session, kiểm tra lại trạng thái, `auth_version` và luân chuyển ID phiên.

Dùng mật khẩu 8–32 ký tự có chữ và số theo đề, giữ giới hạn bcrypt 72 byte và từ chối ký tự điều khiển. Chính sách cũ yêu cầu thêm chữ hoa, thường và ký tự đặc biệt được thay thế. Quên mật khẩu chỉ bật cờ cho tài khoản hoạt động, giới hạn 5 lần trong 10 phút mỗi phiên. Thủ thư xử lý dưới khóa dòng. Nếu gửi lỗi, giao dịch phục hồi cờ và hash. Tài khoản do thủ thư thêm hoạt động ngay. Tự đăng ký mặc định loại 1, chưa có mã và chờ kích hoạt.

Không sửa schema dùng chung. MySQL có 6 PK, 7 UNIQUE, 5 FK với DELETE RESTRICT. Seed có 11 phiếu, 8 chưa trả. Thử migration trên bản riêng chưa có auth_version, thêm cột thành công, chạy lại không thay đổi, giữ tài khoản bị khóa. Không chạy seed lên DB nhóm.

## Kết quả kiểm thử

[Danh sách mã ca thử và trạng thái](evidence/t5-results.json) chỉ chứa kết quả đã lọc. Không lưu dữ liệu tài khoản, thư hay session.

Windows, PHP CLI và HTTP 8.6.1 NTS, pdo_mysql, MySQL 8.4.13 cô lập trên 3317, Mailpit 1.35.1, Node 26.14.0, npm 11.21.3, Vue 3.5.47, Vue Router 4.6.5, Vite 6.4.6, Edge 134.0.3124.85 và Playwright 1.66.1. Máy cũng có Node 24.19.0, PHP XAMPP 8.1.25 và MariaDB 10.4.32. Cổng 3307 đã do container khác sử dụng.

| Nhóm | PASS | FAIL | BLOCKED | NOT RUN |
|---|---:|---:|---:|---:|
| API member-a / auth / registration | 73 + 37 + 58 | 0 | 0 | 0 |
| Store / router và SSR / đăng ký SSR | 8 + 15 + 5 | 0 | 0 | 0 |
| Batch riêng và log lỗi | 12 + 1 | 0 | 0 | 0 |
| Edge qua Vite | 26 | 0 | 0 | 0 |
| A trong t5-review.php | 3 | 0 | 0 | 0 |
| C No11–13 trên bản nền | 16 | 6 | 0 | 0 |
| C API No18 và tổng quan tại 50c6f03 | 4 | 0 | 0 | 0 |
| B kiểm tra độc lập API No10, No17 | 0 | 2 | 0 | 0 |
| Tích hợp đủ Vue và API trên Dev | 0 | 0 | 1 | 0 |
| SMTP Internet và lịch thật | 0 | 0 | 0 | 2 |

238 ca trong bộ A và hồi quy liên quan bao gồm cả ca thử thể loại, sách. Không cộng hai lần các lượt chạy lại. Tách riêng 20 PASS và 6 FAIL của C, 2 FAIL của B. `npm ci`, `npm run build`, `php -l` 38/38 và migration đạt, tính riêng. Package không khai báo script lint hoặc test. Bộ kiểm tra t5-review.php trả exit 1 do 6 FAIL. Không dùng kết quả SMTP Internet hay Scheduler của báo cáo cũ thay cho đợt này.

Edge thử 1366, 768 và 390 px. HOME02 mở tám liên kết ở cả ba chiều rộng rồi Back và F5. E2E kiểm tra Tab, Shift+Tab, Escape, Back/Forward sau logout, chặn nhấn lặp, trạng thái tải, rỗng và lỗi, ảnh, tên 100 ký tự, gửi và nhận qua Mailpit. Không ghi nhận lỗi console hoặc request bất thường trong lần cuối. Đã sửa cách chạy Vite khi stdout đóng và cho ca tìm sách chờ nút sẵn sàng cùng phản hồi có đúng từ khóa. Ảnh và log thử giữ riêng. Xem [hướng dẫn chạy lại](windows-setup.md) và [review C](review-member-c.md).

## Tích hợp và lỗi thuộc B

Đối chiếu bằng merge-base, log hai phía, diff tên và nội dung, merge-tree. Cả ba nhánh feat/t5 đều tách từ `dc6bcf7` so với Dev và A. Cây thay đổi thực tế nối tiếp nhau.

| Nhánh | So với Dev và A | Hướng tích hợp |
|---|---|---|
| A · PR #4 | Kế thừa Dev, ghép thử sạch | B review A trước khi nhóm ghép Dev |
| feat/t5-profile · 611ca22 | Không có thay đổi tệp so với cha, ghép thử sạch | No16 đã có trên nền, không cần chép lại |
| feat/t5-reader-book-search · f362a1c | 8 tệp khác từ điểm chung. Xung đột cả hai phía ở `final-api/app/controller/books.php` và `final-api/app/model/book.php` | B giữ CRUD, kiểm tra quyền ghi, upload và cách tính tồn của PR #2. Tách truy vấn tra cứu công khai, bổ sung ngày dự kiến có lại |
| feat/t5-my-loans-dashboard · 50c6f03 | Chứa cả thay đổi B, tổng 13 tệp và cùng hai xung đột. Riêng commit C thay đổi 7 tệp | Sau B chỉ lấy phần C còn thiếu qua PR. Giữ tám liên kết Admin và thêm khối thống kê bên dưới |
| integration/t5 · 8867186 cục bộ | Có 14 tệp khác Dev. So với A sau sửa còn xung đột `ReaderListView.vue` | Dùng tham khảo cách nối Sửa. Không đẩy nhánh thử hoặc chép đè bản A |

- **No10, mức cao**. Trên API `50c6f03` kế thừa nguyên phần B, đăng nhập thủ thư thử, gửi POST `readers.php?action=update&id=…` với tên và mật khẩu mới hợp lệ. HTTP 200 và tên đổi, nhưng password_verify vẫn nhận mật khẩu cũ và từ chối mật khẩu mới. Xem `controller/readers.php:30–34`, `model/reader.php:47–52` tại f362a1c. Nếu nhập mật khẩu cần băm và tăng auth_version, bỏ trống thì giữ nguyên. Bỏ giá trị mật khẩu thay thế trong validation.
- **No10, mức trung bình**. `ReaderEditView.vue:2–6` lưu trực tiếp, thiếu mật khẩu tùy chọn và bước xác nhận. Tái sử dụng trường và kiểm tra của No9 bằng chế độ sửa với avatar và mật khẩu tùy chọn. Khi B đã ghép, thay dòng chờ trong `ReaderListView.vue` bằng link tới `/admin/users/:id/edit`.
- **No17, mức cao**. Không gửi cookie, GET `books.php?availability=available` trên API riêng trả 401. Đề yêu cầu tra cứu công khai. Xem `controller/books.php:101` và `router/authRoutes.js:5` tại f362a1c. Dùng endpoint chỉ đọc công khai và giữ API quản trị có quyền. `BookSearchView.vue:3–5` cố định chỉ sách còn và trang 1, khiến không xem được sách hết để biết ngày có lại. Bổ sung bộ lọc, phân trang và chi tiết.
- Cần kiểm tra thủ công khi ghép `AppHeader.vue`, `UserHomeView.vue`, `AdminHomeView.vue`, `readers.php` và `reader.php` dù Git tự ghép được các tệp này. B khai báo No10, No17 trong authRoutes, C thêm No18 ở đó. Không khai báo lặp trong catalogRoutes hoặc loanRoutes. Chưa có thay đổi T5 trên router/index, api.js, auth.php, ReaderFields hay schema. Upload avatar có kiểm tra kích thước riêng khác helper bìa của B, tránh thay thế khi chưa kiểm thử.
- Sau A, B, C, chạy lại luồng tạo bạn đọc → tìm sách → mượn → gia hạn → trả → tồn kho và lịch sử trên Dev. A review C, B review A, C review B. Chỉ mở PR Dev vào main sau khi nhóm xác nhận kết quả.

## Kịch bản bảo vệ phần A

1. Dùng DB test mới và Mailpit. Đăng nhập thủ thư theo tài khoản mẫu trong README, mở tám ô, F5 và menu thời gian đăng nhập.
2. Tạo bạn đọc với ảnh. Quay lại sửa thông tin, xác nhận và đăng nhập ngay ở cửa sổ khác. Thử mở trang Admin bằng User.
3. Lọc theo mã, khóa rồi tải lại phiên bạn đọc. Mở khóa và đăng nhập lại. Thử xóa người đã có lịch sử để xem thông báo.
4. Tự đăng ký email thử, thử đăng nhập trước kích hoạt, mở thư Mailpit, xác nhận và thử lại link đã dùng.
5. Đổi tên, thay ảnh, kiểm tra header. Mở hai phiên rồi đổi mật khẩu ở một phiên. Tải lại phiên còn lại.
6. Gửi quên mật khẩu. Thủ thư lọc yêu cầu, cấp lại và kiểm tra nút biến mất. Nhận thư thử, đăng nhập và đổi mật khẩu. Không chiếu mật khẩu hay token lên màn hình.
7. Minh họa batch bằng `--dry-run` trên fixture. Chỉ áp dụng với ID thử đã xác minh. Kết thúc bằng giới hạn tích hợp và các ca lỗi đã ghi nhận.
