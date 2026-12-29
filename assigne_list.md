# Chia việc đồ án cuối kỳ

Mỗi đề chia cho **3 người**, theo **nhóm chức năng** (mỗi người làm trọn một mảng: DB → PHP → giao diện), không cắt theo số thứ tự màn hình.

**Điểm khối lượng** (để cân bằng): Dễ = 1 · Vừa = 2 · Khó = 3. Phần Bắt buộc của mỗi người nên chênh nhau không quá 2.

**Hai mức yêu cầu** (đánh dấu 2026-11-29, vì thời gian làm đồ án khoảng 1 tháng và sinh viên còn học các môn khác):

- **Bắt buộc (BB):** phải hoàn thành đủ, chạy được, đúng phân quyền phía server. Gồm toàn bộ đăng nhập / phân quyền, các màn hình tìm kiếm / đăng ký / sửa, nghiệp vụ chính của đề, **gửi email thật** và **giao diện Vue** (`final-frontend`) gọi `final-api`.
- **Nâng cao (NC):** điểm cộng, chỉ làm sau khi phần Bắt buộc của mình đã xong và đã ghép vào nhánh chung. Trong bảng, mục in nghiêng là Nâng cao cả mục; dòng có “— **NC:** …” thì phần sau dấu đó là Nâng cao, phần còn lại Bắt buộc.

| Hạng mục Nâng cao | Nếu không làm Nâng cao thì phần Bắt buộc là |
|---|---|
| Batch / cron (xóa user chưa kích hoạt, nhắc trả) | không có |
| Biểu đồ báo cáo (Chart.js) | thẻ số liệu + bảng số liệu (theo tháng, top 5) |
| Import / Export CSV | không có |
| Nhiều ảnh | 1 ảnh (1 cột tên tệp hoặc 1 dòng ảnh) |
| Popup | trang / route Vue riêng làm đúng chức năng đó |
| Xem ảnh lớn | ảnh thường trong trang |

**Tổng hợp điểm theo người (Bắt buộc + Nâng cao):**

| Đề | A (BB + NC) | B (BB + NC) | C (BB + NC) | Bắt buộc cả nhóm | Tổng |
|---|---|---|---|---|---|
| No1 | 10 + 1 | 8 + 3 | 9 + 4 | 27 | 35 |
| No2 | 10 + 1 | 12 + 0 | 12 + 1 | 34 | 36 |
| No3 | 10 + 1 | 8 + 4 | 10 + 2 | 28 | 35 |
| No4 | 11 + 1 | 11 + 1 | 10 + 1 | 32 | 35 |
| No5 | 12 + 1 | 11 + 1 | 12 + 1 | 35 | 38 |
| No6 | 11 + 2 | 11 + 0 | 12 + 1 | 34 | 37 |

**Yêu cầu môi trường chung (bắt buộc cho cả 6 đề; cập nhật 2026-12-06):**

| Thành phần | Phiên bản yêu cầu |
|---|---|
| PHP | **8.6.x** — bản mốc **8.6.0** |
| Vue.js | **3.5.x** — bản mốc **3.5.47** |
| Node.js | **26.x LTS** — bản mốc **26.14.0** |

**Tiến độ và hồ sơ nộp (5 tuần, chia 2–2–1):**

- **T2 — cuối tuần 2, khoảng 20% khối lượng:** chia nhóm, chốt A/B/C, cài môi trường, chạy khung PHP/Vue, có SQL và dữ liệu mẫu cho các chức năng đầu tiên trong bảng. A mới cần đăng nhập/đăng xuất, quyền phía server và khung trang chủ bằng tài khoản mẫu; chưa yêu cầu đăng ký, email, quên mật khẩu hoặc hồ sơ. Nộp mã nguồn, SQL mẫu, bảng phân công và demo các chức năng ghi T2.
- **T4 — cuối tuần 4, hoàn thành thêm khoảng 55%:** tích hợp các nghiệp vụ chính ghi T4; A hoàn thành quản lý tài khoản, đăng ký/kích hoạt, quên/reset mật khẩu và email thật theo đề. Nộp bản PHP + Vue đã ghép, SQL cập nhật, checklist theo A/B/C và danh sách lỗi còn lại.
- **T5 — cuối tuần 5, khoảng 25% còn lại:** hoàn thành các mục BB ghi T5, sửa lỗi và kiểm thử toàn hệ thống. Nộp mã nguồn cuối, SQL/dữ liệu mẫu, hướng dẫn cài/chạy và tài khoản demo, checklist BB/NC, kết quả kiểm thử, báo cáo cuối kỳ và đóng góp từng thành viên; demo luồng nghiệm thu của đề.

Mốc trong bảng là **hạn nộp cộng dồn**. Dòng có T2/T4 chỉ yêu cầu phần ghi T2 ở mốc đầu, phần còn lại phải xong T4. Mỗi chức năng đến hạn phải chạy từ Vue qua PHP xuống DB và kiểm tra quyền phía server; được dùng dữ liệu mẫu trong DB, không dùng dữ liệu viết cứng trên giao diện để thay chức năng. **Toàn bộ BB phải xong T5; các nghiệp vụ khó phải chạy được T4. NC ở T5 luôn tùy chọn, chỉ làm sau khi BB ổn định.** Tỷ lệ 20%–55%–25% là khối lượng dự kiến, không phải tỷ lệ điểm chấm; điểm BB/NC trong bảng giữ nguyên.

**Việc làm chung (1–2 buổi đầu, cả nhóm):**

- File SQL tạo bảng + dữ liệu mẫu (để mỗi người test độc lập, không chờ nhau).
- Bắt đầu từ **bộ khung `cuoiky/starter/final-api`** giảng viên phát: đã có kết nối DB (`app/common/db.php`), định dạng JSON trả về + CORS (`app/common/api.php`), hàm validate / phân trang (`app/controller/common.php`) và 1 API mẫu Model – Controller (`announcement`). Không viết lại các phần này.
- File dùng chung còn lại, mỗi file một người phụ trách: hàm kiểm tra quyền admin / user (`auth.php`), gửi mail (`mail.php`), header Vue (avatar + menu con), upload ảnh, lớp gọi API phía Vue (`src/services/api.js`).

**Review chéo:** A review phần C, B review phần A, C review phần B.


---

## No4 — Quản lý thư viện

### Thành viên nhóm 12 và trách nhiệm

| Thành viên | Phạm vi trách nhiệm |
|---|---|
| **A — Phan Thanh Dũng** (`dung0611`) | No1, No8, No9, No14, No15, No16: đăng nhập/phân quyền, tài khoản và bạn đọc, đăng ký/kích hoạt email, quên/reset mật khẩu, hồ sơ; Batch xóa tài khoản chưa kích hoạt (NC); tích hợp điều hướng Home; review phần C. |
| **B — Dương Văn Tài** | No2–7, No10, No17: thể loại, kho sách, sửa bạn đọc, tra cứu sách; NC popup chi tiết và xem ảnh bìa lớn ở No17; review phần A. |
| **C — Nguyễn Thái An** | No11–13, No18: mượn/trả/gia hạn, lịch sử mượn, Sách của tôi; tổng quan hôm nay trên Home Admin; NC popup chi tiết ở No13; review phần B. |

Đây là phạm vi phân công, không phải xác nhận hoàn thành. Yêu cầu BB/NC và mốc nộp giữ theo bảng chức năng bên dưới.

| Người | Màn hình | Bắt buộc | Nâng cao | Mốc nộp |
|---|---|---|---|---|
| **A — Phan Thanh Dũng — Tài khoản & bạn đọc** | No1 Login + Home (đăng nhập gộp, 2 trang chủ, quên mật khẩu) | 3 |  | T2: đăng nhập/đăng xuất, quyền, khung trang chủ; T4: quên mật khẩu |
|  | No8 [Admin] Người dùng > tìm kiếm (khóa / mở khóa / xóa / reset mật khẩu) | 2 |  | T4 |
|  | No9 [Admin] Người dùng > Đăng ký (thủ thư thêm bạn đọc, có mã SV / GV) | 1 |  | T4 |
|  | No14 [User] Đăng ký + email kích hoạt | 2 |  | T4 |
|  | No15 [User] Kích hoạt email | 1 |  | T4 |
|  | No16 [User] Hồ sơ | 2 |  | T5 |
|  | *BATCH Xóa user chưa kích hoạt (cron)* |  | 1 | NC: T5 (tùy chọn) |
| | **Cộng A** (tổng 12) | **11** | **1** | — |
| **B — Dương Văn Tài — Kho sách, tra cứu & sửa bạn đọc** | No2 [Admin] Thể loại > tìm kiếm | 1 |  | T2 |
|  | No3 [Admin] Thể loại > Đăng ký | 1 |  | T2 |
|  | No4 [Admin] Thể loại > Sửa | 1 |  | T4 |
|  | No5 [Admin] Sách > tìm kiếm (đang mượn / còn lại tính từ phiếu mượn) | 2 |  | T4 |
|  | No6 [Admin] Sách > Đăng ký (ISBN, NXB, vị trí kệ, ảnh bìa) | 2 |  | T4 |
|  | No7 [Admin] Sách > Sửa (số lượng ≥ số đang mượn) | 2 |  | T4 |
|  | No10 [Admin] Người dùng > Sửa (dùng lại form No9 của A) | 1 |  | T5 |
|  | No17 [User] Tra cứu sách (lọc còn sách, ngày dự kiến có lại) — **NC:** popup chi tiết, xem ảnh bìa lớn | 1 | 1 | BB: T5; NC: T5 (tùy chọn) |
| | **Cộng B** (tổng 12) | **11** | **1** | — |
| **C — Nguyễn Thái An — Lưu thông (mượn / trả)** | No11 [Admin] Mượn sách (quy định theo loại bạn đọc, transaction FOR UPDATE, bước xác nhận) | 3 |  | T4 |
|  | No12 [Admin] Sổ cái mượn – trả (lọc quá hạn theo nhóm ngày, trả sách, gia hạn) | 3 |  | T4 |
|  | No13 [Admin] Lịch sử mượn (theo sách / theo bạn đọc) — **NC:** popup chi tiết | 1 | 1 | BB: T2; NC: T5 (tùy chọn) |
|  | No18 [User] Sách của tôi (đang mượn, tự gia hạn, lịch sử đã trả) | 2 |  | T5 |
|  | Tổng quan hôm nay trên TRANG CHỦ (ADMIN) (đang mượn, quá hạn, sắp đến hạn) | 1 |  | T5 |
| | **Cộng C** (tổng 11) | **10** | **1** | — |

Ghi chú:

- **Nghiệm thu T5:** Luồng bạn đọc → sách → mượn → gia hạn → trả → cập nhật kho/lịch sử; thử mượn cuốn cuối đồng thời, quá hạn, gia hạn sai điều kiện/phiếu người khác và trả lặp.
- No10 Người dùng > Sửa giao cho B (dùng lại form No9 của A) để cân phần Bắt buộc. Thống nhất trước với A tên trường và hàm validate của form người dùng.
- Hàm kiểm tra quy định mượn / gia hạn (`loan_rule.php`: đọc loan_rules theo users.type, đếm sách đang mượn, kiểm tra quá hạn) do C viết, dùng chung cho Mượn sách, Sổ cái và Sách của tôi.
- Phụ thuộc: B làm thể loại + sách trước (C cần books để lập phiếu mượn, còn lại = quantity − phiếu chưa trả); A làm người dùng (users.type, user_code) trước để C chọn bạn đọc.
- Dữ liệu mẫu SQL: đủ 2 loại bạn đọc, có phiếu đang mượn, quá hạn ở cả 4 nhóm ngày, đã trả đúng hạn / trả muộn, phiếu đã gia hạn.
- Review chéo thêm: 2 trình duyệt cùng cho mượn cuốn cuối cùng (chỉ 1 phiếu được lưu); user gọi API gia hạn phiếu của người khác (phải bị chặn).

---

