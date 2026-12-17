-- ============================================================================
-- No4 — Quản lý thư viện · Dữ liệu mẫu dùng chung cho A, B, C
-- Chạy sau database/schema.sql. An toàn khi chạy lại (reset dữ liệu mẫu).
--
-- Tài khoản mẫu (password_hash bcrypt):
--   Admin : admin001 / Admin123
--           admin002 / Admin123
--   User  : gv.lan@library.edu.vn             / User1234 (Giáo viên, hoạt động)
--           sv.minh@library.edu.vn            / User1234 (Sinh viên, có phiếu quá hạn)
--           sv.hoa@library.edu.vn             / User1234 (Sinh viên, yêu cầu reset MK)
--           gv.hung@library.edu.vn            / User1234 (Giáo viên, quá hạn 8-14 ngày)
--           sv.chua_kich_hoat@library.edu.vn  / User1234 (Chưa kích hoạt, chưa có mã)
--           sv.bikhoa@library.edu.vn          / User1234 (Bị khóa)
-- ============================================================================

USE `quan_ly_thu_vien`;
SET NAMES utf8mb4;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE `book_transactions`;
TRUNCATE TABLE `loan_rules`;
TRUNCATE TABLE `books`;
TRUNCATE TABLE `categories`;
TRUNCATE TABLE `users`;
TRUNCATE TABLE `admins`;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. admins (A) — Mật khẩu: Admin123
-- ----------------------------------------------------------------------------
INSERT INTO `admins` (`id`, `login_id`, `password`, `actived_flag`) VALUES
(1, 'admin001', '$2y$10$2ih5us4dEAZsAEaDme9ytOrqbiE./H/5DdIe1dwoXbF.33RgPB6QS', 1),
(2, 'admin002', '$2y$10$2ih5us4dEAZsAEaDme9ytOrqbiE./H/5DdIe1dwoXbF.33RgPB6QS', 1);

-- ----------------------------------------------------------------------------
-- 2. users (A) — Mật khẩu: User1234
-- ----------------------------------------------------------------------------
INSERT INTO `users` (
    `id`, `type`, `name`, `user_code`, `avatar`, `description`,
    `email`, `password`, `status`, `activation_token`, `token_expired`,
    `last_login`, `reset_requested`, `reset_requested_at`
) VALUES
(
    1, 1, 'Nguyễn Thị Lan', 'GV001', NULL, 'Giảng viên khoa Công nghệ thông tin',
    'gv.lan@library.edu.vn', '$2y$10$/tIS1UouiNcRiJffRsEOP.TZrzmHxPH2etJHSKk11zMU7yGKTn6jK',
    1, NULL, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY), 0, NULL
),
(
    2, 2, 'Trần Văn Minh', 'SV001', NULL, 'Sinh viên khóa K22',
    'sv.minh@library.edu.vn', '$2y$10$/tIS1UouiNcRiJffRsEOP.TZrzmHxPH2etJHSKk11zMU7yGKTn6jK',
    1, NULL, NULL, DATE_SUB(NOW(), INTERVAL 3 DAY), 0, NULL
),
(
    3, 2, 'Lê Thị Hoa', 'SV002', NULL, 'Sinh viên khóa K23 - đang chờ cấp lại mật khẩu',
    'sv.hoa@library.edu.vn', '$2y$10$/tIS1UouiNcRiJffRsEOP.TZrzmHxPH2etJHSKk11zMU7yGKTn6jK',
    1, NULL, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY), 1, DATE_SUB(NOW(), INTERVAL 2 HOUR)
),
(
    4, 1, 'Phạm Quốc Hùng', 'GV002', NULL, 'Giảng viên khoa Kinh tế',
    'gv.hung@library.edu.vn', '$2y$10$/tIS1UouiNcRiJffRsEOP.TZrzmHxPH2etJHSKk11zMU7yGKTn6jK',
    1, NULL, NULL, DATE_SUB(NOW(), INTERVAL 12 DAY), 0, NULL
),
(
    5, 1, 'Đỗ Minh Tuấn', NULL, NULL, 'Tài khoản tự đăng ký, chưa kích hoạt email và chưa cấp mã (phân loại mặc định 1)',
    'sv.chua_kich_hoat@library.edu.vn', '$2y$10$/tIS1UouiNcRiJffRsEOP.TZrzmHxPH2etJHSKk11zMU7yGKTn6jK',
    0, 'a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2c3d4e5f6a1b2',
    DATE_ADD(NOW(), INTERVAL 24 HOUR), NULL, 0, NULL
),
(
    6, 2, 'Vũ Hải Nam', 'SV003', NULL, 'Tài khoản bị khóa để kiểm thử đăng nhập',
    'sv.bikhoa@library.edu.vn', '$2y$10$/tIS1UouiNcRiJffRsEOP.TZrzmHxPH2etJHSKk11zMU7yGKTn6jK',
    2, NULL, NULL, DATE_SUB(NOW(), INTERVAL 20 DAY), 0, NULL
);

-- ----------------------------------------------------------------------------
-- 3. categories (B)
-- Ghi chú: id=5 (KH) chưa có sách để kiểm thử xóa thành công ở No2;
--          id=1..4 đã có sách để kiểm thử chặn xóa ở No2.
-- ----------------------------------------------------------------------------
INSERT INTO `categories` (`id`, `code`, `name`, `sort_order`) VALUES
(1, 'CNTT', 'Công nghệ thông tin', 10),
(2, 'KT',   'Kinh tế', 20),
(3, 'NN',   'Ngoại ngữ', 30),
(4, 'VH',   'Văn học', 40),
(5, 'KH',   'Khoa học tự nhiên', 50);

-- ----------------------------------------------------------------------------
-- 4. books (B)
-- Ghi chú kiểm thử:
--   id=3 có quantity=1, hiện còn 1 cuốn (dùng kiểm thử mượn cuốn cuối đồng thời)
--   id=7 có quantity=1, đang được mượn 1 cuốn (còn 0 cuốn, kiểm thử ngày dự kiến có lại)
-- ----------------------------------------------------------------------------
INSERT INTO `books` (
    `id`, `category_id`, `isbn`, `name`, `author`, `publisher`,
    `publish_year`, `shelf`, `quantity`, `cover`, `description`
) VALUES
(1, 1, '9786043001011', 'Lập trình PHP & MySQL thực chiến', 'Nguyễn Văn An', 'NXB Thông tin và Truyền thông', 2024, 'A1-01', 4, NULL, 'Hướng dẫn xây dựng ứng dụng web với PHP PDO và MySQL.'),
(2, 1, '9786043001028', 'Thiết kế cơ sở dữ liệu quan hệ', 'Trần Quốc Bảo', 'NXB Khoa học và Kỹ thuật', 2023, 'A1-02', 3, NULL, 'Chuẩn hóa dữ liệu, chỉ mục và giao dịch trong hệ quản trị CSDL.'),
(3, 1, '9786043001035', 'Vue.js 3 từ cơ bản đến nâng cao', 'Lê Hoàng Nam', 'NXB Thanh Niên', 2025, 'A1-03', 1, NULL, 'Cuốn duy nhất trong kho, dùng kiểm thử mượn đồng thời cuốn cuối.'),
(4, 2, '9786043002018', 'Kinh tế vi mô ứng dụng', 'Phạm Thị Thu', 'NXB Đại học Kinh tế Quốc dân', 2022, 'B2-01', 2, NULL, 'Giáo trình kinh tế vi mô dành cho sinh viên đại học.'),
(5, 2, '9786043002025', 'Nguyên lý kế toán doanh nghiệp', 'Hoàng Minh Đức', 'NXB Tài chính', 2023, 'B2-04', 2, NULL, 'Hệ thống tài khoản và báo cáo tài chính cơ bản.'),
(6, 3, '9786043003015', 'Ngữ pháp tiếng Anh học thuật', 'Raymond Murphy', 'Cambridge University Press', 2021, 'C1-02', 2, NULL, 'Tài liệu ôn luyện ngữ pháp đọc viết học thuật.'),
(7, 3, '9786043003022', 'Tiếng Nhật giao tiếp trình độ N4', 'Sato Kenji', 'NXB Tổng hợp TP.HCM', 2024, 'C1-05', 1, NULL, 'Tài liệu luyện nghe nói N4 (hiện đang được mượn hết).'),
(8, 4, '9786043004012', 'Truyện Kiều - Khảo cứu và chú giải', 'Nguyễn Du', 'NXB Văn học', 2020, 'D3-01', 3, NULL, 'Bản in có chú giải và khảo dị chi tiết.');

-- ----------------------------------------------------------------------------
-- 5. loan_rules (C) — Quy định chuẩn theo đặc tả No4
-- ----------------------------------------------------------------------------
INSERT INTO `loan_rules` (`id`, `user_type`, `max_books`, `loan_days`, `renew_days`, `max_renew`) VALUES
(1, 1, 10, 30, 7, 1),
(2, 2,  5, 14, 7, 1);

-- ----------------------------------------------------------------------------
-- 6. book_transactions (C) — Đủ trạng thái, 4 nhóm quá hạn, gia hạn, trả đúng/muộn
-- Dùng mốc ngày tương đối CURDATE() để luôn đúng vào mọi thời điểm kiểm thử
-- ----------------------------------------------------------------------------
INSERT INTO `book_transactions` (
    `id`, `book_id`, `user_id`, `borrowed_date`, `return_plan_date`,
    `return_actual_date`, `renew_count`, `lend_admin_id`, `return_admin_id`, `description`
) VALUES
-- 1. Đang mượn (Giáo viên, còn hạn nhiều, chưa gia hạn)
(1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY),  DATE_ADD(CURDATE(), INTERVAL 25 DAY), NULL, 0, 1, NULL, 'Sách mới, bìa nguyên vẹn'),

-- 2. Quá hạn nhóm 1-3 ngày (quá hạn 2 ngày, SV001)
(2, 1, 2, DATE_SUB(CURDATE(), INTERVAL 16 DAY), DATE_SUB(CURDATE(), INTERVAL 2 DAY),  NULL, 0, 1, NULL, 'Quá hạn 2 ngày (nhóm 1-3 ngày)'),

-- 3. Quá hạn nhóm 4-7 ngày (quá hạn 5 ngày, SV001)
(3, 2, 2, DATE_SUB(CURDATE(), INTERVAL 19 DAY), DATE_SUB(CURDATE(), INTERVAL 5 DAY),  NULL, 0, 1, NULL, 'Quá hạn 5 ngày (nhóm 4-7 ngày)'),

-- 4. Đang mượn - sắp đến hạn trong 3 ngày tới (còn 2 ngày, SV002)
(4, 2, 3, DATE_SUB(CURDATE(), INTERVAL 12 DAY), DATE_ADD(CURDATE(), INTERVAL 2 DAY),  NULL, 0, 2, NULL, 'Sắp đến hạn trả'),

-- 5. Quá hạn nhóm 8-14 ngày (quá hạn 10 ngày, GV002)
(5, 4, 4, DATE_SUB(CURDATE(), INTERVAL 40 DAY), DATE_SUB(CURDATE(), INTERVAL 10 DAY), NULL, 0, 1, NULL, 'Quá hạn 10 ngày (nhóm 8-14 ngày)'),

-- 6. Quá hạn nhóm > 14 ngày (quá hạn 20 ngày, SV001)
(6, 5, 2, DATE_SUB(CURDATE(), INTERVAL 34 DAY), DATE_SUB(CURDATE(), INTERVAL 20 DAY), NULL, 0, 2, NULL, 'Quá hạn 20 ngày (nhóm trên 14 ngày)'),

-- 7. Đang mượn - đã gia hạn 1 lần (GV001, 30 ngày + 7 ngày)
(7, 6, 1, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_ADD(CURDATE(), INTERVAL 17 DAY), NULL, 1, 1, NULL, 'Đã gia hạn 1 lần (+7 ngày)'),

-- 8. Đang mượn - cuốn duy nhất của sách id=7 (để test sách hết hàng & ngày dự kiến có lại)
(8, 7, 3, DATE_SUB(CURDATE(), INTERVAL 6 DAY),  DATE_ADD(CURDATE(), INTERVAL 8 DAY),  NULL, 0, 2, NULL, 'Cuốn duy nhất đang mượn'),

-- 9. Đã trả đúng hạn (SV002)
(9, 1, 3, DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 16 DAY), DATE_SUB(CURDATE(), INTERVAL 18 DAY), 0, 1, 1, 'Trả trước hạn 2 ngày'),

-- 10. Đã trả muộn 5 ngày (GV001)
(10, 2, 1, DATE_SUB(CURDATE(), INTERVAL 45 DAY), DATE_SUB(CURDATE(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 10 DAY), 0, 1, 2, 'Trả muộn 5 ngày'),

-- 11. Đã trả đúng hạn (sách id=3, hiện còn 1 cuốn sẵn sàng cho mượn)
(11, 3, 3, DATE_SUB(CURDATE(), INTERVAL 25 DAY), DATE_SUB(CURDATE(), INTERVAL 11 DAY), DATE_SUB(CURDATE(), INTERVAL 12 DAY), 0, 2, 2, 'Đã trả nguyên vẹn');
