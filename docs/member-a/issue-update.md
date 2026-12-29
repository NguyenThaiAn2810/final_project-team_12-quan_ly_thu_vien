# Cập nhật Issue #3 — 29/12/2026

## Mục tiêu và trạng thái

Phần A trên [PR #4](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/4), nhánh `feat/a-t5-home-integration` → `Dev`. Dev sau fetch vẫn `9c4a348ee2b7ed3413ceb443c7aadc6f331285df`, đã là ancestor của A; không merge lại. **Giữ Issue #3 mở**, chưa phải nghiệm thu bản ghép cả nhóm.

B (`dtai168`) đã **APPROVED `9f7f3ac48875a462c831af0ef7c5f787b0e7c9d4`** ngày 28/12. Mã/test mới `a338a267046d2b1e01b7d7aaec07b92f4b4ab3be` xử lý giới hạn email quên mật khẩu, chỉ lưu ảnh sau khi xác nhận hồ sơ hoạt động và hồi quy validation No10 với email local-part trong dấu nháy. Giữ `avatar.name` vì bước xác nhận chỉ vào được sau kiểm tra ảnh bắt buộc. **Cần B xem lại phần mới sau review.**

## Tiêu chí nghiệm thu cập nhật

- [x] Có Dev và nhánh A; nối đủ tám đích Admin, menu theo quyền, Back/F5.
- [x] Phần A đã thử trên nhánh A: No1/8/9/14/15/16 và Batch CLI với dữ liệu thử riêng; không đồng nghĩa đã nghiệm thu trên Dev.
- [x] No10/No17 của B có trên Dev; kiểm tra tích hợp trên A: No8 → Sửa đúng ID, giữ/thay ảnh và mật khẩu, chặn trùng, khóa/mở/reset; khách/bạn đọc tra cứu, lọc, xem chi tiết.
- [x] A review C và đối chứng mới sáu ca lỗi trên Dev/A bằng DB/session độc lập; bằng chứng ở báo cáo 29/12.
- [x] B đã approve bản `9f7f3ac`; thêm đủ họ tên/phạm vi trong [README](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/blob/feat/a-t5-home-integration/README.md) và [assigne_list](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/blob/feat/a-t5-home-integration/assigne_list.md) tại `9b1cbc7`.
- [ ] B review lại thay đổi sau `9f7f3ac`.
- [ ] C sửa #7–9 và tích hợp No18/Dashboard #10–11; kiểm tra menu, chủ phiếu, gia hạn, phân trang, số liệu và link lọc.
- [ ] Nhóm quyết định merge và chạy nghiệm thu chung trên SHA Dev mới trước khi đưa vào main.

## Kết quả mới 29/12/2026

Ứng dụng/test `a338a26`: API **109/39/61** đạt; JS store/UI/SSR/No16 **8/16/5/10**; Chrome **29**; Batch **14**; log **1**; lint **40/40**; `npm ci` và build đạt. Ubuntu 24.04.5, PHP 8.6.1/Argon2id, MySQL 8.4.13, Node 26.14.0, Mailpit 1.35.1; CLI và cả hai PHP server đã được xác minh DB/SMTP/session trước khi ghi dữ liệu.

`t5-review.php` trên A và Dev đều exit 1: phần A 3 đạt; C 16 đạt/6 lỗi, đầu ra khớp từng dòng: mượn trùng 201 thay vì 409 (5 → 4); quá hạn vẫn mượn 201 (6 → 5); bốn nhóm SQL 2/1/1/1 nhưng API total 31 mỗi nhóm. Đây là lỗi nền #7–9, không phải lỗi mới của A.

Bổ sung 10 kiểm tra biên đạt, không cộng vào các runner: cùng bạn đọc sau No10 thay ảnh/mật khẩu, đăng nhập/hồ sơ, khóa/mở/quên/reset; ép lỗi SQL sau upload hồ sơ đã xác nhận DB rollback, giữ ảnh cũ, dọn ảnh mới và cập nhật lại thành công. Trigger/ID/ảnh/script giả đã được dọn khỏi fixture.

No18/Dashboard còn ở nhánh riêng C `50c6f03`, chưa vào Dev; không kéo nhánh C vào PR A. PR #14 hồ sơ B vẫn mở; không đóng hoặc tuyên bố nghiệm thu toàn bộ các issue #5–11. Chưa thử SMTP Internet, Windows/Edge, Apache production hoặc cron thật. Không cấu hình CI trong repo; local PASS không thay nghiệm thu Dev.

[Báo cáo mới](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/blob/feat/a-t5-home-integration/docs/member-a/test-report.md) · [Checklist/phụ thuộc](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/blob/feat/a-t5-home-integration/docs/member-a/t5-integration-report.md).

## Lịch sử trước cập nhật

Bản nháp 28/12 chưa đăng ghi API 103/39/61 và đang chờ B review; giữ tại [commit 9f7f3ac](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/blob/9f7f3ac48875a462c831af0ef7c5f787b0e7c9d4/docs/member-a/issue-update.md). Kết quả và bình luận 26/12 trên issue là lịch sử, không thay số liệu mới ở trên.
