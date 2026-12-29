# T5 — nghiệm thu phần A và tích hợp với Dev

## Cập nhật ngày 29/12/2026 — sau review B

- A trước lượt này: `9f7f3ac48875a462c831af0ef7c5f787b0e7c9d4`; Dev sau fetch: `9c4a348ee2b7ed3413ceb443c7aadc6f331285df`. Dev đã là ancestor của A, không merge lại. Workspace ban đầu sạch; đã tạo backup local duy nhất trước khi làm.
- B (`dtai168`) **APPROVED** đúng `9f7f3ac` ngày 28/12. PR #4 vẫn mở, không Draft. Commit sửa ứng dụng và test mới: `a338a267046d2b1e01b7d7aaec07b92f4b4ab3be`; **cần B review lại phần thay đổi**, không coi approve cũ là duyệt commit mới.
- Áp dụng góp ý 1: email quên mật khẩu tối đa 100 ký tự sau trim, cả Vue/PHP; 101 ký tự trả 422 trước khi tính hạn mức. Áp dụng góp ý 2: khóa/đọc tài khoản hoạt động trước khi lưu ảnh hồ sơ; giữ rollback, dọn ảnh mới khi lỗi và dọn ảnh cũ sau commit.
- Giữ nguyên góp ý 3 (`avatar.name`): No9 chỉ vào bước 2 sau kiểm tra ảnh bắt buộc ở Vue và PHP; không có thao tác bỏ ảnh trong bước xác nhận. `CREATE01`, `CREATE-required` và `E2E10` kiểm tra thiếu ảnh/đi lại giữa hai bước, đều đạt. Không thêm nhánh phòng thủ cho trạng thái không xảy ra qua UI.
- Sửa thêm hồi quy tích hợp A: regex Vue không chấp nhận email local-part trong dấu nháy mà PHP chấp nhận. Vue giữ kiểm tra bắt buộc/độ dài, để `FILTER_VALIDATE_EMAIL` kiểm tra cú pháp. API và Chrome đã thử No10 giữ nguyên email dạng `"a@b"@example.com` khi sửa tên.
- `9b1cbc7a1c215eab0dbebfe1a317a02ef04f0ff0` bổ sung đầy đủ Phan Thanh Dũng / Dương Văn Tài / Nguyễn Thái An và phạm vi trong README, assigne_list; không thay BB/NC hoặc hạn nộp.

### Kiểm thử mới và giới hạn

API A/auth/registration **109/39/61 đạt**; JS store/UI/SSR/No16 **8/16/5/10 đạt**; Chrome **29 đạt**; Batch **14 đạt**; log **1 đạt**; lint **40/40**, `npm ci` và build đạt. Xem [báo cáo mới](test-report.md). Không cộng với lịch sử bên dưới.

`t5-review.php` trên A và Dev đều exit 1: A 3 đạt, C 16 đạt/6 lỗi; đầu ra khớp từng dòng. Mượn trùng 201 (tồn 5 → 4), đang quá hạn vẫn mượn 201 (6 → 5), bốn nhóm quá hạn SQL 2/1/1/1 nhưng API total 31 mỗi nhóm. Đây là lỗi nền #7–9, không phải hồi quy sau sửa A.

No18 và Dashboard vẫn chỉ có trên `origin/feat/t5-my-loans-dashboard` tại `50c6f0327a0c618b83a29db82cf7972d7dcedbe5`, chưa vào Dev. Khi C tích hợp: tránh route No10 trùng, giữ `/books` công khai; chốt bộ lọc quá hạn xuyên UI/API, thứ tự/phân trang và quyền chủ phiếu No18; bổ sung bốn thẻ, liên kết quá hạn và năm phiếu lâu nhất. Không ghép nhánh C vào A, không thêm nút hoặc dữ liệu giả. Hồ sơ B PR #14 còn mở; không thay trạng thái #5–11.

Nghiệm thu trên Dev mới vẫn chờ nhóm. Chưa thử SMTP Internet, cron thật, Apache production hoặc Windows trong lượt này; không có GitHub checks/CI được cấu hình trong repo ở lần kiểm tra.

## Lịch sử ngày 28/12/2026

28/12/2026 · [PR #4](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/4) · [Issue #3](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/issues/3) · `feat/a-t5-home-integration` → `Dev`

**Sẵn sàng để B review phần A.** Chưa phải kết quả nghiệm thu chung trên Dev. Nền `9c4a348`, bản A trước audit `b350dac`, mã ứng dụng sau sửa `4f48038`, bộ kiểm thử `12f0471`. [Chi tiết Git](git-integration-report.md) · [Kết quả kiểm thử](test-report.md) · [Chạy Linux và demo](handover.md) · [Review C](review-member-c.md).

## Checklist theo đề No4 và phân công

| Mục | Chủ trì | Kết quả kiểm tra trên A | Bằng chứng chính |
|---|---|---|---|
| No1 · BB | A | Đạt phần A | Hai vai trò, phiên và CSRF, F5/Back/Forward, menu, tám đích Admin, quên mật khẩu, thu hồi phiên trên `/books` |
| No2–4 | B | Đạt luồng đã thử | Chrome `E2E13`: thêm, sửa, tìm, hủy xóa, xóa thể loại |
| No5–7 | B | Đạt luồng đã thử | `CATALOG`: tạo sách, sửa số lượng 2 → 3, tìm, đối chiếu API tồn, dọn sách thử |
| No8 · BB | A | Đạt | `READ`, `SEARCH`, `DELETE`, `RESET`, `E2E08–12`; hai thủ thư reset đồng thời chỉ gửi một thư |
| No9 · BB | A | Đạt | `CREATE`, `E2E10`: nhập, xác nhận, sửa lại, tạo với ảnh; hoạt động ngay, không gửi thư kích hoạt |
| No10 | B | Đạt luồng đã thử | No8 → Sửa đúng ID → lưu → danh sách; giữ hoặc thay mật khẩu và ảnh; trùng mã/email bị chặn |
| No11–12 | C | KNOWN ISSUE | Mượn trùng, mượn khi quá hạn và bốn nhóm ngày chưa đạt trên cả Dev và A (#7–9) |
| No13 | C | Đạt các ca API đã thử | Lịch sử theo người và đầu sách khớp SQL; không suy ra toàn bộ UI đã nghiệm thu |
| No14 · BB | A | Đạt | `registration-api`, `E2E15`: kiểm tra hai bước, ảnh không bắt buộc, chống trùng, trạng thái chờ, Mailpit và rollback |
| No15 · BB | A | Đạt với xác nhận POST | `E2E16`: mở URL thật, không đổi trạng thái trước khi xác nhận, dùng lại bị từ chối; kiểm tra sai, thiếu và hết hạn |
| No16 · BB T5 | A | Đạt | `PROFILE`, `E2E18–21`: quyền sở hữu, tên/ảnh, header, mật khẩu, thu hồi phiên khác, đăng nhập lại |
| No17 | B | Đạt luồng đã thử | `OPAC-GUEST`, `OPAC-READER`: `/books`, tìm, lọc còn sách, số lượng và chi tiết. Không nhận OPAC là đóng góp của A |
| No18 và Dashboard No1 | C | BLOCKED | Chưa có trên Dev. Không giả API, dữ liệu hoặc đường dẫn (#10–11) |
| Batch · NC | A | Đạt CLI | Mặc định xem trước; chỉ `--apply` xóa. Apache, lịch hệ thống và SMTP Internet không nằm trong lượt này |

## Quy tắc và điểm tích hợp

- **No1:** `users` trước `admins`, không chuyển sang thử admin khi trùng. Định danh tối thiểu 4 ký tự, mật khẩu đăng nhập tối thiểu 6; không áp quy tắc mật khẩu mới lên tài khoản có sẵn. Sau khi xác minh mật khẩu, kiểm tra lại tài khoản khi đã khóa dòng. PHP kiểm tra phiên và quyền cho API; Vue dùng `me` để chọn Home. Đăng xuất hoặc bị khóa không còn truy cập nội dung riêng.
- **Quên mật khẩu:** “Hãy nhập email.” khác “Email không đúng định dạng.”. Tối đa 5 lần gửi hợp lệ/600 giây/phiên, lần 6 trả 429. Email không tồn tại, bị khóa hay chưa kích hoạt nhận cùng câu chung; chỉ tài khoản hoạt động được đặt cờ và cập nhật thời điểm. Chưa gửi thư ở bước này.
- **No8:** lọc loại, trạng thái, cờ reset và từ khóa tên/email/mã/mô tả; `%`, `_` là ký tự tìm kiếm. ID giảm dần, STT liên trang, 10/20 dòng. Chặn xóa nếu đang mượn hoặc đã có lịch sử. Chỉ reset khi có yêu cầu và đang hoạt động. Thư chứa mật khẩu ngẫu nhiên 10 ký tự hoa, thường, số. Lỗi SMTP trả 503, ghi lỗi, không đổi mật khẩu/cờ.
- **No9/10:** họ tên và email tối đa 100 ký tự; loại giáo viên/sinh viên; mã 1–10 chữ hoặc số ASCII; mô tả bắt buộc, tối đa 1000 ký tự. Không tự cắt dữ liệu dán vào. Thêm mới bắt buộc ảnh và mật khẩu, sửa được giữ nguyên. Khi sửa chỉ loại ID hiện tại khỏi kiểm tra trùng. `admin-users-edit` và `/admin/users/:id/edit` thuộc router B.
- **No14/15:** email, mật khẩu, nhập lại, tên, ảnh tùy chọn. Có thể bỏ ảnh lỗi. Người mới `status=0`, `type=1`, mã chưa cấp; không tự đăng nhập. Token dùng một lần, 24 giờ. Thiếu/sai/đã dùng trả 400, hết hạn 410. Đăng ký lại email chờ quá 24 giờ thay bản ghi cũ, dọn ảnh sau commit. SMTP lỗi hoàn tác cả DB và ảnh mới.
- **No16:** lấy ID từ phiên. Email, mã (trống hiển thị “(chưa cấp)”) và loại chỉ đọc. Tên trống và quá 100 ký tự trả lỗi riêng. Giữ ảnh cũ nếu không chọn, đổi ảnh thành công mới dọn ảnh cũ. Đổi mật khẩu quay ID phiên và tăng `auth_version`.

### Tám thông báo No16

| Điều kiện | Câu hiển thị |
|---|---|
| Trống mật khẩu hiện tại | Hãy nhập mật khẩu hiện tại. |
| Mật khẩu hiện tại sai (PHP xác minh) | Mật khẩu hiện tại không đúng. |
| Trống mật khẩu mới | Hãy nhập mật khẩu mới. |
| Sai độ dài | Mật khẩu từ 8 đến 32 ký tự. |
| Thiếu chữ hoặc số | Mật khẩu phải có cả chữ và số. |
| Trùng mật khẩu hiện tại | Mật khẩu mới phải khác mật khẩu hiện tại. |
| Trống xác nhận | Hãy nhập lại mật khẩu mới. |
| Xác nhận khác | Mật khẩu nhập lại không khớp. |

## Khác biệt được giữ có chủ đích

- No1 dùng trang `/forgot-password` trong SPA thay vì mở khối trong form; có tùy chọn vai trò ngoài tự nhận diện. Hai Home không có endpoint riêng: PHP xác thực `me`, từng API nghiệp vụ chốt quyền. Nhãn menu được Việt hóa. Hộp thoại dùng **Xác nhận/Hủy** thay OK/Cancel; bảng No8 cuộn ngang bên trong trên điện thoại. Nút reset có cờ nhưng bị khóa được vô hiệu hóa.
- Mật khẩu mới ở No9/10/14/16: 8–32 ký tự Unicode, có chữ và số, không buộc hoa/thường/ký tự đặc biệt. Không trim mật khẩu, từ chối ký tự nhóm `\p{C}`. Che mật khẩu tại bước xác nhận. Bản PHP phải hỗ trợ Argon2id; hash bcrypt cũ vẫn xác minh được. Không thay schema.
- Ảnh JPG/JPEG/PNG/GIF tối đa 2 MiB, kiểm tra đuôi và nội dung thật. Giới hạn kỹ thuật thêm 6000 px mỗi chiều, request multipart 3 MiB. Tên ảnh ngẫu nhiên thay `uniqid()`.
- Thư dùng `activation_url` của frontend, mặc định đường dẫn `/activate`. Đường dẫn mẫu `/final-api/user/activate.php` cũng được Vue nhận khi máy chủ chuyển đường dẫn SPA về `index.html`, không phải endpoint PHP độc lập. Cần thêm một lần xác nhận POST có CSRF để trình quét thư không dùng mất token. Sau thành công, token và hạn dùng về `NULL` theo schema thay vì chuỗi rỗng.
- Batch khác lệnh mẫu: mặc định **không xóa**; cron phải có `--apply`. Bỏ qua cả tài khoản có lịch sử. Không cài lịch trong đợt nghiệm thu.
