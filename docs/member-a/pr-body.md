## 1. Mục tiêu

Đề nghị B review phần A của T5 trên nhánh `feat/a-t5-home-integration` → `Dev`. Đã ghép `origin/Dev` tại `9c4a348` vào A bằng `160357f`. Đây là kết quả kiểm tra trên nhánh A, chưa phải nghiệm thu bản ghép của cả nhóm.

## 2. Phạm vi thành viên A

Tài khoản, hai trang chủ, quản lý bạn đọc No8/9, đăng ký, kích hoạt, hồ sơ, Batch và kiểm tra tích hợp. Không thay schema/seed, dependency, nghiệp vụ kho hoặc lưu thông. No10 và No17 do B thực hiện; No11–13, No18 và Dashboard do C phụ trách.

## 3. Chức năng bắt buộc

| Mục | Hành vi để review |
|---|---|
| No1 | `users` trước `admins`, kiểm tra lại khi có khóa hoặc reset đồng thời, phân quyền và CSRF; 8 đích Admin, F5, Back/Forward và đăng xuất. Quên mật khẩu chỉ đặt cờ cho tài khoản hoạt động, phản hồi chung, 5 lần/10 phút/phiên. |
| No8 | Lọc loại, trạng thái, yêu cầu reset, tìm theo 4 trường, 10/20 dòng, khóa/mở, chặn xóa khi có lịch sử. Reset gửi một thư với mật khẩu 10 ký tự hoa, thường và số; rollback nếu SMTP lỗi. |
| No9 | Ba bước, chọn một phân loại, ảnh và mật khẩu bắt buộc; giữ dữ liệu khi sửa lại. Tạo tài khoản hoạt động ngay, không gửi thư kích hoạt. |
| No14 | Ảnh tùy chọn có thể bỏ sau khi chọn sai, tài khoản chờ 24 giờ, đăng ký lại sau hết hạn, dọn ảnh và hoàn tác khi gửi lỗi. |
| No15 | Mở URL thật trong Mailpit, xác nhận POST có CSRF để tránh trình quét thư tiêu thụ token. Hỗ trợ cả đường dẫn mẫu qua Vue. Token dùng một lần, xóa token và hạn bằng `NULL`. |
| No16 | Hồ sơ theo phiên, chỉ sửa tên và ảnh, đồng bộ header. Kiểm tra đủ 8 thông báo đổi mật khẩu; quay ID phiên và thu hồi các phiên khác. |

Mật khẩu mới No9/10/14/16 có **8–32 ký tự, có chữ và số**, không yêu cầu chữ hoa hay ký tự đặc biệt. PHP cần Argon2id để không cắt mật khẩu Unicode ở 72 byte. Vẫn xác minh hash bcrypt cũ. Ảnh JPG/JPEG/PNG/GIF tối đa 2 MiB, giới hạn bảo vệ 6000 px mỗi chiều.

## 4. Batch nâng cao

Chỉ CLI, mặc định xem trước. `--apply` mới xóa tài khoản chờ quá 24 giờ, không có lịch sử. Khóa chống chạy chồng, kiểm tra lại điều kiện trong giao dịch, dọn ảnh sau commit và ghi log. Chỉ áp dụng với ID fixture; cron phút 0 mỗi giờ là mẫu, chưa cài lịch.

## 5. Ba xung đột đã xử lý

- `final-api/app/controller/readers.php`: giữ quyền, CSRF, danh sách và thao tác A; giữ GET chi tiết, validate theo ID và update của B. `resetPassword()` trả email sau commit.
- `final-frontend/src/components/ReaderFields.vue`: giữ `isEdit`, `existingAvatar`, ảnh hiện tại và quy tắc tùy chọn khi sửa. Không cắt dữ liệu dán vào trước khi báo lỗi.
- `final-frontend/src/views/users/ReaderListView.vue`: giữ bộ lọc, phân trang, tải/lỗi/rỗng, hộp thoại và liên kết đúng `/admin/users/:id/edit`.

## 6. Kiểm tra tích hợp B/C

- B: thử thể loại, kho sách, tồn kho, No17 tra cứu và chi tiết cho khách/bạn đọc. No8 → No10 đúng ID, sửa tên giữ nguyên email/mã/ảnh/mật khẩu, chặn trùng, thay ảnh và mật khẩu, kiểm tra phiên cũ, đăng nhập mới, hồ sơ, khóa/mở và reset. Không tái hiện #5 và #6 trong các ca đối chứng trên Dev và A; nhờ B kiểm tra lại trước khi kết luận về issue.
- C: tạo bạn đọc → chọn sách → mượn → gia hạn → trả, tồn **1 → 0 → 0 → 1**, lịch sử 1 phiếu, 0 đang mở. Tranh cuốn cuối 201/409, rollback, giới hạn, sai chủ, trả lặp và lịch sử theo SQL đạt. Sáu ca chưa đạt được ghi riêng ở mục 11.

## 7. Kiểm thử mới nhất — Linux, 28/12/2026

Mã ứng dụng `4f48038`, bộ test `12f0471`. Cùng bộ dữ liệu khởi tạo trên các DB độc lập. Không cộng trùng lịch sử hoặc kiểm tra bổ sung.

| Nhóm | PASS | FAIL |
|---|---:|---:|
| API member-a / auth / registration | 103 / 39 / 61 | 0 |
| JS store / router và UI / SSR đăng ký / No16 | 8 / 16 / 5 / 10 | 0 |
| Batch / log lỗi | 14 / 1 | 0 |
| Chrome Playwright | 29 | 0 |
| `t5-review.php` phần A | 3 | 0 |
| `t5-review.php` phần C | 16 | 6 |

Reset đồng thời trả 200/409, chỉ một thư. Thử riêng đăng nhập chờ khóa/đổi mật khẩu: 403/401, không cấp phiên hoặc cập nhật `last_login`. Không dùng SMTP Internet, không chạy lại Apache production, Edge hoặc Scheduler trong lượt Linux này.

## 8. Build và lint

`npm ci` và `npm run build` thành công. `php -l` **40/40** tệp đạt. Ubuntu 24.04.5 LTS, PHP 8.6.1, MySQL 8.4.13, Node 26.14.0, npm 11.21.3, Python 3.12.3, Vue 3.5.47, Vite 6.4.6, Chrome 157, Playwright 1.66.1, Mailpit 1.35.1. Đây là kiểm tra local, không thay GitHub checks.

## 9. Desktop, tablet, mobile

Chrome thật qua Vite → PHP → MySQL ở 1366, 768 và 390 px. Kiểm tra tám đích Admin, F5, Back/Forward, bộ lọc, hộp thoại và bàn phím, đăng ký, hồ sơ và ảnh. Không tràn trang; bảng lớn cuộn trong vùng bảng. E2E ghi nhận 0 lỗi browser, 0 phản hồi HTTP bất thường, 0 request thất bại.

## 10. Chạy lại trên Linux

Dùng [hướng dẫn Linux và demo](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/blob/feat/a-t5-home-integration/docs/member-a/handover.md) để tạo **fixture mới**, xác minh `LIBRARY_DB_CONFIG`, `LIBRARY_MAIL_CONFIG`, chạy Mailpit loopback 1025/8025, PHP 8086/8087 và Vite 5173. Đặt `ACCEPTANCE_URL=http://127.0.0.1:5173` **trước** `fixture.php prepare`. Không chạy trên DB thật. Sau khi chuẩn bị, chạy tuần tự:

```bash
python3 tests/acceptance/run-matrix.py --php "$ACCEPTANCE_PHP" --base http://127.0.0.1:8086 --name audit-t5-linux
php tests/acceptance/batch.php
php tests/acceptance/error-logging.php
ACCEPTANCE_VITE=1 ACCEPTANCE_BROWSER=chrome node tests/acceptance/e2e.cjs
php tests/acceptance/t5-review.php
```

## 11. KNOWN ISSUE — C

`t5-review.php` **exit 1**. Đầu ra khớp từng dòng trên `Dev` tại `9c4a348`, A trước sửa `b350dac` và A sau sửa `4f48038`. Ba issue dưới đây có mức ưu tiên cao. Không nới điều kiện kiểm thử.

| Issue | Thực tế giống nhau trên cả ba bản |
|---|---|
| #7 · `C-duplicate` | Mượn trùng trả 201 thay vì 409, tồn 5 → 4 |
| #8 · `C-overdue` | Còn phiếu quá hạn vẫn mượn được, 201 thay vì 409, tồn 6 → 5 |
| #9 · 4 ca `C-group-*` | 1–3, 4–7, 8–14, 15+ ngày: SQL 2/1/1/1, API trả tổng 31 cho từng nhóm. `overdue_group` là tham số đề xuất, cần C chốt hợp đồng. |

## 12. BLOCKED — chờ C

No18 (#10) và Dashboard (#11) chưa có trên Dev, mức ưu tiên trung bình. Mã riêng tại `50c6f03` không được ghép vào A. Không giả dữ liệu hoặc route. Khi C tích hợp, A kiểm tra lại chủ phiếu, gia hạn, phân trang, bốn thẻ thống kê, liên kết quá hạn và năm phiếu quá hạn lâu nhất.

## 13. Checklist review dành cho B

- [ ] Xác nhận phạm vi A và ba quyết định xử lý conflict.
- [ ] Kiểm tra đăng nhập, phiên, CSRF, phân quyền và hai Home.
- [ ] Thử No8/9 → No10; giữ và thay ảnh/mật khẩu, trùng email/mã, khóa và reset.
- [ ] Thử đăng ký, kích hoạt, quên mật khẩu, rollback SMTP, hồ sơ và cả tám thông báo No16.
- [ ] Kiểm tra quy tắc Vue/PHP, Unicode, avatar và Batch xem trước.
- [ ] Thử lại thể loại, kho, tra cứu No17 công khai và bằng tài khoản bạn đọc.
- [ ] Đối chiếu bằng chứng, ghi các sai lệch và gửi review trên GitHub.

## 14. Bàn giao và lịch sử

[Checklist BB/NC](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/blob/feat/a-t5-home-integration/docs/member-a/t5-integration-report.md) · [Kết quả chi tiết](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/blob/feat/a-t5-home-integration/docs/member-a/test-report.md) · [Đối chiếu Git](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/blob/feat/a-t5-home-integration/docs/member-a/git-integration-report.md) · [Review C](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/blob/feat/a-t5-home-integration/docs/member-a/review-member-c.md).

**Gợi ý demo:** mở tám đích Admin → tạo bạn đọc có ảnh → sửa, khóa, mở khóa → đăng ký với tư cách khách → kích hoạt một lần qua Mailpit → sửa hồ sơ và đổi mật khẩu → quên mật khẩu, thủ thư reset, đăng nhập lại và đổi mật khẩu → Batch `--dry-run`.

[Lịch sử ngày 26/12 tại `26231eb`](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/tree/26231ebd56d4306de53ce91f73f9de8495244a7e/docs/member-a) · [Bằng chứng Windows](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/blob/26231ebd56d4306de53ce91f73f9de8495244a7e/docs/member-a/evidence/t5-results.json).

- Windows (`fbcc8f7`, test `7df8054`): lint 38 tệp, API 73/37/58, SSR/store 28, Edge 26, Batch 12 và log 1. Phần C 16 đạt, 6 chưa đạt. Bốn ca API No18/Dashboard trên nhánh riêng không phải nghiệm thu Dev.
- Ubuntu/Chrome tại `26231eb`: 26 E2E đạt. Không cộng các lượt cũ vào mục 7.

## 15. Issue và điều kiện tích hợp

Quy trình `feature` → `Dev` → `main`: B review A, C review B và A review C. Nhóm quyết định merge và nghiệm thu trên SHA Dev mới trước khi đề nghị đưa sang `main`.

Refs #3
