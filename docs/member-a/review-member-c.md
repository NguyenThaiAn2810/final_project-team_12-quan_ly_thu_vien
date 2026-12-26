# Review chéo T5 của A đối với phần C

Ngày 26/12/2026 · [Issue #3](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/issues/3) · [PR #4](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/4)

Kiểm tra No11–13 trên mã ứng dụng `fbcc8f7`. Model và controller lưu thông giống `f072ee4`. Chạy thêm hai API của No18 và tổng quan trực tiếp từ `50c6f03` trên cổng 8088. Không ghép hai nhánh. Các đường dẫn dưới đây tính từ `final-api/app/` hoặc `final-frontend/src/views/`.

## Lỗi đã tái hiện

| Mức độ và vị trí | Cách tái hiện | Mong đợi | Thực tế | Đề xuất cho C |
|---|---|---|---|---|
| Cao · No11 · `model/loan.php:8–26` | Giáo viên có phiếu chưa trả quá hạn 2 ngày, dưới giới hạn, chọn sách khác còn 6 cuốn | Từ chối, báo số phiếu quá hạn, giữ tồn 6 | HTTP 201, tồn còn 5 | Sau khi khóa bạn đọc, đếm phiếu mở có hạn trước CURDATE(). Kiểm tra khi xác nhận và lặp lại trước khi ghi |
| Cao · No11 · `model/loan.php:8–26` | Giáo viên chưa quá hạn, mượn lại đầu sách đang giữ, còn 5 cuốn | Từ chối và giữ tồn 5 | HTTP 201, tồn còn 4 | Kiểm tra cặp user_id và book_id có ngày trả NULL trong cùng giao dịch. Giữ khóa sách và bạn đọc |
| Cao · No12 · `model/loan.php:41–44`, `loans/LoanLedgerView.vue:3–7` | Chọn lọc quá hạn hoặc gọi GET loans.php với status=overdue và từng overdue_group | Chỉ phiếu mở, chia 1–3, 4–7, 8–14, trên 14 ngày | Không có bộ chọn. Cả 4 truy vấn trả tổng 31, SQL đối chứng lần lượt 2, 1, 1, 1 | Thống nhất tham số, lọc DATEDIFF trước COUNT và phân trang, kiểm tra biên 3/4, 7/8, 14/15 |

`overdue_group` là tham số thử đề xuất. Mã hiện chỉ xử lý `open` và `returned`. Số 31 gồm 11 phiếu seed và các phiếu tạo trong lượt kiểm tra, kể cả hai phiếu sai ở No11. Ca test so sánh ID với SQL tại thời điểm chạy, không cố định tổng. Tệp [t5-review.php](../../tests/acceptance/t5-review.php) dọn các dòng tạo riêng trong finally. Sau sửa cần chạy lại cả bộ, không đổi kỳ vọng để che lỗi.

## Đối chiếu mã và giao diện

| Mức độ và vị trí | Cách kiểm tra và kết quả | Yêu cầu còn thiếu và hướng xử lý |
|---|---|---|
| Cao · No11 · `loans/LoanBorrowView.vue:3–6`, `controller/loans.php:25–30` | Mở lập phiếu thấy hai ô ID và ghi chú. Submit ghi ngay, server tự chọn hạn tối đa | Tìm theo bạn đọc và sách, cho chọn hạn ngắn hơn, giới hạn ghi chú 500 ký tự, hiện kệ, xác nhận và hoàn tất. Dùng chung hàm kiểm tra quy định lúc xác nhận và lưu |
| Trung bình · No12 · `loans/LoanLedgerView.vue:3–7` | Mở sổ cái thấy từ khóa và trạng thái, nút gia hạn hiện cả khi hết lượt hoặc quá hạn. Có biến trang nhưng thiếu điều hướng | Bổ sung lọc ngày, tình trạng và ISBN, phân trang, xác nhận trả và gia hạn, ẩn hành động sai điều kiện |
| Trung bình · No13 · `loans/LoanHistoryView.vue:104` trở đi, `model/ledger_history.php:12` | Chọn hai chế độ. Tìm sách và bạn đọc dùng chung một từ khóa. Truy vấn theo ID vẫn trả tổng hợp | Cho lọc độc lập. Bổ sung danh sách phiếu chi tiết, popup là phần nâng cao |
| Trung bình · No18 · `50c6f03`, `loans/MyLoansView.vue:2–4`, `controller/my_loans.php:4` | Mã yêu cầu trang đầu 20 dòng, sắp ngày mượn giảm dần, mọi phiếu mở có nút gia hạn | Thẻ hạn mức, quá hạn và hạn gần nhất. Sắp phiếu mở theo hạn, lịch sử theo ngày trả giảm dần, 10 dòng/trang. Chỉ cho gia hạn hợp lệ sau xác nhận |
| Trung bình · Tổng quan · `50c6f03`, `auth/AdminHomeView.vue:4–21`, `controller/dashboard.php:4` | API có số tổng đúng. Mã Vue đặt chung một ô trong lưới, chưa hiển thị lỗi tải | Tách 4 thẻ dưới 8 liên kết, thêm link sang sổ cái đã lọc, bảng 5 phiếu quá hạn lâu nhất và thông báo lỗi |

Các nhận xét giao diện No18 và tổng quan dựa trên mã nhánh riêng. Chưa chạy hai màn hình đó trong Vue tích hợp.

## Bằng chứng kiểm thử

- MySQL 8.4.13 có `loan_rules` cho GV 10 cuốn / 30 ngày và SV 5 cuốn / 14 ngày. Cả hai cộng 7 ngày một lần. Model đọc cả bốn giá trị từ bảng. Chưa có helper `loan_rule.php` riêng.
- Hai tài khoản thủ thư trên hai PHP server và hai cookie jar độc lập gửi đồng thời qua curl_multi. Cuốn cuối cho kết quả 201 và 409, tổng một phiếu, tồn 0. Thử tiếp khi hết sách bị chặn. Đây là kiểm thử đồng thời ở API.
- Đối chiếu tồn qua books.php khi mượn, đạt giới hạn, gia hạn, trả và trả lặp. Cố ý dùng ID thủ thư không tồn tại trên fixture gây lỗi khóa ngoại. Model rollback, không còn giao dịch mở, số phiếu và tồn giữ nguyên.
- Gia hạn sai chủ trả 403. Phiếu đã trả, quá hạn, hết lượt và trả lặp trả 409. Tổng hợp theo sách và bạn đọc khớp COUNT, SUM phiếu mở và trả muộn.
- Trên API nhánh C, truyền thêm ID bạn đọc khác không làm thay đổi danh sách của phiên. Đối chiếu riêng phiếu mở, đã trả, quyền hai vai trò và 5 giá trị tổng quan với SQL.
- Kết quả C gồm **16 PASS, 6 FAIL** trên mã nền và **4 PASS** ở API nhánh riêng. Ba kiểm tra A trong cùng tệp được tính riêng. Sáu FAIL gồm hai lỗi mượn và bốn nhóm quá hạn. Chưa đủ điều kiện nghiệm thu tích hợp.
