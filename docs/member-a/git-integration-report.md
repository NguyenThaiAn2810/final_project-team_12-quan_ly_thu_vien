# Báo cáo hợp nhất Git T5 — phần A

Ngày 28/12/2026 · Nhánh `feat/a-t5-home-integration` · không push, approve hoặc merge GitHub.

## Điểm đầu và điểm hợp nhất

| Mục | Giá trị |
|---|---|
| HEAD A trước merge | `26231ebd56d4306de53ce91f73f9de8495244a7e` |
| `origin/Dev` sau fetch | `9c4a348ee2b7ed3413ceb443c7aadc6f331285df` |
| Merge-base | `ec621335909f824b597f6a4cd2b5e1fa50c43e6a` |
| Backup | `backup/a-t5-before-merge-20261228-110117` |
| Commit merge | `160357f810766df3b32b73388bec3e7c4f59fd01` |
| Commit mã/kiểm thử T5 | `9dda71925fcd6fc301258584664f9ad70170ffe5` |
| Chiều merge | `origin/Dev` → `feat/a-t5-home-integration` |

Merge được tạo bằng `--no-ff --no-commit`, giải quyết thủ công rồi commit với identity tạm thời qua `git -c`; không đổi Git config toàn cục.

## Ba xung đột đã giải quyết

| Tệp | Giữ từ A | Ghép từ Dev |
|---|---|---|
| `final-api/app/controller/readers.php` | GET danh sách/chi tiết, No9, No8, CSRF và admin guard | No10 update/validate |
| `final-frontend/src/components/ReaderFields.vue` | form dùng chung, avatar event, props No9/No10 | maxlength, quy tắc mật khẩu và tuỳ chọn khi sửa |
| `final-frontend/src/views/users/ReaderListView.vue` | lọc, phân trang, trạng thái tải/lỗi/rỗng, modal | link `RouterLink` tới `/admin/users/:id/edit` |

Sau khi stage, `git diff --name-only --diff-filter=U` và `git ls-files -u` đều rỗng; không còn marker xung đột.

## Các quyết định bảo toàn phạm vi

- Không lấy toàn bộ `ours` hoặc `theirs`; giữ nghiệp vụ No8/No9 của A và phần No10/No17/No10 liên quan đã có trên Dev.
- Không chép nguyên nhánh C `origin/feat/t5-my-loans-dashboard` (`50c6f03`). Dev chưa có No18/dashboard; không tạo route giả `/user/my-loans`.
- B/C giữ file nền đã có. Tách API OPAC công khai của No17 khỏi API quản trị sách; không hạ guard của API quản trị.
- Commit merge tách khỏi commit T5 và tài liệu bàn giao.

## Kiểm tra cấu trúc Git

- `origin/Dev` là tổ tiên của commit merge.
- Branch hiện tại chỉ đi trước remote head A; không có `.env`, config local, token, ảnh thử, log, `node_modules` hoặc `dist` được stage.
- Bằng chứng kiểm thử và trạng thái hiện tại: [t5-integration-report.md](t5-integration-report.md).
