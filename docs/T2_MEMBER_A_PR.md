# Nội dung PR chuẩn bị cho B review — chưa tạo PR

## Tiêu đề / commit đề xuất

feat(auth): complete member A T2 login, session, authorization and home pages

## Nội dung

Hoàn thiện đăng nhập gộp Admin/User, API me/logout, session và phân quyền server cho T2. Vue khôi phục phiên trước khi render trang bảo vệ, kiểm tra lại phiên khi điều hướng, hiển thị hai trang chủ và menu tài khoản, giữ trạng thái khi logout lỗi. Tận dụng chức năng thể loại B và giữ nguyên route lịch sử C.

Sửa nhỏ services/api.js để từ chối response HTML/JSON không đúng contract, tránh báo logout thành công giả. Không sửa schema/seed hoặc nghiệp vụ B/C.

## Validation và giới hạn

- API thật trên DB test MariaDB riêng và Vite proxy: 36/36 PASS; auth store: 8/8 PASS.
- PHP lint, Node 26.14.0 + Vue 3.5.47 production build, git diff --check đạt.
- Checklist bắt buộc 29 PASS / 0 FAIL / 19 BLOCKED; chưa kết luận T2_MEMBER_A_PASS.
- UI chưa chạy vì browser/native helper không khả dụng. PHP 8.6.1 tải chính thức nhưng cần VC runtime 14.52; API đang chạy PHP 8.1.25.
- History API/view nghiệp vụ còn phụ thuộc C. Chi tiết: [T2_MEMBER_A.md](T2_MEMBER_A.md).

## Reviewer

B review thứ tự User trước Admin, không fallback, session rotation/revocation, guard/restore và luồng thể loại. Hoàn tất các ca BLOCKED trước nghiệm thu T2.

Người dùng đã cho phép commit và push nhánh feat/a-login-home. Chưa tạo PR hoặc merge.
