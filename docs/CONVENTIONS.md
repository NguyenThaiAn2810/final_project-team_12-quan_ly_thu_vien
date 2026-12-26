# Quy ước dự án · No4 Quản lý thư viện

> Khi tích hợp T5, chạy migration `users.auth_version` trước. `services/api.js` lấy `GET auth.php?action=csrf` và gửi `X-CSRF-Token` cùng cookie cho POST, PUT và DELETE. Với 403 có `errors.csrf`, giữ biểu mẫu để người dùng thử lại. Xem [bàn giao A](member-a/handover.md) và [đối chiếu các nhánh](member-a/t5-integration-report.md).

Các mục về CSDL, API và phân công file ghi lại phạm vi T2 theo [bảng phân công](../assigne_list.md). Mục 3.2 áp dụng cho các thay đổi tích hợp từ T5.

---

## 1. Quy ước Cơ sở dữ liệu (MySQL)

- **Tên database:** `quan_ly_thu_vien` (`utf8mb4` / `utf8mb4_unicode_ci`)
- **File SQL dùng chung:**
  - [database/schema.sql](../database/schema.sql): tạo DB và đủ 6 bảng (`admins`, `users`, `categories`, `books`, `loan_rules`, `book_transactions`) kèm khóa ngoại `ON DELETE RESTRICT` và chỉ mục.
  - [database/seed.sql](../database/seed.sql): dữ liệu mẫu cho cả A, B, C kiểm thử độc lập ở T2.

### 1.1. Phân chia bảng & điểm phụ thuộc giữa A – B – C

| Thành viên | Bảng phụ trách | Cột phụ thuộc chéo |
|---|---|---|
| **A** | `admins`, `users` | `users.id`, `users.type` (`1`: Giáo viên, `2`: Sinh viên), `users.user_code` (cho phép `NULL`), `users.status` (`0`: chưa kích hoạt, `1`: hoạt động, `2`: bị khóa). |
| **B** | `categories`, `books` | `books.id`, `books.category_id` → `categories.id`, `books.isbn` (`UNIQUE`, cho phép `NULL`), `books.quantity` (tổng số cuốn). |
| **C** | `loan_rules`, `book_transactions` | `loan_rules.user_type` khớp `users.type` (`1`, `2`); phiếu chưa trả được xác định bằng `return_actual_date IS NULL`. |

### 1.2. Quy tắc dữ liệu cốt lõi
- Cả `admins.password` và `users.password` đều băm bằng `password_hash()` và xác thực bằng `password_verify()`.
- Không lưu cột số sách còn lại và không lưu cột trạng thái phiếu — tính động từ `book_transactions`.

---

## 2. Quy ước API (`final-api` ↔ `final-frontend`)

### 2.1. Định dạng JSON chuẩn
Dùng chung `json_response()` trong [final-api/app/common/api.php](../final-api/app/common/api.php):

```json
{
  "success": true,
  "code": 200,
  "message": "Thông báo ngắn gọn",
  "data": {},
  "errors": {}
}
```

- Tên trường JSON dùng **`snake_case`** khớp tên cột DB.
- Dữ liệu danh sách có phân trang luôn trả theo dạng:
  `{ "items": [...], "pagination": { "page": 1, "per_page": 10, "total": 5, "total_pages": 1 } }`.
- Phân trang mặc định **10 dòng/trang**, hỗ trợ chọn **10** hoặc **20** dòng/trang.

### 2.2. Mã trạng thái HTTP & Session
- Session tách riêng `$_SESSION['admin']` và `$_SESSION['user']` qua [final-api/app/common/auth.php](../final-api/app/common/auth.php).
- Mọi request từ [final-frontend/src/services/api.js](../final-frontend/src/services/api.js) đều bật `credentials: 'include'`.
- Mã HTTP dùng chung:
  - `200` / `201`: thành công / tạo mới thành công.
  - `400`: yêu cầu sai cú pháp.
  - `401`: chưa đăng nhập, hết phiên hoặc user bị khóa → xóa state và chuyển về `/login`.
  - `403`: đã đăng nhập nhưng sai quyền → chuyển về `/login`.
  - `404`: không tìm thấy bản ghi.
  - `409`: xung đột nghiệp vụ (ví dụ xóa thể loại đang có sách).
  - `422`: lỗi kiểm tra dữ liệu đầu vào (`errors: { field: "Thông báo lỗi" }`).

### 2.3. Danh sách Endpoint phạm vi T2

| Controller (`final-api/app/controller/...`) | Phụ trách | Quyền | Chức năng T2 |
|---|---|---|---|
| `auth.php` *(A làm Bước 03)* | A | Public / Auth | `GET ?action=me`, `POST ?action=login`, `POST ?action=logout` (No1 phần T2) |
| `categories.php` *(đã hoàn thiện)* | B | Admin | `GET` (No2 tìm kiếm/phân trang), `POST ?action=validate` & `POST` (No3 thêm mới), `DELETE ?id=` (No2 xóa) |
| `ledger_history.php` *(C làm Bước 08)* | C | Admin | `GET ?mode=book\|user` (No13 lịch sử mượn từ dữ liệu mẫu) |

---

## 3. Quy ước ghép mã & Git Workflow

### 3.1. Phân chủ sở hữu file dùng chung (T2)

| Thành viên | File / Thư mục sở hữu |
|---|---|
| **A** | `final-api/app/common/auth.php`, `final-api/app/controller/auth.php`, `final-frontend/src/components/AppHeader.vue`, `final-frontend/src/stores/auth.js`, `final-frontend/src/router/authRoutes.js`, `final-frontend/src/views/auth/` |
| **B** | `final-api/app/model/category.php`, `final-api/app/controller/categories.php`, `final-frontend/src/router/catalogRoutes.js`, `final-frontend/src/views/categories/` |
| **C** | `final-frontend/src/services/api.js`, `final-api/app/controller/ledger_history.php`, `final-frontend/src/router/loanRoutes.js`, `final-frontend/src/views/loans/` |

### 3.2. Luồng tích hợp qua Dev và review chéo

1. Giữ `main` làm nhánh ổn định. Dùng `Dev` (chữ D viết hoa) để kiểm thử tích hợp. Mọi thay đổi đi qua pull request.
2. Chạy `git fetch origin` rồi tạo nhánh riêng bằng `git switch --no-track -c feat/a-ten-chuc-nang origin/Dev`. Đổi tên theo thành viên và chức năng. Với nhánh đang làm, dùng `git diff --stat origin/Dev...HEAD` và kiểm tra thay đổi hai phía trước khi đồng bộ.
3. Chạy `php -l` cho từng file PHP đã sửa, chạy `npm run build` trong `final-frontend` và thử luồng Vue → PHP → MySQL. Ghi kết quả và phần chưa kiểm thử vào PR. Giữ PR ở dạng Draft nếu còn thiếu kiểm thử cần thiết.
4. Sau khi commit trên nhánh tính năng, chạy `git push -u origin HEAD`. Mở PR vào **Dev**. Kiểm tra lại ô base vì GitHub có thể chọn main theo mặc định. **A review C · B review A · C review B**.
5. Sau khi review, ghép PR vào Dev và chạy lại [checklist T5](../README.md#kiểm-tra-trước-khi-bàn-giao). Khi bản tích hợp đạt yêu cầu, mở PR từ **Dev** vào **main**. Ghi SHA đã kiểm thử, kết quả và các bước cập nhật cơ sở dữ liệu. Giữ lại nhánh Dev sau khi ghép.

Đặt cấu hình MySQL và email của mỗi máy trong `final-api/app/common/db.local.php` và `final-api/app/common/mail.local.php`. Không đưa cấu hình riêng hoặc dữ liệu xác thực lên Git.
