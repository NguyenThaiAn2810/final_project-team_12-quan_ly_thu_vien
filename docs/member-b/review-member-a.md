# Báo cáo review chéo — B review phần A (PR #4)

## Review mới — 01/01/2027 tại target 12c8be7

- **Người thực hiện review và kiểm thử được dẫn lại:** B — Dương Văn Tài (`dtai168`).
- **Nguồn chính:** [bình luận review của B ngày 01/01/2027](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/4#issuecomment-8284735406), tạo lúc `2027-01-01T15:47:41Z` (22:47:41 giờ Việt Nam).
- **Target/app SHA:** `12c8be77158f80c059b6832be26924de1566c6b3`, HEAD [PR #4](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/4), `feat/a-t5-home-integration` → `Dev`.
- **Base Dev = merge-base:** `9c4a348ee2b7ed3413ceb443c7aadc6f331285df`.
- **Approve cũ:** [APPROVED của dtai168 ngày 28/12/2026](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/4#pullrequestreview-6531089213), chỉ gắn `9f7f3ac48875a462c831af0ef7c5f787b0e7c9d4`, không phải approval cho target mới.

Đây là bản tổng hợp bằng chứng B đã công bố, không phải lượt chạy lại ứng dụng. Đối chiếu Git/GitHub và sửa tài liệu ngày **02/01/2027** bằng tài khoản `dung0611`; không nhận mình là người chạy test trên máy B và không gửi self-approve thay B. Bảng kết quả bên dưới giữ nguyên giới hạn nguồn, không cộng thêm số ca từ báo cáo A hoặc lịch sử 28/12.

### 1. Bốn commit sau approve cũ

Đối chiếu trực tiếp từ Git bằng:

```sh
git log --reverse --format='%H %s' 9f7f3ac48875a462c831af0ef7c5f787b0e7c9d4..12c8be77158f80c059b6832be26924de1566c6b3
git merge-base 9c4a348ee2b7ed3413ceb443c7aadc6f331285df 12c8be77158f80c059b6832be26924de1566c6b3
```

| Commit | Nội dung |
|---|---|
| `a338a267046d2b1e01b7d7aaec07b92f4b4ab3be` | `fix(member-a): address T5 review feedback` — email quên mật khẩu, hồ sơ/ảnh và hồi quy validation No10 |
| `9b1cbc7a1c215eab0dbebfe1a317a02ef04f0ff0` | `docs(team): identify members and assigned library features` — tên/phân công A/B/C |
| `e129d7c36ef9fcd16074c5c3d67a9991a766a62a` | `docs(member-a): update T5 handover and integration status` |
| `12c8be77158f80c059b6832be26924de1566c6b3` | `docs(member-a): record upload rollback and No10 edge checks` |

Ba commit sau `a338a267046d2b1e01b7d7aaec07b92f4b4ab3be` chỉ sửa tài liệu. Việc đối chiếu này không mở rộng kết luận sang commit mới hơn target.

### 2. Cách ghép thử và đối chiếu Git

**Theo bằng chứng B ngày 01/01:** worktree cô lập từ Dev, ghép đúng target với `git merge --no-commit --no-ff`, DB thử độc lập. Kết quả **0 conflict**, tree `7e196fdf250fdd960833c010c732881c71dca551`, khớp tree của target. Không merge PR trên GitHub.

**Đối chiếu mới ngày 02/01, chỉ Git/metadata:** fetch origin, xác nhận base Dev và HEAD PR #4 vẫn đúng các SHA trên; chạy phép ghép không checkout hoặc di chuyển ref của A/Dev/main:

```sh
git merge-tree --write-tree 9c4a348ee2b7ed3413ceb443c7aadc6f331285df 12c8be77158f80c059b6832be26924de1566c6b3
git rev-parse '12c8be77158f80c059b6832be26924de1566c6b3^{tree}'
```

Hai lệnh cùng trả `7e196fdf250fdd960833c010c732881c71dca551`; phép ghép exit `0`, **0 conflict**. `merge-base` vẫn là full SHA Dev đã review; vì base/target không đổi, không cần chạy lại ứng dụng chỉ để sửa Markdown. PR #16/#17 vẫn mở, chưa merge; không áp dụng revert hoặc đóng các PR đó trong lượt này.

### 3. Thay đổi đã được B review

- **Email quên mật khẩu:** Vue/PHP trim và giới hạn 100 ký tự; 101 trả `422` trước khi tính quota. B ghi nhận sáu lần 101 ký tự không tiêu tốn quota, 100 ký tự trả `200`.
- **Hồ sơ/ảnh:** kiểm tra bạn đọc hoạt động trong khóa dòng trước `store_reader_avatar()`. B ghi nhận `missing`/`pending`/`locked` trả `401` trước lưu ảnh; ép lỗi bằng trigger SQL trên fixture xác nhận rollback DB, giữ ảnh cũ, dọn ảnh mới.
- **No9 avatar:** B ghi nhận thiếu ảnh bị chặn `422`, tạo hợp lệ trả `201`. Giữ `avatar.name` ở bước xác nhận là hợp lý với trạng thái thực sự tới được khi ảnh hợp lệ bắt buộc; không biến góp ý phòng thủ cũ thành blocker.
- **Hồi quy No10 thuộc B:** giữ email quoted `"active@reader"@example.test`; đổi mật khẩu Unicode 32 ký tự, hơn 72 byte, bằng Argon2id không bị cắt và thu hồi phiên cũ (`401`). Không chuyển trách nhiệm No10 sang A chỉ vì tái sử dụng form No9.
- **Bảo toàn A/B:** nguồn B ghi nhận các runner auth/store/UI/SSR/No16, luồng No3/No6/No17 và Batch CLI; khách/user truy cập No17/chi tiết `200`, API quản trị sách vẫn chặn `401/403`. Diff không thay ngoài phạm vi mã thể loại/kho sách/OPAC của B. Không suy diễn thành đã chạy mọi ca của mọi chức năng A/B.
- **Phân công và phần C:** `9b1cbc7a1c215eab0dbebfe1a317a02ef04f0ff0` ghi đúng ba thành viên. Đối chứng Dev và bản ghép tách lỗi nền C khỏi hồi quy A; không kéo nhánh C vào PR A để làm kết quả đạt.

### 4. Môi trường, app SHA, test SHA và kết quả

**R-B (lượt B công bố ngày 01/01):** Windows XAMPP, PHP `8.2.12` có Argon2id, MariaDB `10.4.32`, Node `25.4.0`, Vite `6.4.6`; DB tạm độc lập. **A-T** = app target `12c8be77158f80c059b6832be26924de1566c6b3`, bản ghép cùng tree; **A-D** = app Dev `9c4a348ee2b7ed3413ceb443c7aadc6f331285df` cho đối chứng.

**T-B (test SHA của lượt chạy B): chưa được công bố riêng trong bình luận nguồn.** Bình luận nêu runner và kết quả nhưng không đính kèm raw log, checksum harness hoặc SHA checkout test. Các runner trong [cây tests tại target](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/tree/12c8be77158f80c059b6832be26924de1566c6b3/tests) là mã tham chiếu có thể đọc tại full SHA này, **không phải bằng chứng xác nhận T-B**. Các probe MariaDB/HTTP riêng và trigger fixture cũng chưa có artifact được dẫn trong nguồn B. Không tự gán SHA của test A hoặc log Linux cũ cho lượt B.

| Hạng mục | PASS / FAIL / BLOCKED | Runtime; app / test | Nguồn bằng chứng và giới hạn |
|---|---|---|---|
| Ghép local và `git diff --check` của B | PASS; 0 conflict | R-B; A-T / T-B chưa công bố | Bình luận B; tree được đối chiếu lại bằng Git ngày 02/01 |
| `php -l` trên `final-api`, `database`, `tests` | PASS 40/40 | R-B PHP 8.2.12; A-T / T-B chưa công bố | Số liệu B công bố, không phải lint mới trong lượt tài liệu |
| `npm run build` trong `final-frontend` | PASS; 76 modules, 0 lỗi | R-B Node 25.4.0/Vite 6.4.6; A-T / T-B chưa công bố | Bình luận B; không chạy build lại |
| `auth-store` / `member-a-ui` / `registration-render` / `profile-validation` | PASS 8/16/5/10 | R-B Node 25.4.0; A-T / T-B chưa công bố | B nêu gồm ROUTER10, HOME01 và 10 ca No16; không cộng với lịch sử 28/12 |
| HTTP/DB: email 100/101 và quota | PASS theo B | R-B PHP/MariaDB; A-T / T-B chưa công bố | Chi tiết tại mục 3 và bình luận B; không có raw log kèm |
| HTTP/DB: trạng thái hồ sơ, khóa dòng, rollback/dọn ảnh | PASS theo B | R-B PHP/MariaDB; A-T / T-B chưa công bố | Missing/pending/locked và trigger fixture theo B |
| HTTP/DB: No9, No10 quoted email/Unicode Argon2id | PASS theo B | R-B PHP/MariaDB; A-T / T-B chưa công bố | Không tự thêm số ca hoặc nhận đã chạy lại |
| Hồi quy B No3/No6/No17, quyền `books.php`, Batch dry-run/apply theo ID | PASS theo B | R-B PHP/MariaDB; A-T / T-B chưa công bố | Chỉ phạm vi đã nêu trong bình luận B |
| Đối chứng lỗi nền C #7–#9 | PASS về đối chứng; FAIL nghiệp vụ C | R-B PHP/MariaDB; A-D và A-T / T-B chưa công bố | Cả hai bản: #7/#8 trả 201; bốn nhóm #9 cùng `total=7` trên fixture B, không dùng 7 làm kỳ vọng cố định |
| No18/Dashboard #10–#11 trên Dev/bản ghép A | BLOCKED, chưa tích hợp | R-B; A-D và A-T / T-B chưa công bố | B xác nhận chưa có endpoint trên hai bản; không coi API riêng nhánh C là Vue đã nghiệm thu |
| Mailpit và SMTP thật; Chrome Playwright E2E; PHP 8.6.x | BLOCKED trên máy B | Chưa chạy trên máy B | Không suy ra PASS từ báo cáo A hoặc runner SSR |

Môi trường B không thay thế nghiệm thu PHP **8.6.x**, Node **26.x**, Vue **3.5.x** theo bảng phân công. Không có tổng test mới được tạo trong lượt cập nhật tài liệu. Muốn tái lập độc lập cần B bổ sung T-B/raw log/harness và chạy các mục môi trường còn thiếu; đây là giới hạn bằng chứng, không phải một blocker nghiệp vụ A mới được phát hiện.

### 5. Trạng thái phần C đối chiếu ngày 02/01/2027

| Issue | Trạng thái GitHub | Phần còn lại theo nguồn B/issue |
|---|---|---|
| [#7](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/issues/7) | OPEN | Chặn mượn trùng, kể cả đồng thời; kiểm tra trong transaction, không tạo phiếu/tác động tồn khi từ chối |
| [#8](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/issues/8) | OPEN | Chặn mượn mới khi còn phiếu chưa trả quá hạn; phân biệt đến hạn hôm nay |
| [#9](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/issues/9) | OPEN | Bốn nhóm 1–3, 4–7, 8–14, trên 14; COUNT và ID/phân trang khớp SQL động |
| [#10](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/issues/10) | OPEN | Hoàn thiện/tích hợp No18: chủ phiếu, gia hạn, thẻ, thứ tự và phân trang 10 dòng |
| [#11](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/issues/11) | OPEN | Dashboard bốn thẻ, năm phiếu quá hạn lâu nhất, link lọc; giữ điều hướng Home A |

Nhánh C `feat/t5-my-loans-dashboard` vẫn ở `50c6f0327a0c618b83a29db82cf7972d7dcedbe5`. Chưa thấy PR sửa phần C đang mở trong danh sách PR vừa đọc; No18/Dashboard chưa có trên Dev/target A. Mã riêng C đã có không đồng nghĩa toàn phần chưa được triển khai, và không phải bằng chứng đã tích hợp/nghiệm thu. C cần push bản hoàn thiện, tạo/cập nhật PR vào Dev và nhờ A — Phan Thanh Dũng review; không chờ PR #4 merge mới bắt đầu.

### 6. Ba kết luận tách biệt và trạng thái approval

1. **Ghép Git:** sạch, 0 conflict với base `9c4a348ee2b7ed3413ceb443c7aadc6f331285df`; tree `7e196fdf250fdd960833c010c732881c71dca551` khớp target. Base/target còn nguyên khi đối chiếu ngày 02/01.
2. **Phần A:** B công bố không có blocker/hồi quy thuộc A tại đúng target và đủ điều kiện APPROVE trong phạm vi đã kiểm tra. Không phát hiện thay đổi mã/base mới làm vô hiệu kết luận này trong lượt metadata; không nâng các mục chưa chạy thành PASS.
3. **Toàn nhóm:** chưa nghiệm thu hoàn tất do #7–#9 còn lỗi nền và #10–#11 chưa tích hợp; cần kiểm thử lại trên SHA Dev sau tích hợp. Approve A không đồng nghĩa nghiệm thu toàn dự án.

**Approval chính thức trên target mới chưa có tại lúc đối chiếu.** Bình luận ngày 01/01 là issue comment, không phải pull-request review `APPROVED`. Review hợp lệ hiện có của `dtai168` vẫn gắn commit cũ. Tài khoản publish hiện tại là `dung0611`, nên không gọi API APPROVE cho PR do A tạo; cần xác thực `dtai168` và gửi review với `event=APPROVE`, `commit_id=12c8be77158f80c059b6832be26924de1566c6b3`, sau khi kiểm tra lại head/base/review để tránh trùng. Không tự merge PR nào.

## Lịch sử — review ngày 28/12/2026 (chỉ áp dụng commit cũ)

Phần dưới giữ nội dung review cũ để truy vết; chữ “Approve/đủ điều kiện merge” và các kết quả ở đây không xác nhận đã review target 12c8be7. Các góp ý cũ được xử lý/giải thích ở phần review mới bên trên.

- **Người review:** Thành viên B — Dương Văn Tài (`@dtai168`)
- **Đối tượng review:** [PR #4](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/4) — nhánh `feat/a-t5-home-integration` (`9f7f3ac`) → `Dev` (`9c4a348`) của thành viên A (`@dung0611`)
- **Ngày review:** 28/12/2026
- **Kết luận:** **Approve — Đủ điều kiện merge vào `Dev`**

### 1. Kiểm tra lịch sử Git và bảo toàn phạm vi

- `origin/Dev` (`9c4a348`, đã bao gồm PR #2, PR #12, PR #13 của B) đã là tổ tiên của `origin/feat/a-t5-home-integration` (`160357f` → `9f7f3ac`), merge sạch, không có conflict marker (`git diff --check` exit `0`).
- **Bảo toàn phạm vi B:** Kiểm tra diff xác nhận PR #4 không chỉnh sửa ngoài phạm vi ở các tệp thể loại, kho sách và OPAC (`categories.php`, `category.php`, `books.php`, `book.php`, `opac.php`, `model/opac.php`, `catalogRoutes.js`, `views/categories/`, `views/books/`).
- **3 xung đột đã giải quyết đúng:**
  - `final-api/app/controller/readers.php`: giữ đủ `GET ?id=`, `validate` theo ID và `update` của No10; gom phần kiểm tra vào `read_reader_form()` đồng nhất giữa No9 và No10; giữ đầy đủ quyền admin, CSRF và thông báo email khi reset mật khẩu.
  - `final-frontend/src/components/ReaderFields.vue` & `ReaderEditView.vue`: bảo toàn `isEdit`, `existingAvatar`, ảnh hiện tại và mật khẩu/ảnh tùy chọn khi sửa; bổ sung `readerAdminErrors(..., { edit: true })` đồng bộ phía client; chuyển trường phân loại sang nút radio khớp đặc tả No4.
  - `final-frontend/src/views/users/ReaderListView.vue`: giữ nguyên liên kết `Sửa` sang `/admin/users/:id/edit`, đầy đủ lọc, STT liên trang, phân trang, trạng thái tải/lỗi/rỗng và vô hiệu hóa nút reset khi tài khoản bị khóa.

### 2. Đánh giá nghiệp vụ và bảo mật phần A

- **No1 (Đăng nhập, phân quyền, 2 trang chủ, quên mật khẩu):**
  - `AuthModel::authenticate()` tra cứu `users` trước `admins`, không thử chéo vai trò. `finishUser()` thực hiện `SELECT ... FOR UPDATE` sau khi xác minh mật khẩu để chặn trường hợp bị khóa hoặc reset mật khẩu đồng thời mà không giữ lock lúc băm.
  - `App.vue` và `guard.js` kiểm tra lại phiên khi `authState.account` đang có giá trị, đảm bảo thu hồi phiên cũ kịp thời ngay cả khi người dùng đang đứng ở trang công khai `/books`.
  - `AdminHomeView.vue` nối đủ 8 đích quản trị của A/B/C; `ForgotPasswordView.vue` và `auth.php` phân tách rõ thông báo lỗi định dạng, giới hạn 5 lần/10 phút/phiên (`429`) và trả thông báo chung không làm lộ tài khoản.
- **No8, No9, No14, No15, No16:**
  - Đồng bộ chính sách mật khẩu mới (**8–32 ký tự Unicode, có chữ và số**, không buộc ký tự đặc biệt) trên cả Vue (`readerValidation.js`) và PHP (`registration.php`, `reader.php`, `profile.php`), đủ 8 thông báo lỗi đổi mật khẩu No16.
  - Dùng `PASSWORD_ARGON2ID` tránh giới hạn 72 byte của bcrypt đối với mật khẩu Unicode (đã xác nhận PHP `8.2.12` trên XAMPP Windows cũng hỗ trợ `PASSWORD_ARGON2ID`), đồng thời `verify_reader_password()` giữ tương thích ngược với hash bcrypt cũ trong `seed.sql`.
  - No15 kích hoạt tài khoản qua bước xác nhận `POST` có CSRF để tránh trình quét email tiêu thụ mất token, xóa token và hạn dùng về `NULL`.
  - No14 & No16 rollback DB và dọn ảnh mới khi gửi mail hoặc lưu DB lỗi; chỉ xóa ảnh cũ sau khi commit thành công.
- **Batch nâng cao (`final-api/batch/delete_inactive_users.php`):**
  - Chặn gọi qua HTTP (`404`), mặc định chế độ xem trước (`dry-run`), chỉ xóa khi có `--apply`.
  - Dùng `GET_LOCK`/`RELEASE_LOCK` chống chạy chồng, ghi log đầy đủ cả dry-run/apply/lỗi khóa, kiểm tra lại điều kiện `status=0`, quá 24 giờ và không có `book_transactions` trong transaction `FOR UPDATE`, dọn ảnh sau commit.

### 3. Đối chiếu Issue #5 và #6

- Đã đối chiếu lại Issue #5 (No10) và Issue #6 (No17) trên cả `Dev` (`9c4a348`) và PR #4 (`9f7f3ac`): cả hai lỗi không còn tái hiện, toàn bộ `22/22` ca kiểm thử MariaDB + HTTP của B đạt.

### 4. Góp ý nhỏ (không chặn merge)

1. `final-api/app/controller/auth.php` (`forgot_password`): có thể bổ sung lại kiểm tra `mb_strlen($email, 'UTF-8') > 100` để đồng nhất với cột `users.email VARCHAR(100)` và các form khác.
2. `final-api/app/model/reader.php` (`updateProfile`): nên gọi `store_reader_avatar($avatar)` sau bước kiểm tra `if (!$old)` (tương tự `update()`) để tránh ghi rồi xóa tệp tạm nếu phiên đã bị thu hồi.
3. `final-frontend/src/views/users/ReaderCreateView.vue` (dòng 50): dùng `{{ avatar?.name }}` thay vì `{{ avatar.name }}` để phòng thủ tốt hơn khi render bước xác nhận.
