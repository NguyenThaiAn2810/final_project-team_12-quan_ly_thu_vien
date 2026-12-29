# No4 — Hệ thống Quản lý Thư viện (Nhóm 12)

Dự án gồm API PHP (`final-api`), giao diện Vue 3 (`final-frontend`) và MySQL (`database/`).

## Thành viên và phân công — Nhóm 12

| Thành viên | Phạm vi trách nhiệm |
|---|---|
| **A — Phan Thanh Dũng** (`dung0611`) | No1, No8, No9, No14, No15, No16: đăng nhập/phân quyền, tài khoản và bạn đọc, đăng ký/kích hoạt email, quên/reset mật khẩu, hồ sơ; Batch xóa tài khoản chưa kích hoạt (NC); tích hợp điều hướng Home; review phần C. |
| **B — Dương Văn Tài** | No2–7, No10, No17: thể loại, kho sách, sửa bạn đọc, tra cứu sách; NC popup chi tiết và xem ảnh bìa lớn ở No17; review phần A. |
| **C — Nguyễn Thái An** | No11–13, No18: mượn/trả/gia hạn, lịch sử mượn, Sách của tôi; tổng quan hôm nay trên Home Admin; NC popup chi tiết ở No13; review phần B. |

Đây là phạm vi phân công, không phải xác nhận hoàn thành. Batch và các mục NC là tùy chọn theo [bảng phân công](assigne_list.md).

## T5 — kiểm tra tích hợp ngày 29/12/2026

[PR #4](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/4) vẫn mở vào `Dev` tại `9c4a348`. B (`dtai168`) đã approve bản `9f7f3ac`; bản sửa mới `a338a26` xử lý góp ý email/hồ sơ và hồi quy validation No10, cần B xem lại. No10 và No17 của B đã có trong Dev. Sáu ca No11–12 tiếp tục lỗi giống nhau khi đối chứng mới trên Dev và A; No18 và Dashboard còn ở nhánh C riêng. Đây chưa phải nghiệm thu cả nhóm.

Xem [checklist theo màn hình](docs/member-a/t5-integration-report.md), [chạy Linux và demo](docs/member-a/handover.md), [kết quả kiểm thử](docs/member-a/test-report.md), [review C](docs/member-a/review-member-c.md) và [cách chạy trên Windows](docs/member-a/windows-setup.md). PHP cần hỗ trợ Argon2id để lưu mật khẩu bạn đọc mới; tài khoản bcrypt cũ vẫn dùng được.

## Tích hợp T5 qua Dev

1. Tạo nhánh tính năng từ `origin/Dev` sau khi chạy `git fetch origin`. Ví dụ: `git switch --no-track -c feat/a-ten-chuc-nang origin/Dev`. Nếu đã có nhánh, đối chiếu thay đổi với Dev trước khi ghép.
2. Commit trên nhánh riêng, chạy kiểm thử và đẩy bằng `git push -u origin HEAD`. Mở PR với **base là Dev**. B review A, C review B, A review C.
3. Sau review, ghép từng PR vào Dev và kiểm thử lại với dữ liệu thử. Khi các luồng chính đã đạt, mở PR **từ Dev vào main** và ghi rõ SHA đã kiểm thử. Giữ main làm nhánh mặc định. Không đẩy trực tiếp vào main hay Dev.

### Kiểm tra trước khi bàn giao

- **A** đăng nhập bằng hai vai trò, kiểm tra menu, khóa tài khoản, hồ sơ, kích hoạt và cấp lại mật khẩu. Xem [hướng dẫn bàn giao](docs/member-a/handover.md) để chuẩn bị cơ sở dữ liệu và email thử.
- **B** đối chiếu kho sách với thay đổi của No10 và No17. Kiểm tra sửa bạn đọc, tra cứu công khai và số lượng còn lại.
- **C** kiểm tra lập phiếu, gia hạn, nhận trả, lịch sử và No18. Khi ghép tổng quan, giữ các liên kết kho sách, lập phiếu và sổ cái trên trang chủ thủ thư.
- Chạy `php -l` cho các tệp PHP thay đổi và `npm run build` trong `final-frontend`. Kiểm thử Vue → PHP → MySQL. Ghi riêng các ca đạt, lỗi và chưa chạy cho từng bản tích hợp.

Theo dõi [issue #3](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/issues/3) cho phần A. Các báo cáo ngày 22/12/2026 phản ánh lần nghiệm thu trước khi ghép kho sách ở PR #2. Sau khi C tích hợp No18 và tổng quan, nhóm cần chạy lại No10, No13, No17 và các luồng mượn trả trên cùng SHA Dev.

## Tài liệu dự án
- Lịch sử nghiệm thu Windows và phạm vi kiểm thử Linux: [docs/member-a/acceptance-report.md](docs/member-a/acceptance-report.md)
- Bàn giao toàn bộ phần A (No1/8/9/14/15/16): [docs/member-a/implementation-report.md](docs/member-a/implementation-report.md)
- Chạy Windows và migration bắt buộc: [docs/member-a/windows-setup.md](docs/member-a/windows-setup.md)
- Đăng ký bạn đọc, quy tắc mật khẩu và email kích hoạt: [docs/REGISTRATION.md](docs/REGISTRATION.md)
- Bảng phân công & quy định mốc nộp: [assigne_list.md](assigne_list.md)
- Đặc tả chức năng No4: [No4_quan_ly_thu_vien.md](No4_quan_ly_thu_vien.md)
- Quy ước DB, API & Git (T2): [docs/CONVENTIONS.md](docs/CONVENTIONS.md)

## Phạm vi ban đầu ở mốc T2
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

### 1. Chuẩn bị cơ sở dữ liệu MySQL

Chỉ chạy hai lệnh dưới đây trên cơ sở dữ liệu mới. Với cơ sở dữ liệu đã có dữ liệu, hãy sao lưu và làm theo [hướng dẫn migration phần A](docs/member-a/windows-setup.md).
```powershell
mysql -u root -p --default-character-set=utf8mb4 --execute="source database/schema.sql"
mysql -u root -p --default-character-set=utf8mb4 --execute="source database/seed.sql"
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
npm ci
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
