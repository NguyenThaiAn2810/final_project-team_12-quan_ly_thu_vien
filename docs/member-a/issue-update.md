# Draft cập nhật Issue #3 — chưa đăng

> Nội dung chuẩn bị để đăng sau khi nhóm review. Không tự đăng trong đợt này.

## T5 phần A trên Linux

- Đã merge `origin/Dev` vào `feat/a-t5-home-integration`: `160357f810766df3b32b73388bec3e7c4f59fd01`.
- Đã xử lý conflict ở `readers.php`, `ReaderFields.vue`, `ReaderListView.vue`.
- Commit mã/kiểm thử T5: `9dda71925fcd6fc301258584664f9ad70170ffe5`.
- Đã hoàn thiện No1, No8, No9, No14, No15, No16 và Batch; giữ No10/No17 của Dev.
- Acceptance Linux trên DB/MySQL fixture riêng và Mailpit: member-a `92 PASS`, auth `37 PASS`, registration `58 PASS`, lint PHP `40/40 PASS`, build Vue PASS.
- Browser Chromium đã kiểm tra `/login` và `/books` ở 1366/768/390 px; lọc OPAC và chi tiết sách đạt.

## Giới hạn tích hợp

`origin/Dev` chưa có No18/Dashboard từ `origin/feat/t5-my-loans-dashboard` (`50c6f03`). Sáu assertion C trong `t5-review.php` còn fail trên bản Dev nền; không kéo nguyên nhánh C vào PR A và không tạo route giả.

## Đề nghị bước tiếp theo

B review No10/No17 trên Dev; C mở PR riêng cho No18/Dashboard và các ca lưu thông còn thiếu. Sau review chéo và test chung, nhóm quyết định chuyển PR #4 khỏi Draft rồi mới push/cập nhật GitHub.
