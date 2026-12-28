# Nghiệm thu và tích hợp T5 của thành viên A — Linux

Ngày 28/12/2026 · Nhánh `feat/a-t5-home-integration` · [Issue #3](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/issues/3) · [PR #4](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/4) · base `Dev`

**Kết luận:** phần A đã ghép `origin/Dev`, xử lý ba conflict, hoàn thiện các luồng No1/No8/No9/No14/No15/No16/Batch và giữ các thay đổi B/No17 trên Dev. No18/Dashboard của C chưa nằm trên Dev nên vẫn là phụ thuộc tích hợp; không tạo route giả và không chép nguyên nhánh C. Không push hoặc thao tác GitHub.

## Git và phạm vi

- Commit merge: `160357f810766df3b32b73388bec3e7c4f59fd01`.
- Commit T5 mã/kiểm thử: `9dda71925fcd6fc301258584664f9ad70170ffe5`.
- `origin/Dev` tại lần fetch: `9c4a348ee2b7ed3413ceb443c7aadc6f331285df`.
- HEAD A trước merge: `26231ebd56d4306de53ce91f73f9de8495244a7e`.
- Backup: `backup/a-t5-before-merge-20261228-110117`.
- Chi tiết hướng merge và từng conflict: [git-integration-report.md](git-integration-report.md).

## Trạng thái chức năng

| Phạm vi | Trạng thái | Bằng chứng / giới hạn |
|---|---|---|
| No1 — login, session, role, home | PASS | API auth, router guard, tám link Admin, logout và phiên hết hạn đạt |
| No8 — quản lý bạn đọc | PASS | lọc, phân trang, lock/unlock, delete, reset, rollback SMTP và chống nhấn lặp đạt |
| No9 — thêm bạn đọc | PASS | ba bước, avatar bắt buộc, trùng dữ liệu, `lowercase1` và login sau tạo đạt |
| No10 — sửa bạn đọc | PASS | bỏ trống password/avatar giữ nguyên và thay từng phần đã kiểm tra qua API; route/link UI được render và nối đúng |
| No14 — tự đăng ký | PASS | validate, password chữ thường + số, avatar, Mailpit, rollback và rate limit đạt |
| No15 — kích hoạt | PASS | token sai/hết hạn/dùng lại, POST xác nhận và login sau kích hoạt đạt |
| No16 — hồ sơ | PASS | tên/avatar, quyền sở hữu, tám thông báo đổi mật khẩu, `lowercase1`, thu hồi phiên đạt |
| Batch | PASS | CLI-only, mặc định dry-run, `--apply`, GET_LOCK, lịch sử mượn, avatar và log đạt |
| B — No2–No7 | PRESERVED | các thay đổi Dev được giữ; không tái chạy riêng toàn bộ B trong ma trận Linux này |
| B — No17 | PASS | OPAC guest list/detail/filter/invalid filter đã kiểm tra |
| C — No11–No13 nền | PARTIAL / BLOCKED | các ca lưu thông nền vẫn chạy; sáu assertion `t5-review.php` cần phần C chưa ghép |
| C — No18/Dashboard | BLOCKED | `origin/feat/t5-my-loans-dashboard` chưa có trong `origin/Dev`; không tích hợp trong PR A |

## Thay đổi chính

- Đồng bộ `readers.php`, `reader.php`, `ReaderModel` và `ReaderFields` cho No9/No10; password/avatar của No10 là tuỳ chọn khi sửa.
- Tách lỗi email, tên, avatar và password theo hợp đồng; No16 giữ đúng tám thông báo tiếng Việt.
- Thêm kiểm tra phía Vue cho No9/No10/No16, gồm quy tắc 8–32 ký tự có chữ và số.
- Tách `validate_profile_password()` khỏi validate đăng ký; `ReaderModel::changePassword()` vẫn kiểm tra password hiện tại và password mới trùng cũ.
- Batch ghi log dry-run/apply, ghi `error_log()` khi lỗi và kiểm tra lại tuổi tài khoản/lịch sử trước DELETE.
- Thêm endpoint chỉ đọc `final-api/app/controller/opac.php` và model OPAC; không mở quyền cho API quản trị.
- Bổ sung acceptance cases No9/No10/No16/Forgot/Batch và test JS `tests/profile-validation.mjs`.

## Môi trường Linux cô lập

- PHP app-local: `.runtime/ubuntu/bin/php`, PHP 8.6.1 NTS, có `pdo_mysql`, `curl`, `fileinfo`.
- MySQL app-local 8.4.13 tại `127.0.0.1:3317`; DB fixture riêng `quan_ly_thu_vien_test_a_20261228_111918`.
- Mailpit loopback tại SMTP `127.0.0.1:1025`, UI/API `127.0.0.1:8025`.
- Node 26.14.0, npm 11.21.3; Vite proxy tới PHP `127.0.0.1:8086`.
- Không dùng DB thật, SMTP Internet, seed/migration trên môi trường thật hoặc Git config toàn cục.

## Kết quả kiểm thử thực tế

| Lệnh / nhóm | Kết quả |
|---|---|
| `python3 tests/acceptance/run-matrix.py ... --name linux-t5-20261228-final2` | `member-a-api 92 PASS`, `auth-api 37 PASS`, `registration-api 58 PASS`, PHP lint `40/40 PASS` |
| `node tests/auth-store.mjs` | 8 PASS |
| `node tests/member-a-ui.mjs` | 15 PASS |
| `node tests/registration-render.mjs` | 5 PASS |
| `node tests/profile-validation.mjs` | 8 PASS |
| `php tests/acceptance/batch.php` | 13 PASS |
| `php tests/acceptance/error-logging.php` | `LOG01 PASS` |
| OPAC guest/detail/filter shell checks | 4 PASS |
| `npm ci && npm run build` | build thành công |
| `php database/migrate-member-a.php` trên DB fixture | `auth_version already exists; no changes` |
| Browser Chromium thật, `/login` và `/books` | 1366/768/390 px; lọc Vue.js, mở chi tiết, không có page error/console error |
| `t5-review.php` phần A | `A-reset-race`, `A-roles`, `A-batch-http`: PASS |

`t5-review.php` vẫn exit 1 khi chạy cả phần C: `C-duplicate`, `C-overdue` và bốn nhóm `overdue_group` FAIL trên bản Dev hiện tại. Đây là bằng chứng phần C chưa được ghép, không được cộng vào PASS của A và không được sửa bằng cách kéo nguyên nhánh C vào PR A.

## Lệnh chạy lại

```bash
cd quan-ly-thu-vien
export LIBRARY_DB_CONFIG="$PWD/.runtime/acceptance/db.php"
export LIBRARY_MAIL_CONFIG="$PWD/.runtime/acceptance/mail.php"

python3 tests/acceptance/run-matrix.py \
  --php "$PWD/.runtime/ubuntu/bin/php" \
  --base http://127.0.0.1:8086 \
  --name rerun-linux

.runtime/ubuntu/bin/php tests/acceptance/batch.php
.runtime/ubuntu/bin/php tests/acceptance/error-logging.php
.runtime/node26/node-v26.14.0-linux-x64/bin/node tests/profile-validation.mjs
```

Batch mặc định là dry-run. Chỉ dùng `--apply --id=<fixture-id>` trên DB acceptance; không dùng tài khoản thật.

## Ca chưa chạy / giới hạn

- Không chạy SMTP Internet, Scheduler thật hoặc `tests/acceptance/e2e.cjs` qua Apache production; chỉ dùng Mailpit và Chromium loopback.
- Không push, approve, merge hoặc đăng cập nhật GitHub.
- No18/Dashboard và các thay đổi C vẫn chờ PR riêng sau khi nhóm xác nhận hợp đồng.
