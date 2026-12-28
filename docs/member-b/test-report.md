# Báo cáo kiểm thử — Thành viên B (T2, T4, T5 BB & T5 NC)

## 1. Môi trường kiểm thử

- **Môi trường local của B (Windows / XAMPP):**
  - PHP `8.2.12` (đã xác nhận hỗ trợ `PASSWORD_ARGON2ID` và `PDO MySQL`)
  - MariaDB `10.4.32` (chạy trên DB độc lập khởi tạo mới từ `database/schema.sql`, tự động dọn sạch sau khi chạy)
  - Node.js `25.4.0` · npm `11.7.0` · Vue `3.5.x` · Vite `6.4.6`
  - *Ghi chú:* Môi trường chấm chính thức của môn là PHP `8.6.x` / Node `26.x` / Vue `3.5.x`.
- **Đối chiếu độc lập trên Linux (thành viên A chạy trên nền `Dev` `9c4a348` ngày 28/12/2026):**
  - Ubuntu `24.04.5 LTS`, PHP `8.6.1`, MySQL `8.4.13`, Node `26.14.0`, Chrome `157` (Playwright) — các luồng `No2–4` (`E2E13`), `No5–7` (`CATALOG`), `No10`, `No17` (`OPAC-GUEST`, `OPAC-READER`) đều đạt (xem `docs/member-a/t5-integration-report.md` tại PR #4).

## 2. Tổng hợp kết quả kiểm thử tự động phần B

| Nhóm kiểm thử | Phạm vi | PASS | FAIL | Ghi chú |
|---|---|---:|---:|---|
| `php -l` toàn bộ `final-api` | 27 tệp PHP trên `Dev` `9c4a348` | 27 | 0 | 0 lỗi cú pháp |
| Live MariaDB + PHP HTTP (`NO10-01` → `NO10-14`) | No10 Sửa bạn đọc + hồi quy No8/No9 (Issue #5) | 14 | 0 | DB tạm khởi tạo từ `schema.sql` |
| Live MariaDB + PHP HTTP (`NO17-01` → `NO17-08`) | No17 Tra cứu công khai + bảo vệ `books.php` + hồi quy No5 (Issue #6) | 8 | 0 | Kiểm tra khách, user và admin |
| Route công khai & SSR (`NC01` → `NC03`) | `/books` cho khách/user & render `PublicBookCatalogView.vue` (No17 NC) | 3 | 0 | Memory router + Vue SSR |
| Bộ test hồi quy giao diện A (`tests/member-a-ui.mjs`) | Router guard (`ROUTER01–09`) & UI (`UI01–05`) | 14 | 0 | Không làm vỡ phần của A |
| Build production (`npm run build --prefix final-frontend`) | Biên dịch toàn bộ bundle Vue + CSS | 74 modules | 0 lỗi | Sinh bundle sạch |

## 3. Chi tiết 22 ca kiểm thử thật trên MariaDB + HTTP Server

### A. Nhóm No10 — Sửa bạn đọc (đối chứng Issue #5)

| Mã ca | Kịch bản kiểm thử | Kết quả |
|---|---|---|
| `NO10-01` | Thủ thư đăng nhập (`POST auth.php?action=login` + CSRF) | PASS |
| `NO10-02` | Bạn đọc đăng nhập bằng mật khẩu cũ trước khi bị sửa (tạo phiên cũ để kiểm tra thu hồi) | PASS |
| `NO10-03` | Chặn khách chưa đăng nhập (`401`) và bạn đọc thường (`403`) gọi `GET readers.php?id=` | PASS |
| `NO10-04` | Admin gọi `GET readers.php?id=` trả đầy đủ hồ sơ, không trả trường `password` | PASS |
| `NO10-05` | `POST readers.php?action=validate&id=` từ chối mật khẩu thiếu số (`422`) | PASS |
| `NO10-06` | `POST readers.php?action=validate&id=` chặn trùng `email` và `user_code` của người khác (`422`) | PASS |
| `NO10-07` | Bước 1 chấp nhận mật khẩu mới 8–32 ký tự có chữ và số (không bắt ký tự đặc biệt) | PASS |
| `NO10-08` | Cập nhật bỏ trống mật khẩu & avatar: đổi tên/phân loại thành công, giữ nguyên hash mật khẩu cũ, `auth_version` và ảnh cũ | PASS |
| `NO10-09` | Cập nhật có mật khẩu mới: lưu bằng `password_hash()` (không plaintext), `password_verify()` từ chối mật khẩu cũ / chấp nhận mật khẩu mới, tăng `auth_version` +1 | PASS |
| `NO10-10` | Cập nhật kèm avatar PNG mới: lưu tệp mới trong `final-api/web/avatar/` và xóa tệp ảnh cũ | PASS |
| `NO10-11` | Phiên cũ của bạn đọc gọi `GET auth.php?action=me` nhận `401` (bị thu hồi sau khi đổi mật khẩu) | PASS |
| `NO10-12` | Đăng nhập lại: mật khẩu cũ bị từ chối (`401`), mật khẩu mới đăng nhập thành công (`200`) | PASS |
| `NO10-13` | Chặn avatar sai định dạng (`.txt`) và avatar vượt quá 2 MB (`422`) | PASS |
| `NO10-14` | Hồi quy No9 (`POST readers.php?action=create` → `201`) và No8 (`DELETE readers.php?id=` → `200`) | PASS |

### B. Nhóm No17 — Tra cứu sách công khai (đối chứng Issue #6)

| Mã ca | Kịch bản kiểm thử | Kết quả |
|---|---|---|
| `NO17-01` | Khách chưa đăng nhập (không cookie) gọi `GET opac.php` trả `200`, không lộ trường riêng tư/quản trị | PASS |
| `NO17-02` | Sắp sách mới nhất lên đầu (`ORDER BY b.id DESC`), phân trang `10/20` dòng (11 sách → trang 1 có 10, trang 2 có 1; `per_page=20` có 11) | PASS |
| `NO17-03` | `POST opac.php` trả `405`; `books.php` vẫn chặn khách (`401`) và bạn đọc (`403`) | PASS |
| `NO17-04` | Bạn đọc đã đăng nhập gọi `GET opac.php` trả `200` | PASS |
| `NO17-05` | Lọc đủ `availability=all` (11), `available` (10 — gồm cả sách mượn một phần `2/3`), `out_of_stock` (1 — tính đúng `expected_return_date = MIN(return_plan_date)` các phiếu chưa trả, bỏ qua phiếu đã trả sớm hơn) và tương thích `only_available=1` | PASS |
| `NO17-06` | Tìm gần đúng theo NXB, ISBN, ký tự `%` (được escape an toàn) và lọc riêng theo `category_id` | PASS |
| `NO17-07` | `GET opac.php?id=` trả đầy đủ chi tiết công khai kèm `description` và `expected_return_date`; ID không tồn tại trả `404` | PASS |
| `NO17-08` | Hồi quy No5: Admin gọi `GET books.php` hoạt động bình thường | PASS |

### C. Nhóm No17 NC — Route công khai & render giao diện

| Mã ca | Kịch bản kiểm thử | Kết quả |
|---|---|---|
| `NC01` | Khách chưa đăng nhập điều hướng tới `/books` giữ nguyên `/books` (không bị chuyển về `/login`) | PASS |
| `NC02` | Bạn đọc đã đăng nhập điều hướng tới `/books` hoạt động bình thường | PASS |
| `NC03` | SSR render `PublicBookCatalogView.vue` đầy đủ bộ lọc (thể loại, từ khóa, 3 trạng thái, 10/20 dòng) và hướng dẫn popup chi tiết + ảnh bìa lớn | PASS |

## 4. Kịch bản demo bảo vệ phần B (chạy thực tế với `schema.sql` + `seed.sql`)

1. **No2–No4 (Thể loại):** Đăng nhập `admin001` / `Admin123` → `/admin/categories` → tìm kiếm, thử xóa `CNTT` (bị chặn do có sách), xóa `KH` (thành công), thêm mới thể loại qua 3 bước (thử nút `Sửa lại`), sửa thể loại qua 3 bước và thử URL ID không tồn tại `/admin/categories/9999/edit`.
2. **No5–No7 (Kho sách & Upload):** Mở `/admin/books` → đối chiếu số lượng/đang mượn/còn lại (`id=1` còn 2/4, `id=7` hết) → lọc nhiều tình trạng → thử xóa sách đang mượn (bị chặn) → thêm sách mới kèm ảnh bìa `.jpg`/`.png` qua 3 bước → bấm ảnh bìa xem phóng to → sửa sách `id=1` thử hạ số lượng `< 2` (bị chặn), tăng lên `5` và gắn ảnh bìa.
3. **No10 (Sửa bạn đọc):** Từ `/admin/users` bấm `Sửa` cho tài khoản tự đăng ký chưa có mã (`sv.chua_kich_hoat@library.edu.vn`) để bổ sung `user_code`/`type`; sau đó sửa `gv.lan@library.edu.vn` để minh họa giữ mật khẩu khi bỏ trống và đổi mật khẩu + avatar → kiểm chứng phiên cũ bị thu hồi, mật khẩu mới đăng nhập thành công.
4. **No17 (BB + NC — Tra cứu sách công khai):** Mở cửa sổ ẩn danh chưa đăng nhập vào `/books` → tìm theo NXB/ISBN/tên, chuyển lọc `Tất cả` / `Chỉ sách còn có thể mượn` / `Hết sách` (xem ngày dự kiến có lại của `id=7`) → bấm **Tên sách** mở Popup `Chi tiết sách` → bấm **Ảnh bìa** ngay trong bảng và bên trong popup để mở Lightbox cỡ lớn, đóng lần lượt bằng phím `Escape` / nút `×` / nút `Đóng`.
