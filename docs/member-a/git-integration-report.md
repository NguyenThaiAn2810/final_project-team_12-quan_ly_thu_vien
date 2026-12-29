# Báo cáo hợp nhất Git T5 — phần A

Ngày 28/12/2026 · Nhánh `feat/a-t5-home-integration` · [PR #4 vào Dev](https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien/pull/4) · chờ review.

## Điểm đầu và điểm hợp nhất

| Mục | Giá trị |
|---|---|
| HEAD A trước merge | `26231ebd56d4306de53ce91f73f9de8495244a7e` |
| `origin/Dev` sau fetch | `9c4a348ee2b7ed3413ceb443c7aadc6f331285df` |
| Merge-base | `ec621335909f824b597f6a4cd2b5e1fa50c43e6a` |
| Backup | `backup/a-t5-before-merge-20261228-110117` |
| Commit merge | `160357f810766df3b32b73388bec3e7c4f59fd01` |
| Commit mã/kiểm thử T5 | `9dda71925fcd6fc301258584664f9ad70170ffe5` |
| HEAD trước final audit | `b350dac21191482b590759fc640c9fede60a8050` |
| Phiên, mật khẩu và đăng ký | `2d4c154b849b57aee65d4d2b9661b2908baa7a4f` |
| No8/9 và tích hợp No10 | `20795e5b39fbe7070c0900f12c9a0ed9c3c801b3` |
| Batch và mã ứng dụng đã thử | `4f4803886a2ecc79d21a4ccd4fc8c61d9faba642` |
| Kiểm thử Linux | `12f0471a1b6f171e54d7dfed0c6830fd9f88ecbe` |
| Chiều merge | `origin/Dev` → `feat/a-t5-home-integration` |

Merge được tạo bằng `--no-ff --no-commit`, giải quyết thủ công rồi commit với identity tạm thời qua `git -c`; không đổi Git config toàn cục.

## Ba xung đột đã giải quyết

| Tệp | Giữ từ A | Ghép từ Dev |
|---|---|---|
| `final-api/app/controller/readers.php` | GET danh sách, No8/9, CSRF, admin guard, reset trả thông báo chứa email | GET chi tiết theo ID, No10 validate theo ID và update |
| `final-frontend/src/components/ReaderFields.vue` | thứ tự, nhãn, giới hạn trường và kiểm tra khi tạo | `isEdit`, `existingAvatar`, hiển thị ảnh cũ, không ép đổi mật khẩu/ảnh |
| `final-frontend/src/views/users/ReaderListView.vue` | lọc, phân trang, trạng thái tải/lỗi/rỗng, modal | link `RouterLink` tới `/admin/users/:id/edit` |

Sau khi stage, `git diff --name-only --diff-filter=U` và `git ls-files -u` đều rỗng; không còn marker xung đột.

## Các quyết định bảo toàn phạm vi

- Đối chiếu từng khối của hai phía, không lấy toàn bộ `ours` hoặc `theirs`. Giới hạn độ dài dùng validator thay `maxlength` cắt dữ liệu trước khi báo lỗi.
- Hai tệp tự ghép `common/reader.php` và `model/reader.php` giữ `validate_reader_update`, `find`, `update`, `assertUnique` loại trừ ID hiện tại. `resetPassword(int $id): string` trả email sau commit. Đã đối chứng No10 và reset đồng thời trên ba bản; thử thêm lỗi SMTP và rollback riêng trên A.
- Không chép nguyên nhánh C `origin/feat/t5-my-loans-dashboard` (`50c6f03`). Dev chưa có No18/dashboard; không tạo route giả `/user/my-loans`.
- Giữ OPAC, route sửa bạn đọc và màn hình tra cứu của B từ Dev. Điểm chạm No10 trong `ReaderEditView.vue` là kiểm tra form chung, không sửa nghiệp vụ kho hoặc lưu thông. Không thay schema/seed hay thêm dependency.
- Commit merge tách khỏi commit T5 và tài liệu bàn giao.

## Kiểm tra cấu trúc Git

- `origin/Dev` là tổ tiên của commit merge.
- Các commit mới trên A không chứa `.env`, config local, token thật, ảnh thử, log, `node_modules` hoặc `dist`. `evidence/t5-results.json` là bằng chứng lịch sử đã có ở `26231eb`.
- Bằng chứng kiểm thử và trạng thái hiện tại: [t5-integration-report.md](t5-integration-report.md).
