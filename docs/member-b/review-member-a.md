# Báo cáo review chéo — B review phần A (PR #4)

- **Người review:** Thành viên B — Dương Văn Tài (`@dtai168`)
- **Đối tượng review:** [PR #4](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/4) — nhánh `feat/a-t5-home-integration` (`9f7f3ac`) → `Dev` (`9c4a348`) của thành viên A (`@dung0611`)
- **Ngày review:** 28/12/2026
- **Kết luận:** **Approve — Đủ điều kiện merge vào `Dev`**

## 1. Kiểm tra lịch sử Git và bảo toàn phạm vi

- `origin/Dev` (`9c4a348`, đã bao gồm PR #2, PR #12, PR #13 của B) đã là tổ tiên của `origin/feat/a-t5-home-integration` (`160357f` → `9f7f3ac`), merge sạch, không có conflict marker (`git diff --check` exit `0`).
- **Bảo toàn phạm vi B:** Kiểm tra diff xác nhận PR #4 không chỉnh sửa ngoài phạm vi ở các tệp thể loại, kho sách và OPAC (`categories.php`, `category.php`, `books.php`, `book.php`, `opac.php`, `model/opac.php`, `catalogRoutes.js`, `views/categories/`, `views/books/`).
- **3 xung đột đã giải quyết đúng:**
  - `final-api/app/controller/readers.php`: giữ đủ `GET ?id=`, `validate` theo ID và `update` của No10; gom phần kiểm tra vào `read_reader_form()` đồng nhất giữa No9 và No10; giữ đầy đủ quyền admin, CSRF và thông báo email khi reset mật khẩu.
  - `final-frontend/src/components/ReaderFields.vue` & `ReaderEditView.vue`: bảo toàn `isEdit`, `existingAvatar`, ảnh hiện tại và mật khẩu/ảnh tùy chọn khi sửa; bổ sung `readerAdminErrors(..., { edit: true })` đồng bộ phía client; chuyển trường phân loại sang nút radio khớp đặc tả No4.
  - `final-frontend/src/views/users/ReaderListView.vue`: giữ nguyên liên kết `Sửa` sang `/admin/users/:id/edit`, đầy đủ lọc, STT liên trang, phân trang, trạng thái tải/lỗi/rỗng và vô hiệu hóa nút reset khi tài khoản bị khóa.

## 2. Đánh giá nghiệp vụ và bảo mật phần A

- **No1 (Đăng nhập, phân quyền, 2 trang chủ, quên mật khẩu):**
  - `AuthModel::authenticate()` tra cứu `users` trước `admins`, không thử chéo vai trò. `finishUser()` thực hiện `SELECT ... FOR UPDATE` sau khi xác minh mật khẩu để chặn trường hợp bị khóa hoặc reset mật khẩu đồng thời mà không giữ lock lúc băm.
  - `App.vue` và `guard.js` kiểm tra lại phiên khi `authState.account` đang có giá trị, đảm bảo thu hồi phiên cũ kịp thời ngay cả khi người dùng đang đứng ở trang công khai `/books`.
  - `AdminHomeView.vue` nối đủ 8 đích quản trị của A/B/C; `ForgotPasswordView.vue` và `auth.php` phân tách rõ thông báo lỗi định dạng, giới hạn 5 lần/10 phút/phiên (`429`) và trả thông báo chung không làm lộ tài khoản.
- **No8, No9, No14, No15, No16:**
  - Đồng bộ chính sách mật khẩu mới (**8–32 ký tự Unicode, có chữ và số**, không buộc ký tự đặc biệt) trên cả Vue (`readerValidation.js`) và PHP (`registration.php`, `reader.php`, `profile.php`), đủ 8 thông báo lỗi đổi mật khẩu No16.
  - Dùng `PASSWORD_ARGON2ID` tránh giới hạn 72 byte của bcrypt đối với mật khẩu Unicode (đã xác nhận PHP `8.2.12` trên XAMPP Windows cũng hỗ trợ `PASSWORD_ARGON2ID`), đồng thời `verify_reader_password()` giữ tương thích ngược với hash bcrypt cũ trong `seed.sql`.
  - No15 kích hoạt tài khoản qua bước xác nhận `POST` có CSRF để tránh trình quét email tiêu thụ mất token, xóa token và hạn dùng về `NULL`.
  - No14 & No16 rollback DB và dọn ảnh mới khi gửi mail hoặc lưu DB lỗi; chỉ xóa ảnh cũ sau khi commit thành công.
- **Batch nâng cao (`final-api/batch/delete_inactive_users.php`):**
  - Chặn gọi qua HTTP (`404`), mặc định chế độ xem trước (`dry-run`), chỉ xóa khi có `--apply`.
  - Dùng `GET_LOCK`/`RELEASE_LOCK` chống chạy chồng, ghi log đầy đủ cả dry-run/apply/lỗi khóa, kiểm tra lại điều kiện `status=0`, quá 24 giờ và không có `book_transactions` trong transaction `FOR UPDATE`, dọn ảnh sau commit.

## 3. Đối chiếu Issue #5 và #6

- Đã đối chiếu lại Issue #5 (No10) và Issue #6 (No17) trên cả `Dev` (`9c4a348`) và PR #4 (`9f7f3ac`): cả hai lỗi không còn tái hiện, toàn bộ `22/22` ca kiểm thử MariaDB + HTTP của B đạt.

## 4. Góp ý nhỏ (không chặn merge)

1. `final-api/app/controller/auth.php` (`forgot_password`): có thể bổ sung lại kiểm tra `mb_strlen($email, 'UTF-8') > 100` để đồng nhất với cột `users.email VARCHAR(100)` và các form khác.
2. `final-api/app/model/reader.php` (`updateProfile`): nên gọi `store_reader_avatar($avatar)` sau bước kiểm tra `if (!$old)` (tương tự `update()`) để tránh ghi rồi xóa tệp tạm nếu phiên đã bị thu hồi.
3. `final-frontend/src/views/users/ReaderCreateView.vue` (dòng 50): dùng `{{ avatar?.name }}` thay vì `{{ avatar.name }}` để phòng thủ tốt hơn khi render bước xác nhận.
