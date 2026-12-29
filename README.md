# No4 — Hệ thống Quản lý Thư viện (Nhóm 12 · Mốc T2)

Dự án cuối kỳ theo đề **No4 – Quản lý thư viện**, gồm backend PHP (`final-api`), frontend Vue 3 (`final-frontend`) và cơ sở dữ liệu MySQL (`database/`). Phiên bản hiện tại tuân thủ đúng phạm vi **mốc checkpoint T2** (không làm thừa phần T4/T5).

## Thành viên và phân công — Nhóm 12

| Thành viên | Phạm vi trách nhiệm |
|---|---|
| **A — Phan Thanh Dũng** (`dung0611`) | No1, No8, No9, No14, No15, No16: đăng nhập/phân quyền, tài khoản và bạn đọc, đăng ký/kích hoạt email, quên/reset mật khẩu, hồ sơ; Batch xóa tài khoản chưa kích hoạt (NC); tích hợp điều hướng Home; review phần C. |
| **B — Dương Văn Tài** | No2–7, No10, No17: thể loại, kho sách, sửa bạn đọc, tra cứu sách; NC popup chi tiết và xem ảnh bìa lớn ở No17; review phần A. |
| **C — Nguyễn Thái An** | No11–13, No18: mượn/trả/gia hạn, lịch sử mượn, Sách của tôi; tổng quan hôm nay trên Home Admin; NC popup chi tiết ở No13; review phần B. |

Đây là phạm vi phân công, không phải xác nhận hoàn thành. Batch và các mục NC là tùy chọn theo [bảng phân công](assigne_list.md).

## Tài liệu dự án
- Nghiệm thu blocker bằng Edge/Playwright, Apache, PHP8.6 và Scheduler: [docs/member-a/acceptance-report.md](docs/member-a/acceptance-report.md)
- Bàn giao toàn bộ phần A (No1/8/9/14/15/16): [docs/member-a/implementation-report.md](docs/member-a/implementation-report.md)
- Chạy Windows và migration bắt buộc: [docs/member-a/windows-setup.md](docs/member-a/windows-setup.md)
- Đăng ký bạn đọc, mật khẩu mạnh và email kích hoạt: [docs/REGISTRATION.md](docs/REGISTRATION.md)
- Bảng phân công & quy định mốc nộp: [assigne_list.md](assigne_list.md)
- Đặc tả chức năng No4: [No4_quan_ly_thu_vien.md](No4_quan_ly_thu_vien.md)
- Quy ước DB, API & Git (T2): [docs/CONVENTIONS.md](docs/CONVENTIONS.md)

## Phạm vi mốc T2
- **Khung chung (A, B, C):** `final-api` (giữ khung starter + `db.php` hỗ trợ `db.local.php` + `auth.php`), `final-frontend` (Vue 3 + Vite + Router + `src/services/api.js` + `AppHeader.vue`) và SQL 6 bảng + dữ liệu mẫu (`database/schema.sql`, `database/seed.sql`).
- **A — Phan Thanh Dũng (No1 phần T2):** Đăng nhập, đăng xuất, phân quyền phía PHP và khung trang chủ Admin / User.
- **B — Dương Văn Tài (No2 & No3):** Tìm kiếm / xóa thể loại và thêm mới thể loại (3 bước Nhập → Xác nhận → Hoàn tất).
- **C — Nguyễn Thái An (No13 phần T2):** Lịch sử mượn theo sách hoặc theo bạn đọc từ dữ liệu mẫu.

## Cấu trúc thư mục (T2)
```text
.
├── database/
│   ├── schema.sql                # DB quan_ly_thu_vien (6 bảng + FK + index)
│   └── seed.sql                  # Dữ liệu mẫu dùng chung cho A, B, C
├── docs/
│   └── CONVENTIONS.md            # Quy ước DB, API và Git
├── final-api/
│   └── app/
│       ├── common/               # api.php, db.php, db.local.php.example, auth.php
│       ├── controller/           # common.php, announcement.php (mẫu), categories.php
│       └── model/                # announcement.php (mẫu), category.php
└── final-frontend/
    └── src/
        ├── assets/main.css       # Hệ thống giao diện dùng chung
        ├── components/           # AppHeader.vue
        ├── router/               # authRoutes.js (A), catalogRoutes.js (B), loanRoutes.js (C)
        ├── services/api.js       # Lớp gọi API dùng chung (C)
        ├── stores/auth.js        # Trạng thái đăng nhập dùng chung (A)
        └── views/
            ├── auth/             # LoginView.vue, AdminHomeView.vue, UserHomeView.vue (A)
            ├── categories/       # CategoryListView.vue, CategoryCreateView.vue (B)
            └── loans/            # LoanHistoryView.vue (C)
```

## Hướng dẫn cài đặt & chạy cục bộ

### 1. Import cơ sở dữ liệu MySQL
```powershell
mysql -u root -p --default-character-set=utf8mb4 < database/schema.sql
mysql -u root -p --default-character-set=utf8mb4 < database/seed.sql
```

*(Nếu MySQL cục bộ khác cấu hình mặc định `127.0.0.1:3306 / root / mật khẩu rỗng`, copy `final-api/app/common/db.local.php.example` thành `final-api/app/common/db.local.php` và chỉnh lại).*

### 2. Chạy Backend (`final-api`)
```powershell
cd final-api
php -S 127.0.0.1:8000
```

### 3. Chạy Frontend (`final-frontend`)
```powershell
cd final-frontend
npm install
npm run dev
```

Mở trình duyệt tại `http://localhost:5173`.

## Tài khoản mẫu (`database/seed.sql`)

| Vai trò | Tài khoản đăng nhập | Mật khẩu | Trạng thái |
|---|---|---|---|
| Thủ thư (Admin) | `admin001`, `admin002` | `Admin123` | Hoạt động |
| Giáo viên (User) | `gv.lan@library.edu.vn`, `gv.hung@library.edu.vn` | `User1234` | Hoạt động |
| Sinh viên (User) | `sv.minh@library.edu.vn`, `sv.hoa@library.edu.vn` | `User1234` | Hoạt động |
| Bạn đọc (User) | `sv.chua_kich_hoat@library.edu.vn` | `User1234` | Chưa kích hoạt (`status = 0`) |
| Bạn đọc (User) | `sv.bikhoa@library.edu.vn` | `User1234` | Bị khóa (`status = 2`) |
