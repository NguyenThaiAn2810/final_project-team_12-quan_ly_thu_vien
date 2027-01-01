# Prompt cho B — Review PR #4 tại 12c8be7 trên OMP

Sao chép toàn bộ nội dung trong phần dưới vào OMP của thành viên B.

---

Bạn đang hỗ trợ **thành viên B — Dương Văn Tài (GitHub: dtai168)** của nhóm 12. Hãy thực hiện ngay việc review lại phần A và kiểm tra khả năng ghép PR #4 vào Dev. Thực hiện đến khi có kết luận kèm bằng chứng, không chỉ đưa kế hoạch hoặc lặp lại kết quả kiểm thử cũ.

Repository: https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien
PR: https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/4
Head dự kiến: `feat/a-t5-home-integration`
Base dự kiến: `Dev` — phải xác minh lại trên GitHub. Các đường dẫn tài liệu/test bên dưới tính từ gốc repository trên ref được chỉ rõ.

**Commit cần review chính xác: 12c8be77158f80c059b6832be26924de1566c6b3.**
B đã approve bản cũ **9f7f3ac48875a462c831af0ef7c5f787b0e7c9d4**. Approve cũ không phải bằng chứng đã review commit mới.

## 1. Xác minh trạng thái và chuẩn bị

- Đọc AGENTS.md nếu có, README.md, assigne_list.md, đặc tả No4, nội dung/review/comment PR #4 và docs/member-a trên commit mục tiêu.
- Kiểm tra trạng thái local, remote và tài khoản GitHub hiện dùng. Bảo toàn công việc local; dùng worktree riêng. Không reset, clean cưỡng bức, force push hoặc thay đổi nhánh A/Dev/main.
- Fetch origin và ghi SHA thực tế của main, Dev, head PR, commit mục tiêu và merge-base. Các SHA tham chiếu ở lần kiểm tra 01/01/2027: Dev=9c4a348ee2b7ed3413ceb443c7aadc6f331285df; A=12c8be7. Phải kiểm tra lại.
- Kiểm tra target tồn tại và quan hệ tổ tiên. Nếu head PR đã thay đổi, vẫn review target được yêu cầu, nêu rõ khoảng cách tới head mới; không gắn kết luận của target cho mã chưa review.
- Đối chiếu cả hai phạm vi: Dev mới nhất…target và 9f7f3ac…target; liệt kê chính xác các commit sau approve cũ. Tách mã/test với tài liệu. Dùng full SHA `9f7f3ac48875a462c831af0ef7c5f787b0e7c9d4` và `12c8be77158f80c059b6832be26924de1566c6b3` khi chạy lệnh hoặc gắn kết luận review, không chỉ dựa vào SHA rút gọn.
- Kiểm tra trạng thái và diff của PR #16/#17 nếu chúng còn tồn tại: đây là các đề nghị revert, không được tự áp dụng. Nếu đã merge và làm đổi base thì đánh giá ảnh hưởng thực tế.

## 2. Review kỹ phần mới sau approve

- Email quên mật khẩu: trim, giới hạn 100 ký tự đồng nhất Vue/PHP; 101 trả lỗi trước quota. Kiểm tra biên, thông báo và các lần gửi dữ liệu sai không tiêu tốn quota.
- Cập nhật hồ sơ: xác minh tài khoản hoạt động trong khóa dòng trước khi lưu ảnh. Thử missing/pending/locked, giữ/thay ảnh; ép lỗi DB trên fixture để xác minh rollback, giữ ảnh cũ và dọn ảnh mới.
- No9: ảnh bắt buộc trước bước xác nhận; thử thiếu ảnh, ảnh sai và đi lại giữa các bước. Đánh giá avatar.name theo trạng thái thực sự tới được từ UI, không yêu cầu sửa chỉ vì sở thích viết code.
- No10: chỉ sửa tên vẫn giữ email có local-part trong dấu nháy mà PHP chấp nhận, ví dụ `"a@b"@example.com`; Vue vẫn kiểm tra bắt buộc/độ dài, server kiểm tra cú pháp. Thử email không hợp lệ và trùng tài khoản khác.
- Kiểm tra tên/phạm vi A — Phan Thanh Dũng, B — Dương Văn Tài, C — Nguyễn Thái An trong README/assigne_list. Giữ nguyên BB/NC và mốc nộp.

## 3. Kiểm tra hồi quy và phạm vi B/C

- Bảo toàn No10 của B: GET chi tiết đúng ID, validate/update theo ID, trùng loại trừ chính mình; giữ ảnh/hash khi để trống; đổi mật khẩu thì auth_version/phiên cũ đúng; No8 liên kết sửa đúng route.
- Bảo toàn No2–7 và No17: quản trị thể loại/kho sách, số lượng, upload bìa; khách và bạn đọc tra cứu công khai, lọc/phân trang, chi tiết/popup/ảnh lớn theo base hiện tại. Quyền ghi vẫn chỉ admin và có CSRF.
- Kiểm tra đăng nhập, quyền, session, quên/reset, đăng ký/kích hoạt, hồ sơ, No8/9 và Batch thuộc A theo checklist PR.
- Đối chiếu ba tệp từng conflict: readers.php, ReaderFields.vue, ReaderListView.vue; xem cả thay đổi tích hợp ReaderEditView.vue. Giữ hợp đồng API, route, trạng thái loading/lỗi/rỗng.
- Không sửa nghiệp vụ C trong lượt review A. Tái hiện riêng #7–#9 trên base và target bằng fixture tương đương để phân biệt lỗi nền với hồi quy; đừng gán mọi lỗi cho A chỉ vì test tổng exit 1.
- No18/Dashboard #10–#11: xác minh có trên từng ref hay chưa. Nếu chưa có, ghi BLOCKED/chưa tích hợp; không kéo nhánh C vào PR A để làm kết quả đạt.

## 4. Thử ghép và kiểm thử thực tế

- Tạo worktree/nhánh thử từ **SHA Dev vừa fetch**; thử merge **đúng target 12c8be7** bằng --no-commit --no-ff hoặc cách tương đương. Ghi base SHA, target SHA, tree kết quả và conflict nếu có. Mọi merge thử chỉ nằm local.
- Nếu target đã nằm trong Dev, báo rõ đã tích hợp và kiểm tra đúng snapshot thay vì tạo PR/merge trùng. Nếu có conflict, nêu file/nguyên nhân và hướng xử lý; không tự thay A rồi gọi đó là review nguyên bản.
- Đọc docs/member-a/handover.md và test-report.md trên target để chuẩn bị fixture. Xác minh DB/SMTP/session của PHP CLI và các server HTTP thực sự dùng cùng môi trường thử; đặt ACCEPTANCE_URL trước fixture prepare. Dùng DB/session tách biệt cho base, target và bản ghép để đối chứng.
- Chạy lint PHP, npm ci/build, API member-a/auth/registration, JS store/UI/SSR/No16, Batch/log và browser E2E phù hợp trên target và bản ghép. Tên runner/lệnh lấy từ repository; chạy tests/acceptance/t5-review.php để xác định rõ lỗi nền C.
- Kiểm tra Vue → PHP → MySQL, hai vai trò, màn hình 1366/768/390 nếu môi trường cho phép, console/network và luồng No9 → No8 → No10 → đăng nhập/hồ sơ → khóa/mở/reset; No17 khách/bạn đọc.
- Chỉ dùng trigger/dữ liệu/upload giả trong fixture; dọn tài nguyên do lượt kiểm thử tạo. Không chạy Batch apply/cron hoặc đổi schema trên DB thật.
- Không dùng lại App Password từng lộ trong lịch sử. Mailpit và SMTP thật phải ghi riêng. Thiếu runtime/browser/SMTP thì ghi BLOCKED cùng lý do; không suy ra PASS hoặc sao chép số đếm báo cáo 29/12.

## 5. Kết luận và review GitHub

Báo cáo phải tách ba kết luận:

1. **Khả năng ghép Git:** có xung đột hay không với Dev SHA nào.
2. **Chất lượng phần A tại target:** có hồi quy/blocker nào thuộc A; phần nào chưa kiểm tra.
3. **Nghiệm thu toàn nhóm:** C còn lỗi/thiếu gì; khả năng merge A không đồng nghĩa toàn dự án hoàn thành.

Với phát hiện, nêu mức độ, file:dòng ở target, cách tái hiện, kết quả mong đợi/thực tế và ảnh hưởng. Không ép phải có lỗi nếu không tìm thấy.

Lưu báo cáo và bằng chứng đã loại bỏ dữ liệu nhạy cảm trong docs/member-b trên nhánh tài liệu của B; ưu tiên PR bàn giao #14 nếu còn mở và đúng phạm vi. Có thể commit/push nhánh của B và cập nhật PR đó; không sửa/commit vào target A hoặc push trực tiếp main/Dev.

Nếu GitHub đang đăng nhập đúng dtai168, gửi review mới trên PR #4, **gắn commit_id chính xác 12c8be77158f80c059b6832be26924de1566c6b3**:
- APPROVE khi phạm vi đã kiểm tra đủ và không có lỗi chặn thuộc A; ghi rõ giới hạn và lỗi nền C.
- REQUEST_CHANGES khi có lỗi chặn cụ thể thuộc A.
- COMMENT nếu bằng chứng chưa đủ để approve do BLOCKED hoặc head/base mới cần đánh giá thêm.
Nếu tài khoản không đúng, không mượn credential hoặc tự approve dưới tài khoản A; chuẩn bị sẵn nội dung review và báo cần B gửi bằng tài khoản của mình.

Không xóa review cũ, không tự merge PR #4 hoặc bất kỳ PR revert nào. Kết thúc bằng SHA đã review/base/bản ghép, bảng PASS/FAIL/BLOCKED, kết luận đủ/chưa đủ điều kiện merge A vào Dev, link báo cáo/review và các việc thuộc A/B/C còn lại.
