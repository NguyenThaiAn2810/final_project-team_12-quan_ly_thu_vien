-- ============================================================================
-- No4 — Quản lý thư viện · Cấu trúc cơ sở dữ liệu (6 bảng)
-- Database: quan_ly_thu_vien (utf8mb4)
-- Tham chiếu: No4_quan_ly_thu_vien.md (mục DB) & docs/CONVENTIONS.md
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `quan_ly_thu_vien`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `quan_ly_thu_vien`;

SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- 1. admins (A phụ trách) — Tài khoản thủ thư
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `login_id` VARCHAR(20) NOT NULL COMMENT 'Tài khoản đăng nhập của thủ thư',
    `password` VARCHAR(255) NOT NULL COMMENT 'Mật khẩu băm bằng password_hash()',
    `actived_flag` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '0: Khóa; 1: Hoạt động',
    `updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_admins_login_id` (`login_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. users (A phụ trách) — Bạn đọc (Giáo viên / Sinh viên)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `type` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1: Giáo viên; 2: Sinh viên',
    `name` VARCHAR(250) NOT NULL COMMENT 'Họ và tên',
    `user_code` VARCHAR(15) NULL DEFAULT NULL COMMENT 'Mã SV / mã GV; cho phép NULL khi tự đăng ký',
    `avatar` VARCHAR(250) NULL DEFAULT NULL COMMENT 'Tên tệp ảnh trong final-api/web/avatar',
    `description` TEXT NULL,
    `email` VARCHAR(100) NOT NULL COMMENT 'Dùng để đăng nhập và nhận email kích hoạt / cấp lại mật khẩu',
    `password` VARCHAR(255) NOT NULL COMMENT 'Mật khẩu băm bằng password_hash()',
    `status` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0: Chưa kích hoạt; 1: Hoạt động; 2: Bị khóa',
    `auth_version` INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Thu hồi phiên cũ khi đổi/reset mật khẩu hoặc khóa',
    `activation_token` VARCHAR(64) NULL DEFAULT NULL COMMENT 'bin2hex(random_bytes(32)); NULL sau khi kích hoạt',
    `token_expired` DATETIME NULL DEFAULT NULL COMMENT 'Hạn link kích hoạt = thời điểm đăng ký + 24 giờ',
    `last_login` DATETIME NULL DEFAULT NULL,
    `reset_requested` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0: không có yêu cầu; 1: đang yêu cầu cấp lại mật khẩu',
    `reset_requested_at` DATETIME NULL DEFAULT NULL,
    `updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_users_user_code` (`user_code`),
    UNIQUE KEY `uk_users_email` (`email`),
    KEY `idx_users_status_created` (`status`, `created`),
    KEY `idx_users_activation_token` (`activation_token`),
    KEY `idx_users_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. categories (B phụ trách) — Thể loại sách
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(10) NOT NULL COMMENT 'Mã thể loại',
    `name` VARCHAR(50) NOT NULL COMMENT 'Tên thể loại',
    `sort_order` INT NOT NULL DEFAULT 0 COMMENT 'Thứ tự hiển thị',
    `updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_categories_code` (`code`),
    UNIQUE KEY `uk_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. books (B phụ trách) — Kho đầu sách
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `books` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_id` INT UNSIGNED NOT NULL COMMENT 'Tham chiếu categories.id',
    `isbn` VARCHAR(13) NULL DEFAULT NULL COMMENT 'ISBN 10 hoặc 13 chữ số; cho phép NULL',
    `name` VARCHAR(250) NOT NULL COMMENT 'Tên sách',
    `author` VARCHAR(250) NOT NULL COMMENT 'Tác giả',
    `publisher` VARCHAR(100) NULL DEFAULT NULL COMMENT 'Nhà xuất bản',
    `publish_year` SMALLINT UNSIGNED NULL DEFAULT NULL COMMENT 'Năm xuất bản',
    `shelf` VARCHAR(20) NULL DEFAULT NULL COMMENT 'Vị trí kệ, vd A2-05',
    `quantity` INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Tổng số cuốn (số còn lại tính từ book_transactions)',
    `cover` VARCHAR(250) NULL DEFAULT NULL COMMENT 'Tên tệp ảnh bìa trong final-api/web/cover',
    `description` TEXT NULL,
    `updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_books_isbn` (`isbn`),
    KEY `idx_books_category_id` (`category_id`),
    KEY `idx_books_name` (`name`),
    CONSTRAINT `fk_books_category`
        FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. loan_rules (C phụ trách) — Quy định mượn theo loại bạn đọc
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `loan_rules` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_type` TINYINT(1) NOT NULL COMMENT 'Khớp users.type: 1 Giáo viên; 2 Sinh viên',
    `max_books` TINYINT UNSIGNED NOT NULL COMMENT 'Số cuốn tối đa đang mượn cùng lúc',
    `loan_days` SMALLINT UNSIGNED NOT NULL COMMENT 'Số ngày mượn mặc định / tối đa',
    `renew_days` SMALLINT UNSIGNED NOT NULL COMMENT 'Số ngày cộng thêm mỗi lần gia hạn',
    `max_renew` TINYINT UNSIGNED NOT NULL COMMENT 'Số lần gia hạn tối đa mỗi phiếu',
    `updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_loan_rules_user_type` (`user_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. book_transactions (C phụ trách) — Phiếu mượn – trả sách
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `book_transactions` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `book_id` INT UNSIGNED NOT NULL COMMENT 'Tham chiếu books.id',
    `user_id` INT UNSIGNED NOT NULL COMMENT 'Tham chiếu users.id',
    `borrowed_date` DATE NOT NULL COMMENT 'Ngày mượn',
    `return_plan_date` DATE NOT NULL COMMENT 'Hạn trả (cập nhật khi gia hạn)',
    `return_actual_date` DATE NULL DEFAULT NULL COMMENT 'Ngày trả thực tế; NULL = chưa trả',
    `renew_count` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số lần đã gia hạn',
    `lend_admin_id` INT UNSIGNED NOT NULL COMMENT 'admins.id thủ thư lập phiếu mượn',
    `return_admin_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'admins.id thủ thư nhận trả',
    `description` VARCHAR(500) NULL DEFAULT NULL COMMENT 'Ghi chú tình trạng sách',
    `updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_bt_book_open` (`book_id`, `return_actual_date`),
    KEY `idx_bt_user_open` (`user_id`, `return_actual_date`),
    KEY `idx_bt_status_plan` (`return_actual_date`, `return_plan_date`),
    KEY `idx_bt_borrowed_date` (`borrowed_date`),
    CONSTRAINT `fk_bt_book`
        FOREIGN KEY (`book_id`) REFERENCES `books` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT `fk_bt_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT `fk_bt_lend_admin`
        FOREIGN KEY (`lend_admin_id`) REFERENCES `admins` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT `fk_bt_return_admin`
        FOREIGN KEY (`return_admin_id`) REFERENCES `admins` (`id`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
