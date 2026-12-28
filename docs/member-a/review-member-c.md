# Review C — đối chứng ngày 28/12/2026

`tests/acceptance/t5-review.php` chạy không kèm `--t5` trên ba bản độc lập: `Dev` tại `9c4a348`, A trước sửa `b350dac` và A sau sửa `4f48038`. Cùng dữ liệu khởi tạo, DB và session riêng, hai tiến trình PHP trên 8086/8087. [Hướng dẫn chạy](handover.md) · [Kết quả tích hợp](test-report.md).

**Cả ba lượt exit 1; đầu ra khớp từng dòng.** Phần A 3 PASS. Phần C 16 PASS, 6 FAIL. Sáu ca dưới đây là **KNOWN ISSUE trên Dev trước khi ghép A**, không phải sáu lỗi mới. Không đổi kỳ vọng, không sửa model hoặc controller lưu thông.

| Ca | Kỳ vọng | Quan sát trên cả ba bản | Theo dõi |
|---|---|---|---|
| `C-duplicate` | 409, không thêm phiếu, tồn giữ nguyên | 201, tồn 5 → 4 | #7 · cao |
| `C-overdue` | 409, không cho mượn mới | 201, tồn 6 → 5 | #8 · cao |
| `C-group-1-3` | ID theo SQL, 2 phiếu | API total 31 | #9 · cao |
| `C-group-4-7` | ID theo SQL, 1 phiếu | API total 31 | #9 · cao |
| `C-group-8-14` | ID theo SQL, 1 phiếu | API total 31 | #9 · cao |
| `C-group-15+` | ID theo SQL, 1 phiếu | API total 31 | #9 · cao |

Để tái hiện: lập phiếu cho người còn hạn rồi mượn lại chính đầu sách đó; đặt một phiếu chưa trả quá hạn 2 ngày rồi thử mượn sách khác. Với sổ cái, đối chiếu ID phiếu chưa trả có `DATEDIFF(CURDATE(), return_plan_date)` thuộc từng khoảng. Các số trên phản ánh bộ dữ liệu lúc chạy, không phải giá trị cố định. `overdue_group` là tham số **đề xuất** trong test, chưa phải hợp đồng C đã chốt. C cần thống nhất cách lọc giữa giao diện và API.

**Đã đạt:** tranh cuốn cuối 201/409, hết sách, rollback khi lỗi khóa ngoại, hạn giáo viên, sai chủ, gia hạn đúng và vượt lượt, trả, trả lặp, gia hạn sau trả, giới hạn 5/10, gia hạn sinh viên, từ chối gia hạn quá hạn, lịch sử theo bạn đọc và đầu sách. Đây là kiểm tra API/SQL, không thay nghiệm thu toàn bộ màn hình C.

## Chờ C và nhóm

- **BLOCKED #10 — No18:** chưa có `my_loans.php` và trang tương ứng trong Dev. Bản riêng `50c6f03` không được nhập vào A. Khi C tích hợp, kiểm tra lấy chủ từ session, không đọc/gia hạn hộ người khác, thẻ giới hạn/quá hạn, nút gia hạn đúng điều kiện và lịch sử phân trang.
- **BLOCKED #11 — Dashboard:** chưa có `dashboard.php` trong Dev. Đối chiếu bốn thẻ với SQL, liên kết quá hạn sang sổ cái và năm phiếu quá hạn lâu nhất. Giữ tám liên kết Admin. Không dùng số liệu giả.
- A chạy lại ca đồng thời, các nhóm quá hạn và `--t5` khi đã có server phục vụ đúng mã C trên 8088, cùng DB thử. Kiểm tra tiếp giao diện Vue và quyền `require_admin()`/`require_user()` cùng CSRF trên bản ghép. Không tính kết quả lịch sử trên nhánh riêng là nghiệm thu Dev.
