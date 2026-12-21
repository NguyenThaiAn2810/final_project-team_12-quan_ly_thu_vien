Phần A bảo toàn login/logout/session/role, đăng ký/kích hoạt, No8/No9, quên/reset mật khẩu, hồ sơ/avatar, CSRF và batch. Main mới thay lịch sử, gây 19 conflict add/add/content với implementation A; merge giữ lịch sử đã giải quyết toàn bộ trên nhánh thử trước khi fast-forward A.

## Hợp nhất và tương thích

- Main mới 7761dfd và A cũ4c59179 đều là ancestor; không rebase, force push hoặc đổi main/B/C. Backup local còn nguyên.
- So main mới với baseline cũ chỉ bốn file categories khác; các file chung mới là bản khung. Đã đối chiếu từng file, giữ implementation A hoàn chỉnh, migration auth_version, cookie/CSRF/CORS/prepared statements và các route B/C.
- Không merge nhánh B chưa review. B833e5c3 trùng ba model/view categories và controller chỉ thiếu dòng CSRF A đã có; giữ No2–No3 hiện có và guard đó.
- B `dtai168` đã được xác minh qua tác giả commit; review chéo B review A. Chưa gửi yêu cầu review vì SMTP chưa đạt.

GitHub sau push x?c nh?n **mergeable=true / clean**, PR v?n **Draft**. Main v? nh?nh B kh?ng thay ??i.

## Validation sau merge

**224 PASS / 0 FAIL / 2 BLOCKED**, đếm một lần mỗi ca: 158 API +27 unit/SSR +23 Edge E2E +9 batch +1 Scheduler +1 log +5 checks. API/lint chạy cả Apache8.1 và PHP8.6; Vue production build và migration idempotent đạt. E2E gồm No2–No3, CSRF/role/session, upload, keyboard, responsive và console/network. Scheduler poller đã sửa lỗi coi 0x41301 là exit code cuối; ba lần thử fixture liên tiếp đạt và task đã gỡ. Không cộng lặp các lần runtime/rerun.

## Điều kiện còn thiếu — giữ Draft

- **BLOCK06:** App Password cũ đã bị chia sẻ; không dùng lại trong đợt này. Chủ tài khoản phải thu hồi và nhập App Password mới tại máy. AUTH curl67/TLS0 là kết quả lịch sử. Chưa xác nhận activation/reset đến inbox thật hoặc login bằng mật khẩu mới từ thư.
- **BLOCK09:** main/feat/b-categories chưa có No10 của B, No13/18 của C; không triển khai thay. Đây là phụ thuộc tích hợp toàn nhóm riêng.

Phần A độc lập **PARTIAL do SMTP**; tích hợp toàn nhóm **PARTIAL**. Chưa đủ Ready for review; không tự approve/merge. Credential, cookie/token, DB cá nhân, runtime/log/upload thật không commit.

Chi tiết từng conflict và quyết định: docs/member-a/git-integration-report.md. Báo cáo thực tế và evidence: docs/member-a/acceptance-report.md, test-report.md và evidence/acceptance-summary.json. Cách chạy/ghép API/CSRF/migration: windows-setup.md và handover.md.
