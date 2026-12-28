# Checklist BB / NC và phạm vi đóng góp — Thành viên B

Đối chiếu theo [assigne_list.md](../../assigne_list.md) và [No4_quan_ly_thu_vien.md](../../No4_quan_ly_thu_vien.md) tại nền `Dev` `9c4a348`.

> Lưu ý: Cột **Khối lượng** là điểm khối lượng được phân công trong `assigne_list.md` (**11 BB + 1 NC = 12**), không phải điểm giảng viên đã chấm.

## 1. Checklist chi tiết các màn hình và module của B

| STT | Màn hình / Hạng mục | Loại | Khối lượng | Mốc | Trạng thái | Tệp triển khai chính |
|---|---|---|---:|---|---|---|
| 1 | **Việc chung T2:** CSDL mẫu (`schema.sql`, `seed.sql`), quy ước API (`CONVENTIONS.md`), khung `final-api`/`final-frontend` | Chung | — | T2 | Hoàn thành | `database/schema.sql`, `database/seed.sql`, `docs/CONVENTIONS.md`, `final-frontend/vite.config.js` |
| 2 | **Module dùng chung:** Tải ảnh dùng chung (`cover` & `avatar`, kiểm tra đuôi, MIME thật `finfo`, `getimagesize`, giới hạn 2 MB, xóa ảnh cũ an toàn) | Chung | — | T4 | Hoàn thành | `final-api/app/common/upload.php`, `final-api/web/cover/.gitkeep` |
| 3 | **No2** `[Admin] Thể loại > Tìm kiếm & Xóa` (tìm gần đúng mã/tên, `ORDER BY id DESC`, phân trang 10/20, đếm sách, chặn xóa khi còn sách) | BB | 1 | T2 | Hoàn thành | `final-api/app/model/category.php`, `final-api/app/controller/categories.php`, `final-frontend/src/views/categories/CategoryListView.vue` |
| 4 | **No3** `[Admin] Thể loại > Đăng ký` (3 bước `Nhập → Xác nhận → Hoàn tất`, validate PHP, chống trùng mã/tên, `sort_order` 0–999) | BB | 1 | T2 | Hoàn thành | `final-api/app/controller/categories.php`, `final-frontend/src/views/categories/CategoryCreateView.vue` |
| 5 | **No4** `[Admin] Thể loại > Sửa` (3 bước, kiểm tra ID không tồn tại quay về danh sách, kiểm tra trùng loại trừ chính bản ghi đang sửa) | BB | 1 | T4 | Hoàn thành | `final-api/app/controller/categories.php`, `final-frontend/src/views/categories/CategoryEditView.vue` |
| 6 | **No5** `[Admin] Sách > Tìm kiếm & Xóa` (JOIN thể loại, tính đang mượn & còn lại từ phiếu chưa trả, lọc nhiều tình trạng, popup ảnh bìa lớn, chặn xóa khi từng có lịch sử mượn, xóa kèm ảnh bìa) | BB | 2 | T4 | Hoàn thành | `final-api/app/model/book.php`, `final-api/app/controller/books.php`, `final-frontend/src/views/books/BookListView.vue` |
| 7 | **No6** `[Admin] Sách > Đăng ký` (đủ 10 trường theo đặc tả, 3 bước, chuẩn hóa bỏ `-` ISBN 10/13 số không trùng, năm 1900..hiện tại, ảnh bìa `jpg/jpeg/png` ≤ 2 MB) | BB | 2 | T4 | Hoàn thành | `final-api/app/controller/books.php`, `final-api/app/model/book.php`, `final-frontend/src/views/books/BookFormView.vue` |
| 8 | **No7** `[Admin] Sách > Sửa` (3 bước, giữ ảnh bìa cũ nếu không chọn ảnh mới, xóa ảnh cũ khi thay ảnh, chặn `quantity < borrowed_count`, tự chuyển về danh sách nếu ID không tồn tại) | BB | 2 | T4 | Hoàn thành | `final-api/app/controller/books.php`, `final-api/app/model/book.php`, `final-frontend/src/views/books/BookFormView.vue` |
| 9 | **No10** `[Admin] Người dùng > Sửa` (tái sử dụng `ReaderFields.vue` & quy tắc No9, 3 bước, hỗ trợ bổ sung `user_code`/`type` cho user tự đăng ký, mật khẩu mới tùy chọn 8–32 ký tự chữ+số, hash + tăng `auth_version` trong transaction `FOR UPDATE`, bỏ trống giữ nguyên hash/avatar cũ, gắn link `Sửa` ở No8) | BB | 1 | T5 | Hoàn thành | `final-api/app/common/reader.php`, `final-api/app/model/reader.php`, `final-api/app/controller/readers.php`, `final-frontend/src/components/ReaderFields.vue`, `final-frontend/src/views/users/ReaderEditView.vue`, `final-frontend/src/views/users/ReaderListView.vue` |
| 10 | **No17 (BB)** `[User] Tra cứu sách` (OPAC công khai chỉ đọc `GET opac.php`, không yêu cầu đăng nhập, giữ nguyên quyền admin + CSRF cho `books.php`, lọc thể loại / từ khóa 4 trường kể cả NXB / 3 trạng thái tồn kho, `Còn N / tổng`, `Hết — dự kiến có lại {MIN(return_plan_date)}`, sắp mới trước, phân trang 10/20) | BB | 1 | T5 | Hoàn thành | `final-api/app/model/opac.php`, `final-api/app/controller/opac.php`, `final-frontend/src/views/books/PublicBookCatalogView.vue`, `final-frontend/src/router/catalogRoutes.js`, `final-frontend/src/components/AppHeader.vue`, `final-frontend/src/views/auth/UserHomeView.vue` |
| 11 | **No17 (NC)** Popup `Chi tiết sách` & Xem ảnh bìa cỡ lớn (bấm tên sách/nút `Chi tiết` tải JSON từ `GET opac.php?id=...`, hiển thị đầy đủ thông tin + mô tả + tình trạng; bấm ảnh bìa ở bảng hoặc trong popup chi tiết để phóng to Lightbox; đóng bằng `×`, `Đóng`, nền tối và phím `Escape`) | NC | 1 | T5 | Hoàn thành | `final-api/app/controller/opac.php`, `final-api/app/model/opac.php`, `final-frontend/src/views/books/PublicBookCatalogView.vue` |
| | **Tổng cộng phần B** | **BB + NC** | **11 + 1 = 12** | — | **12/12 đạt** | |

## 2. Xác nhận phân quyền và bảo mật phía server

- **Thể loại (`categories.php`) & Kho sách (`books.php`):** Bắt buộc `require_admin()` trên mọi HTTP method và `auth_require_csrf()` trên mọi thao tác ghi (`POST`, `PUT`, `DELETE`).
- **Sửa bạn đọc (`readers.php`):** Bắt buộc `require_admin()` + `auth_require_csrf()`; `GET ?id=` không trả trường `password`; `update()` dùng transaction `FOR UPDATE`, tăng `auth_version` khi đổi mật khẩu để thu hồi phiên cũ.
- **Tra cứu công khai (`opac.php`):** Tách hoàn toàn khỏi `books.php`, chỉ cho phép `GET` (`require_method(['GET'])` → `POST/PUT/DELETE` trả `405`), chỉ `SELECT` các cột công khai của đầu sách, không lộ dữ liệu quản trị hay thông tin bạn đọc.
- **Tìm kiếm an toàn:** Mọi truy vấn dùng PDO prepared statements; ký tự đại diện `LIKE` (`%`, `_`, `!`) được escape (`ESCAPE '!'`).
- **Upload ảnh:** Kiểm tra đồng thời phần mở rộng, MIME thật bằng `finfo(FILEINFO_MIME_TYPE)`, cấu trúc ảnh bằng `getimagesize()`, giới hạn 2 MB, sinh tên tệp ngẫu nhiên (`bin2hex(random_bytes(16))`), chỉ lưu tên tệp vào DB và xóa an toàn ảnh cũ sau khi lưu DB thành công.

## 3. Ghi chú kỹ thuật & điểm có thể gia cố thêm (minh bạch)

- **No7 (`BookModel::update`):** Hiện kiểm tra `quantity >= borrowed_count` ngay trước câu `UPDATE` nhưng chưa khóa dòng `books` bằng `BEGIN TRANSACTION ... FOR UPDATE`. Trong luồng đơn lẻ chạy đúng 100%, nhưng nếu thủ thư giảm `quantity` đúng lúc thủ thư khác lập phiếu mượn cuốn cuối song song, nên bổ sung transaction `FOR UPDATE` trong đợt tinh chỉnh sau tích hợp.
- **No5 (`BookModel::search`):** Câu lọc tồn kho đang dùng `(b.quantity - COALESCE(opened.open_count, 0)) > 0` / `<= 0` (trong khi `OpacModel` đã dùng so sánh trực tiếp `b.quantity > COALESCE(opened.open_count, 0)`). Có thể đồng bộ sang so sánh trực tiếp để an toàn tuyệt đối với cột `INT UNSIGNED` trên MySQL 8.4 nếu gặp dữ liệu bất thường.
- **Issue #5 & #6:** Đã khắc phục trọn vẹn qua PR #12 và PR #13 (không còn tái hiện trên `Dev` `9c4a348` và PR #4 `9f7f3ac`), giữ theo dõi để đóng cùng lượt nghiệm thu `Dev` → `main`.
