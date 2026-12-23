# Nghiệm thu thành viên A — T2

> Báo cáo lịch sử T2. Phần A hiện đã mở rộng T4/T5; trạng thái mới nhất tại [implementation-report.md](member-a/implementation-report.md).

**Trạng thái: T2_MEMBER_A_BLOCKED (chưa đủ điều kiện kết luận T2_MEMBER_A_PASS).**
Mã chức năng A đã triển khai; checklist bắt buộc: **29 PASS / 0 FAIL / 19 BLOCKED / 0 NOT RUN**.
Không đồng nhất kiểm thử logic store hoặc HTTP proxy với kiểm thử giao diện trình duyệt.

## Phạm vi và nền mã

- Repository: https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien
- Workspace: `D:\web\final_project-team_12-quan_ly_thu_vien`.
- Nhánh: `feat/a-login-home`; commit gốc `f3027899b9d1e4d79388c34b546751d32de62cd5`.
- Đã fetch origin; main không có commit mới hơn. Connector GitHub không trả về PR nào tại lần kiểm tra.
- Người dùng đã cho phép commit và push nhánh feat/a-login-home. Chưa tạo PR hay merge. Review phần A giao thành viên B.
- Theo assigne_list.md, T2 chỉ gồm No1: đăng nhập/đăng xuất, phân quyền và khung hai trang chủ.
- Không sửa schema/seed gốc, không viết lại chức năng B hoặc nghiệp vụ C.

## Môi trường xác minh ngày 20/12/2026

| Thành phần | Thực tế | Kết luận |
|---|---|---|
| OS | Windows 10 Pro 10.0.19045, PowerShell 5.1 | Đã kiểm tra |
| PHP chạy API | XAMPP PHP 8.1.25, `D:\xampp\php\php.exe` | Lệch yêu cầu 8.6.x |
| PHP portable | 8.6.1 NTS x64, checksum SHA256 khớp nguồn chính thức | BLOCKED: VCRUNTIME140.dll 14.40 không tương thích bản build cần 14.52 |
| Node dùng build/test store | Portable 26.14.0; tải và kiểm tra checksum chính thức | Đúng bản mốc; chạy được trên máy |
| Node hệ thống/dev server hiện chạy | 24.19.0, npm 11.17.0 | Không gỡ hoặc sửa bản hệ thống |
| Vue | 3.5.47 (dependencies có sẵn theo lockfile) | Đúng yêu cầu |
| Vite | 6.4.6 | Build thành công bằng Node 26 |
| Database | MariaDB 10.4.32 của XAMPP, instance cô lập cổng 3307 | Tương thích PDO MySQL; chưa nghiệm thu trên Oracle MySQL |
| Extensions PHP | PDO, pdo_mysql, mbstring, session, json, openssl, fileinfo; curl dùng test | Đã kiểm tra trên PHP 8.1 |
| Browser | CUA không có browser; tạo Chrome báo unavailable; native helper báo pipe không tồn tại | UI/console/network trình duyệt BLOCKED |

Nguồn phiên bản: [PHP Windows downloads](https://www.php.net/downloads.php?os=windows),
[Node 26.14.0](https://nodejs.org/en/download/archive/v26.14.0).
Bản PHP tải từ nguồn chính thức không phải bản thử nghiệm. Không cài Visual C++ runtime toàn hệ thống để tránh thay đổi môi trường ngoài dự án.

## Chức năng đã viết

- Một form tiếng Việt cho Admin/User, gửi `login` và `password`; không có chọn role.
- PHP validate kiểu dữ liệu, UTF-8, bắt buộc, độ dài; password giữ nguyên khoảng trắng; lỗi theo trường HTTP 422.
- Tìm users.email trước; tìm thấy User thì không fallback admins kể cả sai password.
- password_verify; phân biệt chưa kích hoạt/bị khóa sau khi mật khẩu đúng; từ chối status lạ.
- Chỉ Admin có actived_flag=1 được đăng nhập. User hợp lệ cập nhật last_login.
- Session quay ID, tách admin/user, loại bỏ vai trò cũ; chỉ lưu danh sách thông tin công khai.
- me và các hàm require_* kiểm tra lại trạng thái DB. Phiên bị khóa/vô hiệu hóa bị hủy.
- Logout xóa dữ liệu session, hủy session phía server và hết hạn cookie.
- Cookie HttpOnly/SameSite=Lax, Secure khi PHP nhận HTTPS trực tiếp. Session strict mode; session chỉ qua cookie.
- Router đợi kiểm tra phiên; chưa đăng nhập/sai role về login; không tự chuyển login sang trang cấm nên tránh vòng lặp.
- Store chia sẻ Promise cho me đồng thời, chỉ khởi tạo một lần; mỗi lần điều hướng trang bảo vệ kiểm tra lại me.
- Revision ngăn me cũ ghi đè login mới. Phân biệt 401, lỗi mạng (0), server và phản hồi không hợp lệ (502).
- App ẩn nội dung bảo vệ trong lúc kiểm tra/lỗi/sai role; kiểm tra lại khi pageshow.
- Login có nút hiện/ẩn mật khẩu, Enter, loading, chống submit lặp, lỗi trường và lỗi chung; giữ login khi lỗi.
- Header: tên theo vai trò, avatar 32x32, ảnh user hoặc icon thay thế, menu click ngoài/Escape, giờ đăng nhập Y-m-d H:i.
- Logout chỉ xóa state sau phản hồi JSON thành công; lỗi request/HTML bất thường giữ tài khoản và báo lỗi.
- Admin home nối hai route thể loại B và route history C. Các chức năng T4/T5 hiển thị trạng thái chưa sẵn sàng.
- User home hiển thị Tra cứu sách/Sách của tôi/Hồ sơ theo mốc T5; My Profile trong menu được vô hiệu hóa có chú thích T5.
- Không có thống kê giả, tài khoản viết cứng trong UI, localStorage xác thực hoặc link quên mật khẩu giả.

## File tạo mới

- `final-api/app/controller/auth.php`
- `final-api/app/model/auth.php`
- `tests/prepare-test-db.php`
- `tests/auth-api.php`
- `tests/auth-store.mjs`
- `docs/T2_MEMBER_A.md`
- `docs/T2_MEMBER_A_PR.md` — nội dung PR chuẩn bị sẵn, chưa đăng.

## File chỉnh sửa

- `.gitignore`: bỏ qua .runtime.
- `final-api/app/common/auth.php`: session/cookie/logout.
- `final-frontend/src/stores/auth.js`: store và API auth.
- `final-frontend/src/router/index.js`: guard.
- `final-frontend/src/App.vue`: render sau kiểm tra quyền/pageshow.
- `final-frontend/src/components/AppHeader.vue`: tài khoản, avatar, menu/logout.
- `final-frontend/src/views/auth/LoginView.vue`, `AdminHomeView.vue`, `UserHomeView.vue`.
- `final-frontend/src/services/api.js`: từ chối response thành công không đúng JSON contract; sửa nhỏ cần thiết để không logout giả khi proxy trả HTML. Giữ nguyên API export của C.
- `final-frontend/vite.config.js`: thêm proxy ảnh /web/avatar.
- `authRoutes.js` đã đủ route/meta role nên giữ nguyên.

## Kiến trúc và API

Vue Composition API → services/api.js (credentials include) → Vite proxy /app → PHP Controller → AuthModel/PDO → MariaDB.
Quyền quyết định từ DB/session; thay role ở trình duyệt không cấp được quyền API.

| Endpoint | Method | Kết quả |
|---|---|---|
| /app/controller/auth.php?action=login | POST | 200 + account; 422 validation; 401 sai thông tin; 403 User không hoạt động |
| /app/controller/auth.php?action=me | GET | 200 + account đã kiểm tra DB; 401 không có phiên hợp lệ |
| /app/controller/auth.php?action=logout | POST | 200 + data=null, session bị thu hồi |
| /app/controller/categories.php | GET/POST/DELETE | B giữ nguyên; guest 401, User 403, Admin thao tác được |

Login body: `{"login":"admin001","password":"Admin123"}`.
Response chuẩn: `{"success":true,"code":200,"message":"Đăng nhập thành công.","data":{"id":1,"login_id":"admin001","role":"admin","logged_in_at":"Y-m-d H:i"},"errors":{}}`.
User data gồm id/email/name/type/user_code/avatar/role/logged_in_at. Không trả password, hash, activation/reset token.
Unknown action 400; sai method 405; exception hệ thống được starter xử lý JSON 500, không lộ SQL cho browser.

Luồng: validate → users → password → status → cập nhật last_login → auth_login_user; nếu không có users thì admins → actived_flag/password → auth_login_admin.
Login thành công luôn về /admin hoặc /user; không nhận URL redirect từ query.

## DB test và cách chạy lại trên Windows

SQL gốc có USE và TRUNCATE: **không import trực tiếp để thử trên DB hiện có**.
Đã tạo instance mới tại `.runtime/mysql`, bind 127.0.0.1:3307, DB mới có tiền tố `quan_ly_thu_vien_test_a_`.
Script tạo DB dùng tên thời gian, CREATE không IF NOT EXISTS; thay mọi tên DB gốc trong bản SQL trong bộ nhớ rồi mới chạy.
Script dừng nếu db.local.php đã tồn tại; không tự ghi đè cấu hình.

Cấu hình B tồn tại từ trước đã được chuyển nguyên vẹn vào `.runtime/db.local.before-a.php` (ignored).
Cấu hình hiện tại trỏ vào DB test A. Không đưa các file cấu hình này lên Git.
Muốn phục hồi B: dừng server demo, lưu cấu hình test A riêng rồi chép bản backup về db.local.php; không phục hồi khi đang test A.

Mở PowerShell ở repository:

```powershell
Set-Location 'D:\web\final_project-team_12-quan_ly_thu_vien'
# Nếu DB test chưa chạy, mở một terminal riêng:
& 'D:\xampp\mysql\bin\mysqld.exe' --defaults-file=D:/web/final_project-team_12-quan_ly_thu_vien/.runtime/mysql/my.ini --bind-address=127.0.0.1 --port=3307
```

Trên máy mới, tạo datadir mới trước bằng mysql_install_db.exe --datadir=<thư mục riêng> --port=3307.
Không dùng datadir XAMPP đang chứa dữ liệu. Sau khi instance chạy, chỉ khi CHƯA có db.local.php:
`& 'D:\xampp\php\php.exe' tests\prepare-test-db.php`.
Lệnh này không cần chạy lại với DB đã chuẩn bị trong phiên này.

Backend (terminal riêng; dùng đường dẫn session ghi được, không dùng mặc định XAMPP bị lỗi quyền):

```powershell
Set-Location 'D:\web\final_project-team_12-quan_ly_thu_vien'
New-Item -ItemType Directory -Force .runtime\sessions | Out-Null
& 'D:\xampp\php\php.exe' -d session.save_path=D:/web/final_project-team_12-quan_ly_thu_vien/.runtime/sessions -S 127.0.0.1:8000 -t final-api
```

Frontend (terminal riêng):

```powershell
Set-Location 'D:\web\final_project-team_12-quan_ly_thu_vien'
$env:Path = "$PWD\.runtime\node26\node-v26.14.0-win-x64;" + $env:Path
Set-Location final-frontend
# node_modules có sẵn, lockfile không đổi; không cần npm ci ở phiên này.
# Máy mới cần: npm.cmd ci
npm.cmd run dev
```

Địa chỉ: **http://localhost:5173/login**; PHP **http://127.0.0.1:8000**.
Cùng một host frontend xuyên suốt phiên; cookie được proxy về backend.
Vite đã có credentials/CORS allowlist localhost/127.0.0.1:5173; không mở origin wildcard.

Chạy kiểm thử ở root (PHP + Vite + DB đang chạy):

```powershell
& 'D:\xampp\php\php.exe' tests\auth-api.php
& 'D:\xampp\php\php.exe' tests\auth-api.php http://localhost:5173
& '.\.runtime\node26\node-v26.14.0-win-x64\node.exe' tests\auth-store.mjs
Get-ChildItem final-api,tests -Filter *.php -Recurse | ForEach-Object { & 'D:\xampp\php\php.exe' -l $_.FullName }
git diff --check
Set-Location final-frontend
$env:Path = "$PWD\..\.runtime\node26\node-v26.14.0-win-x64;" + $env:Path
npm.cmd run build
```

API tests chỉ chạy nếu DB đúng tiền tố test và cổng 3307; không chạy trên DB B/production.
Test tự phục hồi status, last_login/updated của tài khoản, xóa fixture User trùng tên và thể loại T2ATEST, logout ở finally.
Các fixture chỉ tồn tại trong DB test; các tài khoản seed vẫn là tài khoản demo thật.
Không giữ cookie/token trong tài liệu; cookie test dùng file tạm và xóa sau test.

## Tài khoản demo từ seed.sql

| Vai trò | Login | Mật khẩu demo | Trạng thái |
|---|---|---|---|
| Admin | admin001 / admin002 | Admin123 | Hoạt động |
| Giáo viên | gv.lan@library.edu.vn / gv.hung@library.edu.vn | User1234 | Hoạt động |
| Sinh viên | sv.minh@library.edu.vn / sv.hoa@library.edu.vn | User1234 | Hoạt động |
| Chưa kích hoạt | sv.chua_kich_hoat@library.edu.vn | User1234 | status=0 |
| Bị khóa | sv.bikhoa@library.edu.vn | User1234 | status=2 |

Đã kiểm chứng password_verify bằng đăng nhập API thật, không sửa hash seed.

## Checklist thực tế

Kết quả cuối sau sửa lỗi session.save_path và sửa cookie jar trong test harness.
Lượt chạy ban đầu thất bại do quyền ghi session XAMPP; lượt chạy cuối API không còn FAIL.
Lỗi harness trước đó nạp thêm cookie cũ khiến B10 sai; đã tách request kiểm tra cookie cũ khỏi cookie jar hiện hành.

| Mã | Trường hợp | Kết quả | Bằng chứng / lý do |
|---|---|---|---|
| A01 | Bỏ trống login | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| A02 | Login dưới 4 ký tự | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| A03 | Bỏ trống password | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| A04 | Password dưới 6 ký tự | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| A05 | Tài khoản không tồn tại | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| A06 | Sai mật khẩu | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| A07 | Admin hợp lệ | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| A08 | Giáo viên hợp lệ | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| A09 | Sinh viên hợp lệ | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| A10 | User chưa kích hoạt | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| A11 | User bị khóa | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| A12 | Admin không hoạt động | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| A13 | Không fallback User → Admin | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| A14 | Cập nhật last_login | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| B01 | me trước đăng nhập | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| B02 | me sau Admin đăng nhập | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| B03 | me sau User đăng nhập | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| B04 | Refresh giữ đăng nhập | BLOCKED | Không có trình duyệt/Computer Use khả dụng; chưa kiểm thử UI thực tế. |
| B05 | Đăng xuất | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| B06 | me sau logout | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| B07 | Phiên cũ bị thu hồi | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| B08 | User bị khóa khi đang đăng nhập | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| B09 | Admin bị vô hiệu hóa khi đang đăng nhập | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| B10 | Một vai trò trong mỗi phiên | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| C01 | Khách gọi categories | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| C02 | User gọi categories | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| C03 | Admin gọi categories | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| C04 | User truy cập /admin | BLOCKED | Không có trình duyệt/Computer Use khả dụng; chưa kiểm thử UI thực tế. |
| C05 | Admin truy cập /user | BLOCKED | Không có trình duyệt/Computer Use khả dụng; chưa kiểm thử UI thực tế. |
| C06 | Khách truy cập /admin/categories/new | BLOCKED | Không có trình duyệt/Computer Use khả dụng; chưa kiểm thử UI thực tế. |
| C07 | Chuyển trang khi hết phiên | BLOCKED | Không có trình duyệt/Computer Use khả dụng; chưa kiểm thử UI thực tế. |
| C08 | Không có redirect loop | BLOCKED | Không có trình duyệt/Computer Use khả dụng; chưa kiểm thử UI thực tế. |
| D01 | Login form | BLOCKED | Không có trình duyệt/Computer Use khả dụng; chưa kiểm thử UI thực tế. |
| D02 | Loading/chống submit lặp | BLOCKED | Không có trình duyệt/Computer Use khả dụng; chưa kiểm thử UI thực tế. |
| D03 | Validation giao diện | BLOCKED | Không có trình duyệt/Computer Use khả dụng; chưa kiểm thử UI thực tế. |
| D04 | Điều hướng Admin | BLOCKED | Không có trình duyệt/Computer Use khả dụng; chưa kiểm thử UI thực tế. |
| D05 | Điều hướng User | BLOCKED | Không có trình duyệt/Computer Use khả dụng; chưa kiểm thử UI thực tế. |
| D06 | Header/menu tài khoản | BLOCKED | Không có trình duyệt/Computer Use khả dụng; chưa kiểm thử UI thực tế. |
| D07 | Logout giao diện | BLOCKED | Không có trình duyệt/Computer Use khả dụng; chưa kiểm thử UI thực tế. |
| D08 | Responsive | BLOCKED | Không có trình duyệt/Computer Use khả dụng; chưa kiểm thử UI thực tế. |
| D09 | F5 và Back | BLOCKED | Không có trình duyệt/Computer Use khả dụng; chưa kiểm thử UI thực tế. |
| D10 | Console JavaScript | BLOCKED | Không có trình duyệt/Computer Use khả dụng; chưa kiểm thử UI thực tế. |
| E01 | Vue gọi PHP qua proxy | BLOCKED | Không có trình duyệt/Computer Use khả dụng; chưa kiểm thử UI thực tế. |
| E02 | PHP kết nối DB | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| E03 | Admin mở thể loại từ Vue | BLOCKED | Không có trình duyệt/Computer Use khả dụng; chưa kiểm thử UI thực tế. |
| E04 | Thêm thể loại test | PASS | API thật + DB test; chạy trực tiếp và/hoặc qua Vite proxy. |
| E05 | User không thao tác được API Admin | PASS | C02 trả 403; không thực thi thao tác. |
| E06 | Route lịch sử C hoạt động | BLOCKED | Route /admin/history giữ nguyên; C chưa có API/view nghiệp vụ. |

Tổng checklist yêu cầu: **48 ca = 29 PASS + 0 FAIL + 19 BLOCKED + 0 NOT RUN**.
E01 vẫn BLOCKED vì chưa chạy Vue trong browser; kiểm thử HTTP qua Vite riêng đã PASS.
E05 được chứng minh bằng User bị từ chối ngay tại require_admin trước nghiệp vụ.
E06: file route không thay đổi; chưa thể nghiệm thu chức năng của C.

Kiểm thử bổ sung: **8 API PASS** (types, password giữ khoảng trắng, method, action, không lộ secret, cookie flags, role đầu vào bị bỏ qua, status lạ bị chặn);
**8 store PASS** (khởi tạo/cache/chống request trùng, 401, 500, logout lỗi giữ state, response HTML không logout, chống me cũ, logout thành công, lỗi mạng).
Các kiểm thử store dùng HTTP giả lập và được ghi rõ trong source.
Tổng ca tự động có mã: **36 API + 8 store = 44 PASS**; không cộng lặp 2 lần chạy trực tiếp/proxy.
Ngoài ra PHP lint và frontend build PASS, diff --check PASS. Build không chứng minh UI responsive hoặc không lỗi console.

## Hướng dẫn B/C và phụ thuộc

B đăng nhập admin001, vào /admin/categories hoặc /admin/categories/new; cookie tự được gửi.
Đã thử GET danh sách, POST tạo thể loại thật và DELETE fixture trong DB test. User gọi API này trả 403.
Không sửa controller/model/categories, catalogRoutes hay loanRoutes.
C giữ /admin/history; view hiện vẫn là khung và **chưa có ledger_history.php**. C cần triển khai nghiệp vụ No13.
C có thể dùng require_admin() từ common/auth.php và services/api.js như cũ.
Ảnh User cần file thực tế trong final-api/web/avatar; chưa có avatar mẫu trong seed.

## Giới hạn và bước nghiệm thu còn lại

1. Chưa có bằng chứng UI: login/loading/validation, điều hướng, menu/Escape/click ngoài, ảnh, logout lỗi, F5/Back, mobile, console/network.
   CUA báo Chrome unavailable; native pipe helper không tồn tại. Không ghi PASS cho các ca này.
2. PHP 8.6.1 cần runtime tương thích trước khi chạy lại toàn bộ API/lint; hiện chỉ có bằng chứng trên PHP 8.1.25.
3. DB hiện là MariaDB của XAMPP; cần chạy lại trên MySQL nếu giảng viên yêu cầu Oracle MySQL chính xác.
4. Secure cookie chỉ được xác minh bằng cấu hình mã nguồn cho HTTPS; chưa có local HTTPS test.
5. Chưa nghiệm thu được history C. Giữ route và trạng thái chờ, không tự viết nghiệp vụ thay C.
6. Node 26 chạy được và build/store PASS, còn dev server hiện dùng Node hệ thống 24.19.0; lệnh phía trên dùng portable 26 khi khởi động lại.
7. T4: quên mật khẩu, quản lý/đăng ký bạn đọc, kích hoạt/email thật. T5: hồ sơ, tra cứu/sách của tôi và phần tổng quan C.

Đề xuất: hoàn tất môi trường PHP 8.6 và kết nối browser, chạy 19 ca BLOCKED; B review auth và C ghép history.
Chỉ đổi thành T2_MEMBER_A_PASS khi các yêu cầu bắt buộc của A được kiểm thử đạt và sai lệch môi trường được xử lý.
