Phần A bảo toàn login/logout/session/role, đăng ký/kích hoạt, No8/No9, quên/reset mật khẩu, hồ sơ/avatar, CSRF và batch. Main mới thay lịch sử, gây 19 conflict add/add/content với implementation A; merge giữ lịch sử đã giải quyết toàn bộ trên nhánh thử trước khi fast-forward A.

## Hợp nhất và tương thích

- Main mới 7761dfd và A cũ4c59179 đều là ancestor; không rebase, force push hoặc đổi main/B/C. Backup local còn nguyên.
- So main mới với baseline cũ chỉ bốn file categories khác; các file chung mới là bản khung. Đã đối chiếu từng file, giữ implementation A hoàn chỉnh, migration auth_version, cookie/CSRF/CORS/prepared statements và các route B/C.
- Không merge nhánh B chưa review. B833e5c3 trùng ba model/view categories và controller chỉ thiếu dòng CSRF A đã có; giữ No2–No3 hiện có và guard đó.
- B `dtai168` đã được xác minh qua tác giả commit; review chéo B review A. SMTP đã đạt; chưa gửi yêu cầu review khi chưa có sự đồng ý của người dùng.

GitHub sau push x?c nh?n **mergeable=true / clean**, PR v?n **Draft**. Main v? nh?nh B kh?ng thay ??i.

## Validation sau merge

**224 PASS / 0 FAIL / 1 BLOCKED**, đếm một lần mỗi ca: 158 API +27 unit/SSR +23 Edge E2E +9 batch +1 Scheduler +1 log +5 checks. API/lint chạy cả Apache8.1 và PHP8.6; Vue production build và migration idempotent đạt. E2E gồm No2–No3, CSRF/role/session, upload, keyboard, responsive và console/network. SMTP live PASS; BLOCK09 của B/C còn mở.

## Điều kiện còn thiếu — giữ Draft

- **BLOCK06:** PASS — Gmail STARTTLS/AUTH đạt; activation/reset tới inbox, activation đã được bấm và mật khẩu mới đã đăng nhập.
- **BLOCK09:** main/feat/b-categories chưa có No10 của B, No13/18 của C; không triển khai thay. Đây là phụ thuộc tích hợp toàn nhóm riêng.

Phần A độc lập **PASS**; tích hợp toàn nhóm **PARTIAL** do BLOCK09. PR vẫn Draft; không tự approve/merge hoặc chuyển Ready. Credential, cookie/token, DB cá nhân, runtime/log/upload thật không commit.

Chi tiết từng conflict và quyết định: docs/member-a/git-integration-report.md. Báo cáo thực tế và evidence: docs/member-a/acceptance-report.md, test-report.md và evidence/acceptance-summary.json. Cách chạy/ghép API/CSRF/migration: windows-setup.md và handover.md.
