# No4 — Hệ thống Quản lý Thư viện · Nhóm 12

Dự án cuối kỳ môn Phát triển ứng dụng web: API PHP trong `final-api/`, giao diện Vue 3 trong `final-frontend/` và cơ sở dữ liệu MySQL trong `database/`.

Tài liệu này mô tả toàn bộ phạm vi T2–T5. Mã nguồn và mức hoàn thành có thể khác nhau giữa các nhánh. Phân công là trách nhiệm triển khai, kiểm thử và bàn giao; chỉ xác nhận hoàn thành khi có bằng chứng trên đúng commit đã tích hợp.

## 1. Ai chịu trách nhiệm việc gì?

Mỗi thành viên làm trọn phần được giao từ DB → PHP/API → Vue → kiểm thử → tài liệu. Thành viên review hỗ trợ kiểm tra; trách nhiệm hoàn thiện vẫn thuộc người thực hiện.

- **Trách nhiệm:** phạm vi được giao, không phải kết quả hoàn thành.
- **Đã triển khai:** có mã trên SHA/nhánh được chỉ rõ, chưa mặc nhiên nằm trong Dev/main.
- **Đã tích hợp:** mã đã vào nhánh chung tại SHA xác định, chưa mặc nhiên đạt nghiệm thu.
- **Đã nghiệm thu:** có bằng chứng kiểm thử đủ yêu cầu trên đúng SHA đã tích hợp; review/approve hoặc Git báo clean không thay thế bước này.

| Thành viên | Chức năng chịu trách nhiệm chính | Nâng cao, tùy chọn | Review chéo |
|---|---|---|---|
| **A — Phan Thanh Dũng** (`dung0611`) | **No1, No8, No9, No14, No15, No16**: tài khoản, phân quyền, khung Home/điều hướng, danh sách và tạo bạn đọc, đăng ký/kích hoạt email, quên/reset mật khẩu, hồ sơ | Batch xóa tài khoản chưa kích hoạt | A review C |
| **B — Dương Văn Tài** (`dtai168`) | **No2–7, No10, No17**: thể loại, quản lý kho sách, sửa bạn đọc, tra cứu sách công khai | Popup chi tiết và xem ảnh bìa lớn ở No17 | B review A |
| **C — Nguyễn Thái An** (`NguyenThaiAn2810`) | **No11–13, No18 và Dashboard Admin**: lập phiếu, quy định mượn/gia hạn, sổ cái, trả sách, lịch sử, Sách của tôi, thống kê trang chủ | Popup chi tiết ở No13 | C review B |

### Các ranh giới cần thống nhất

| Phần giao nhau | Người chịu trách nhiệm | Cách phối hợp |
|---|---|---|
| No9 tạo bạn đọc / No10 sửa bạn đọc | A làm **No9**, B làm **No10** | B dùng lại form và validation của A theo chế độ sửa; giữ ảnh/mật khẩu cũ nếu để trống. Cùng kiểm tra `readers.php`, `ReaderFields.vue` và liên kết từ No8. |
| Home Admin / Dashboard | A làm khung Home, quyền, header và tám liên kết; **C làm nghiệp vụ, số liệu, API và giao diện Dashboard** | C thêm bốn thẻ và bảng năm phiếu quá hạn lâu nhất dưới menu hiện có; giữ điều hướng của A. |
| Số lượng còn trong kho | B làm quản lý/hiển thị kho; C làm nghiệp vụ phiếu mượn/trả | Dùng cùng dữ liệu: còn lại = tổng số cuốn − số phiếu chưa trả. C bảo đảm transaction và xử lý đồng thời; B đối chiếu lại hiển thị. |
| Tài khoản và quy định mượn | A cung cấp bạn đọc, trạng thái và loại; C triển khai quy định | C đọc `loan_rules` theo `users.type`; kiểm tra tài khoản hoạt động, hạn mức, quá hạn, mượn trùng và quyền sở hữu phiếu. |
| Router, header, lớp gọi API, DB dùng chung | Người sửa chức năng phối hợp với người phụ trách phần liên quan | Nêu rõ thay đổi trong PR, giữ route/hợp đồng API đang dùng; migration có hướng dẫn và dữ liệu thử. |

## 2. Phân công theo chức năng và mốc nộp

**BB** = bắt buộc. **NC** = nâng cao, chỉ làm sau khi BB ổn định và đã tích hợp. Các con số dưới đây là điểm khối lượng theo [bảng phân công gốc](assigne_list.md), không phải tỷ lệ hoàn thành.

| Chức năng | Người thực hiện | Phạm vi BB và ghi chú NC | Mốc | BB | NC |
|---|---|---|---|---:|---:|
| No1 · Login + Home | **A — Phan Thanh Dũng** | Đăng nhập/đăng xuất, phân quyền, hai Home; quên mật khẩu | T2: login/quyền/khung Home; T4: quên mật khẩu | 3 | — |
| No8 · Tìm kiếm bạn đọc | **A — Phan Thanh Dũng** | Tìm/lọc/phân trang, khóa/mở, xóa có điều kiện, reset mật khẩu | T4 | 2 | — |
| No9 · Thêm bạn đọc | **A — Phan Thanh Dũng** | Luồng nhập → xác nhận → hoàn tất, mã SV/GV và ảnh | T4 | 1 | — |
| No14 · Đăng ký | **A — Phan Thanh Dũng** | Đăng ký bạn đọc, gửi email kích hoạt | T4 | 2 | — |
| No15 · Kích hoạt email | **A — Phan Thanh Dũng** | Kiểm tra token/hạn và kích hoạt tài khoản | T4 | 1 | — |
| No16 · Hồ sơ | **A — Phan Thanh Dũng** | Xem/sửa hồ sơ, ảnh, đổi mật khẩu | T5 | 2 | — |
| Batch xóa user chưa kích hoạt | **A — Phan Thanh Dũng** | Không có BB; Batch/cron là tùy chọn | NC: T5 | — | 1 |
| No2 · Tìm/xóa thể loại | **B — Dương Văn Tài** | Tìm kiếm và xóa đúng điều kiện | T2 | 1 | — |
| No3 · Thêm thể loại | **B — Dương Văn Tài** | Ba bước nhập → xác nhận → hoàn tất | T2 | 1 | — |
| No4 · Sửa thể loại | **B — Dương Văn Tài** | Sửa và kiểm tra dữ liệu | T4 | 1 | — |
| No5 · Tìm kiếm sách | **B — Dương Văn Tài** | Tra cứu kho, số đang mượn/còn lại | T4 | 2 | — |
| No6 · Thêm sách | **B — Dương Văn Tài** | ISBN, NXB, vị trí kệ, ảnh bìa và các trường theo đề | T4 | 2 | — |
| No7 · Sửa sách | **B — Dương Văn Tài** | Số lượng không nhỏ hơn số đang mượn | T4 | 2 | — |
| No10 · Sửa bạn đọc | **B — Dương Văn Tài** | Dùng lại form No9, sửa ảnh/mật khẩu theo chế độ tùy chọn | T5 | 1 | — |
| No17 · Tra cứu công khai | **B — Dương Văn Tài** | Tìm/lọc/phân trang, tồn kho, ngày dự kiến có lại, chi tiết; NC: popup/ảnh lớn | BB và NC: T5 | 1 | 1 |
| No11 · Lập phiếu mượn | **C — Nguyễn Thái An** | Quy định mượn, xác nhận, transaction/khóa dòng, chặn trùng/quá hạn | T4 | 3 | — |
| No12 · Sổ cái mượn–trả | **C — Nguyễn Thái An** | Tìm/lọc/phân trang, bốn nhóm quá hạn, trả, gia hạn | T4 | 3 | — |
| No13 · Lịch sử mượn | **C — Nguyễn Thái An** | Theo sách/bạn đọc; NC: popup chi tiết | BB: T2; NC: T5 | 1 | 1 |
| No18 · Sách của tôi | **C — Nguyễn Thái An** | Phiếu của chính mình, thẻ tóm tắt, gia hạn, lịch sử đã trả | T5 | 2 | — |
| Dashboard trên Home Admin | **C — Nguyễn Thái An** | Bốn thẻ thống kê và năm phiếu quá hạn lâu nhất, liên kết bộ lọc | T5 | 1 | — |
| **Tổng A** | | | | **11** | **1** |
| **Tổng B** | | | | **11** | **1** |
| **Tổng C** | | | | **10** | **1** |
| **Tổng nhóm** | | | | **32** | **3** |

Mốc nộp cộng dồn theo [assigne_list.md](assigne_list.md): T2 khoảng 20% khối lượng, T4 thêm khoảng 55%, T5 khoảng 25% còn lại. Giữ nguyên yêu cầu BB/NC và lịch gốc; bảng này không đặt lại hạn nộp.

### Phạm vi checkpoint T2 được giữ nguyên

- Khung chung A/B/C: starter PHP/Vue, DB sáu bảng và dữ liệu mẫu, lớp gọi API/header/quyền dùng chung theo tài liệu gốc.
- A: No1 đăng nhập/đăng xuất, quyền phía server, khung Home Admin/User; các phần tài khoản T4/T5 không phải yêu cầu T2.
- B: No2 tìm/xóa thể loại và No3 thêm thể loại qua ba bước.
- C: No13 lịch sử theo sách/bạn đọc từ DB mẫu.

Đây là phạm vi mốc gốc, không phải tuyên bố toàn bộ mã hiện tại chỉ có T2.

## 3. Trạng thái tích hợp và việc cần xử lý

Đối chiếu GitHub ngày **01/01/2027**, trước commit cập nhật tài liệu PR #15 này; đây là ảnh chụp trạng thái nhánh/PR, không phải lượt chạy lại kiểm thử. Lượt này chỉ kiểm tra Markdown, không chạy build/API hoặc nghiệm thu ứng dụng.

| Hạng mục | Trạng thái đã đối chiếu | Người xử lý tiếp |
|---|---|---|
| A · [PR #4](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/4) → Dev | HEAD `12c8be7`, đang mở, GitHub báo `mergeable=true / clean`; B đã approve bản cũ `9f7f3ac` | **B** review lại phần mới và thử ghép với Dev mới nhất; **A** xử lý phát hiện thuộc A |
| B · No10/No17 | PR #12 và #13 đã merge vào Dev; issue #5/#6 vẫn đang mở; chưa coi việc merge là nghiệm thu | **B** đối chiếu lại trên bản ghép và ghi bằng chứng |
| C · [#7](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/issues/7), [#8](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/issues/8), [#9](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/issues/9) | Các issue vẫn mở; báo cáo A ngày 29/12/2026 ghi sáu ca lỗi nền trên Dev/A; lượt này không chạy lại | **C** sửa mượn trùng, chặn mượn khi quá hạn, bốn nhóm lọc quá hạn; **A** review |
| C · [#10](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/issues/10), [#11](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/issues/11) | No18/Dashboard còn trên nhánh C `feat/t5-my-loans-dashboard` tại `50c6f03`, chưa tích hợp vào Dev/A | **C** hoàn thiện và mở PR vào Dev; **A** review |
| [PR #14](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/14) / [PR #15](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/15) | Hồ sơ bàn giao B / tài liệu phân công đang mở | C review B; nhóm review tài liệu |
| [PR #16](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/16) / [PR #17](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/17) | Đề nghị hoàn tác popup No17 trên Dev / phần sách T4 trên main; đều chưa merge | Nhóm xác minh lý do và ảnh hưởng trước khi quyết định |

SHA đầy đủ của snapshot:

- `main`: `ec621335909f824b597f6a4cd2b5e1fa50c43e6a`.
- `Dev`: `9c4a348ee2b7ed3413ceb443c7aadc6f331285df`.
- A / HEAD PR #4: `12c8be77158f80c059b6832be26924de1566c6b3`.
- Nhánh C `feat/t5-my-loans-dashboard`: `50c6f0327a0c618b83a29db82cf7972d7dcedbe5`.
- HEAD PR #15 trước lượt cập nhật này: `096fac106f93033b8d11e35f5f71cf397f370574`.

Nhánh A chứa Dev hiện tại, đi trước 20 commit và không thiếu commit từ Dev. Không có check-run CI trên HEAD PR #4 tại lúc đối chiếu; báo cáo local không thay kết quả nghiệm thu trên bản ghép.

**Thứ tự công việc:** B review A; C xử lý ngay #7–#11 theo từng phần có kiểm thử; A review C; nhóm quyết định merge và kiểm thử trên cùng một SHA Dev trước khi đề nghị đưa vào main. GitHub không có xung đột chỉ xác nhận khả năng ghép mã, chưa xác nhận nghiệp vụ đạt.

Prompt dùng trên OMP:

- [B: review lại PR #4 tại 12c8be7 và kiểm tra merge vào Dev](docs/team/prompt-review-b.md).
- [C: hoàn thiện ngay phần lưu thông, No18 và Dashboard](docs/team/prompt-complete-c.md).

## 4. Cách làm việc và bàn giao

1. Fetch GitHub, kiểm tra thay đổi local và đọc đặc tả trước khi làm. Dùng nhánh riêng từ Dev hoặc ghép Dev mới nhất vào nhánh đang làm sau khi đối chiếu; giữ lịch sử và công việc chưa commit.
2. PR tính năng có base là **Dev**. Review chéo: **B → A, C → B, A → C**. Tài liệu riêng cho main đi qua PR tài liệu như #15.
3. Mỗi PR ghi chức năng, issue, SHA, thay đổi DB/API/UI, kết quả PASS/FAIL/BLOCKED và phần chưa kiểm tra. Không dùng số liệu/ảnh giao diện viết cứng thay nghiệp vụ.
4. Chạy PHP lint, Vue build và kiểm thử phù hợp trên DB/SMTP fixture riêng. Dùng dữ liệu động để đối chiếu kho, phiếu và thống kê; kiểm tra quyền ở server.
5. Sau review, nhóm quyết định merge; chạy lại luồng bạn đọc → sách → mượn → gia hạn → trả → cập nhật kho/lịch sử trên **SHA Dev sau merge**. Chỉ mở PR Dev → main khi bản ghép đủ điều kiện.

BB gồm Vue → PHP → DB và gửi email thật theo bảng phân công. Mailpit kiểm tra luồng email trong môi trường thử; cần ghi riêng bằng chứng SMTP Internet và nhận thư thật khi nghiệm thu yêu cầu này.

## 5. Cấu trúc và tài liệu

| Đường dẫn | Nội dung |
|---|---|
| `database/` | Schema, seed và migration dùng chung |
| `final-api/app/common/` | DB, session/quyền, mail và tiện ích dùng chung |
| `final-api/app/controller/`, `model/` | API và truy cập dữ liệu theo chức năng A/B/C |
| `final-frontend/src/views/` | Giao diện tài khoản, bạn đọc, thể loại, sách và mượn/trả |
| `final-frontend/src/router/` | Các route tài khoản, kho sách, lưu thông |
| `tests/` | Kiểm thử và fixture; chạy theo hướng dẫn trên đúng nhánh |
| `docs/member-a/` | Hồ sơ và hướng dẫn phần A |
| `docs/team/` | Prompt phối hợp B/C |

- [Đặc tả No4](No4_quan_ly_thu_vien.md) và [phân công/BB–NC/mốc nộp](assigne_list.md).
- [Quy ước DB, API, Git](docs/CONVENTIONS.md).
- [Cài đặt Windows và migration](docs/member-a/windows-setup.md).
- [Đăng ký và kích hoạt email](docs/REGISTRATION.md).
- [Hồ sơ bàn giao A](docs/member-a/handover.md).
- [Báo cáo triển khai A đã có](docs/member-a/implementation-report.md) và [báo cáo nghiệm thu blocker lịch sử](docs/member-a/acceptance-report.md); giữ nguyên phạm vi/ngày/SHA ghi trong từng báo cáo, không coi là kết quả kiểm thử lượt này.
- [Báo cáo A tại commit được review](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/blob/12c8be77158f80c059b6832be26924de1566c6b3/docs/member-a/test-report.md).
- [Checklist T5 tại commit được review](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/blob/12c8be77158f80c059b6832be26924de1566c6b3/docs/member-a/t5-integration-report.md).
- [Hồ sơ B đang chờ ghép qua PR #14](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/tree/docs/b-t5-handover/docs/member-b).

Các báo cáo là bằng chứng cho ngày/SHA ghi trong tệp; đọc đúng nhánh trước khi sử dụng.

## 6. Cài đặt và chạy cục bộ

Yêu cầu theo bảng phân công: PHP **8.6.x**, Vue **3.5.x**, Node **26.x**, MySQL; PHP cần hỗ trợ Argon2id để tạo mật khẩu bạn đọc theo implementation hiện tại. Kiểm tra phiên bản thực tế và extension theo hướng dẫn trên nhánh đang chạy.

### Chuẩn bị DB và cấu hình

Chỉ import schema/seed vào DB thử mới. Nếu đã có dữ liệu, sao lưu và đọc [hướng dẫn migration](docs/member-a/windows-setup.md) của đúng nhánh trước khi cập nhật.

    mysql -u root -p --default-character-set=utf8mb4 --execute="source database/schema.sql"
    mysql -u root -p --default-character-set=utf8mb4 --execute="source database/seed.sql"

Copy `final-api/app/common/db.local.php.example` thành `db.local.php` cùng thư mục và điền DB local. Cấu hình mail theo `mail.local.php.example` và hướng dẫn đăng ký/bàn giao; giữ credential trong cấu hình local, ngoài Git.

### Backend — terminal 1, từ thư mục gốc repository

    cd final-api
    php -S 127.0.0.1:8000

### Frontend — terminal 2, từ thư mục gốc repository

    cd final-frontend
    npm ci
    npm run dev

Mở `http://localhost:5173`. Vite hiện proxy `/app` và `/web` đến `http://127.0.0.1:8000`; có thể đặt `VITE_API_PROXY_TARGET` nếu đổi cổng backend.

## Tài khoản mẫu (`database/seed.sql`)

Các giá trị dưới đây là dữ liệu demo công khai đã có trong seed, không phải credential triển khai. Chỉ dùng trên DB thử; không dùng trên môi trường thật hoặc đưa credential DB/SMTP/token cá nhân vào Git.

| Vai trò | Tài khoản đăng nhập | Mật khẩu | Trạng thái |
|---|---|---|---|
| Thủ thư (Admin) | `admin001`, `admin002` | `Admin123` | Hoạt động |
| Giáo viên (User) | `gv.lan@library.edu.vn`, `gv.hung@library.edu.vn` | `User1234` | Hoạt động |
| Sinh viên (User) | `sv.minh@library.edu.vn`, `sv.hoa@library.edu.vn` | `User1234` | Hoạt động |
| Bạn đọc (User) | `sv.chua_kich_hoat@library.edu.vn` | `User1234` | Chưa kích hoạt (`status = 0`) |
| Bạn đọc (User) | `sv.bikhoa@library.edu.vn` | `User1234` | Bị khóa (`status = 2`) |
