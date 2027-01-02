# Hồ sơ bàn giao cuối kỳ T5 — Thành viên B

- **Đề tài:** No4 — Quản lý thư viện (Nhóm 12)
- **Thành viên phụ trách:** B — Dương Văn Tài (`@dtai168`)
- **Phạm vi được giao (theo `assigne_list.md`):** Kho sách, thể loại, tra cứu công khai, sửa bạn đọc & module tải ảnh dùng chung (**11 BB + 1 NC = 12/12**)
- **Ngày tổng hợp:** 28/12/2026
- **Bản nền `Dev` đã ghép đầy đủ mã nguồn B:** `9c4a348`

## 1. Mục lục hồ sơ thành viên B

| Tài liệu | Nội dung chính |
|---|---|
| [checklist-bb-nc.md](checklist-bb-nc.md) | Checklist đầy đủ **11 BB + 1 NC**, danh sách tệp chịu trách nhiệm, đóng góp chung và các ghi chú kỹ thuật |
| [test-report.md](test-report.md) | Kết quả kiểm thử tự động & thủ công (MariaDB + HTTP `22/22`, SSR/route `3/3`, hồi quy A `14/14`, lint/build) và kịch bản demo bảo vệ phần B |
| [review-member-a.md](review-member-a.md) | Báo cáo review chéo **B review phần A** đối với [PR #4](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/4) (`feat/a-t5-home-integration` → `Dev`) |

## 2. Lịch sử bàn giao theo các mốc T2 → T4 → T5

| Mốc | Phạm vi bàn giao của B | Nhánh / PR | Commit chính trên `Dev` |
|---|---|---|---|
| **T2** | Dựng khung dự án chung (`database/schema.sql`, `database/seed.sql`, `docs/CONVENTIONS.md`, khung `final-api`/`final-frontend`) và **No2–No3** (Tìm kiếm, xóa, đăng ký thể loại) | `feat/b-categories` → `integration/t2` | `08d0d96` / `5dc39bb` |
| **T4** | **No4** (Sửa thể loại 3 bước), **No5** (Kho sách: tồn kho động + popup ảnh lớn + chặn xóa khi có lịch sử), **No6–No7** (Thêm/sửa sách 3 bước, chặn `quantity < borrowed_count`), module dùng chung **`upload.php`** | `feat/b-t4-books` · [PR #2](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/2) | `1a329cb`, `cafb88d`, `13f0677` → merge `ec62133` |
| **T5 (BB)** | **No10** (Sửa bạn đọc 3 bước, tái sử dụng `ReaderFields.vue`/quy tắc No9, băm mật khẩu mới + tăng `auth_version` trong `FOR UPDATE`, giữ hash/avatar cũ khi bỏ trống, gắn link `Sửa` trên No8) & **No17 BB** (Tra cứu sách công khai chỉ đọc `GET opac.php` & `/books`, lọc 3 trạng thái, `MIN(return_plan_date)`). Xử lý Issue #5 và #6 | `feat/b-t5` · [PR #12](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/12) | `9ac889d` → merge `7722905` |
| **T5 (NC)** | **No17 NC** (Popup `Chi tiết sách` tải JSON từ `GET opac.php?id=...` + Lightbox xem ảnh bìa cỡ lớn từ bảng và từ bên trong popup chi tiết, hỗ trợ phím `Escape`) | `feat/b-t5-nc` · [PR #13](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/13) | `82c7e39` → merge `9c4a348` |

## 3. Ranh giới trách nhiệm và điểm tích hợp

- **Phần B (đã hoàn tất 100% và đã merge vào `Dev` tại `9c4a348`):** No2, No3, No4, No5, No6, No7, No10, No17 (BB + NC) và module tải ảnh dùng chung `final-api/app/common/upload.php`.
- **Điểm dùng chung với A:** `final-api/app/common/reader.php`, `final-api/app/model/reader.php`, `final-api/app/controller/readers.php`, `final-frontend/src/components/ReaderFields.vue`, `final-frontend/src/views/users/ReaderListView.vue`, `final-frontend/src/components/AppHeader.vue`. Không sửa logic xác thực, đăng ký/kích hoạt, hồ sơ cá nhân hay batch của A.
- **Điểm dùng chung với C:** Bàn giao bảng `categories`, `books` và tính toán tồn kho động từ `book_transactions.return_actual_date IS NULL` để C tích hợp mượn/trả/gia hạn (`No11–No13`, `No18`, Dashboard). Không sửa mã nghiệp vụ lưu thông của C.
- **Trạng thái nghiệm thu chung toàn nhóm:** Phần mã nguồn B đã sẵn sàng trên `Dev`; chờ merge PR #4 của A và phần C hoàn thiện các issue `#7–#11` để cả nhóm chạy nghiệm thu cuối trên `Dev` trước khi đưa vào `main`.
