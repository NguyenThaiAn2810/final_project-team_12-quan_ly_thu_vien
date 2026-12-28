# Bàn giao T5 phần A — Linux

Ngày 28/12/2026 · Nhánh `feat/a-t5-home-integration` · không push hoặc thao tác GitHub.

## Trạng thái hiện tại

- Merge commit riêng: `160357f810766df3b32b73388bec3e7c4f59fd01`.
- Commit mã/kiểm thử T5: `9dda71925fcd6fc301258584664f9ad70170ffe5`.
- `origin/Dev` đã được ghép đúng chiều và ba conflict đã giải quyết; chi tiết ở [git-integration-report.md](git-integration-report.md).
- T5 đã hoàn thiện No1/No8/No9/No14/No15/No16/Batch; giữ phần Dev của B và thêm/giữ OPAC No17 công khai.
- No18/Dashboard của C chưa có trong `origin/Dev`. Không tạo route giả, không chép nguyên `origin/feat/t5-my-loans-dashboard`.
- Backup trước merge: `backup/a-t5-before-merge-20261228-110117`.

## Contract cần giữ

- API prefix: `/app/controller/`; JSON gồm `success`, `code`, `message`, `data`, `errors`.
- Ghi dữ liệu phải dùng cookie session và `X-CSRF-Token`; sai quyền 403, hết/thu hồi phiên 401, validate 422.
- `readers.php?action=validate|update&id=<id>`: password và avatar có thể bỏ trống khi sửa; bỏ trống giữ nguyên giá trị cũ.
- `readers.php?action=create|validate`: password ban đầu và avatar bắt buộc.
- `profile.php?action=change_password`: giữ đúng tám thông báo No16 trong [báo cáo T5](t5-integration-report.md).
- `opac.php` chỉ GET công khai; không dùng endpoint quản trị để tra cứu guest.
- Batch mặc định dry-run; `--apply` chỉ dùng trên fixture đã xác minh.

## Kiểm thử Linux

- DB thử riêng: MySQL 8.4.13 tại `127.0.0.1:3317`; Mailpit `1025/8025`; PHP app-local 8.6.1; Node26.14.0.
- API matrix: member-a `92 PASS`, auth `37 PASS`, registration `58 PASS`; lint `40/40 PASS`.
- Frontend: auth store `8 PASS`, router/UI SSR `15 PASS`, registration SSR `5 PASS`, No16 JS `8 PASS`; build Vue PASS.
- Batch `13 PASS`, sanitized error log `1 PASS`, OPAC shell `4 PASS`.
- Browser Chromium: `/login` và `/books` ở 1366/768/390; lọc OPAC và modal chi tiết đạt; không có page error/console error.
- `t5-review.php`: các ca A đạt. Sáu ca C vẫn FAIL trên Dev vì thiếu phần C; không coi là lỗi của A và không kéo C vào.

Xem [t5-integration-report.md](t5-integration-report.md) để biết lệnh chạy lại, giới hạn và bằng chứng chi tiết.

## Cách tiếp tục an toàn

1. Giữ nguyên `LIBRARY_DB_CONFIG`/`LIBRARY_MAIL_CONFIG` trỏ `.runtime/acceptance/*`; không dùng DB thật.
2. Chạy lại `run-matrix.py`, build và browser trước khi đổi source.
3. B review các thay đổi No10/No17 trên Dev; C cung cấp PR riêng cho No18/Dashboard và các ca lưu thông còn thiếu.
4. Chỉ sau khi review chéo và test chung đạt mới cập nhật PR #4/Issue #3 và push thường; hiện chưa đăng gì.

Không commit `db.local.php`, `mail.local.php`, `.runtime`, `node_modules`, `dist`, avatar upload, log, token hoặc password.
