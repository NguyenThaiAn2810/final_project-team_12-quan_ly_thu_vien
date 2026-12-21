<?php
declare(strict_types=1);

require_once __DIR__ . '/api.php';
require_once __DIR__ . '/db.php';

/**
 * Khung xác thực & phân quyền dùng chung (A phụ trách chính — hoàn thiện ở Bước 03).
 * Session tách riêng $_SESSION['admin'] và $_SESSION['user'] theo đặc tả đề No4.
 */

function auth_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function auth_login_admin(array $admin): void
{
    auth_start_session();
    session_regenerate_id(true);
    unset($_SESSION['user']);
    $_SESSION['admin'] = [
        'id' => (int) $admin['id'],
        'login_id' => (string) $admin['login_id'],
        'role' => 'admin',
        'logged_in_at' => date('Y-m-d H:i'),
    ];
}

function auth_login_user(array $user): void
{
    auth_start_session();
    session_regenerate_id(true);
    unset($_SESSION['admin']);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'email' => (string) $user['email'],
        'name' => (string) $user['name'],
        'type' => (int) $user['type'],
        'user_code' => $user['user_code'] ?? null,
        'avatar' => $user['avatar'] ?? null,
        'role' => 'user',
        'logged_in_at' => date('Y-m-d H:i'),
    ];
}

function auth_logout_admin(): void
{
    auth_start_session();
    unset($_SESSION['admin']);
}

function auth_logout_user(): void
{
    auth_start_session();
    unset($_SESSION['user']);
}

/**
 * Trả về thông tin admin đang đăng nhập (kiểm tra lại actived_flag = 1 từ DB).
 */
function auth_current_admin(): ?array
{
    auth_start_session();
    $sessionAdmin = $_SESSION['admin'] ?? null;
    if (!is_array($sessionAdmin) || empty($sessionAdmin['id'])) {
        return null;
    }

    $stmt = db()->prepare('SELECT id, login_id, actived_flag FROM admins WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => (int) $sessionAdmin['id']]);
    $row = $stmt->fetch();

    if ($row === false || (int) $row['actived_flag'] !== 1) {
        unset($_SESSION['admin']);
        return null;
    }

    $_SESSION['admin']['login_id'] = (string) $row['login_id'];
    return $_SESSION['admin'];
}

/**
 * Trả về thông tin user đang đăng nhập.
 * Mỗi request đọc lại users.status từ DB; nếu bị khóa/không hoạt động thì hủy session ngay.
 */
function auth_current_user(): ?array
{
    auth_start_session();
    $sessionUser = $_SESSION['user'] ?? null;
    if (!is_array($sessionUser) || empty($sessionUser['id'])) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT id, type, name, user_code, avatar, email, status FROM users WHERE id = :id LIMIT 1'
    );
    $stmt->execute(['id' => (int) $sessionUser['id']]);
    $row = $stmt->fetch();

    if ($row === false || (int) $row['status'] !== 1) {
        unset($_SESSION['user']);
        return null;
    }

    $_SESSION['user']['type'] = (int) $row['type'];
    $_SESSION['user']['name'] = (string) $row['name'];
    $_SESSION['user']['user_code'] = $row['user_code'];
    $_SESSION['user']['avatar'] = $row['avatar'];
    $_SESSION['user']['email'] = (string) $row['email'];

    return $_SESSION['user'];
}

function require_admin(): array
{
    $admin = auth_current_admin();
    if ($admin !== null) {
        return $admin;
    }

    if (auth_current_user() !== null) {
        throw new ApiException(403, 'Bạn không có quyền truy cập chức năng của thủ thư.');
    }

    throw new ApiException(401, 'Vui lòng đăng nhập bằng tài khoản thủ thư.');
}

function require_user(): array
{
    $user = auth_current_user();
    if ($user !== null) {
        return $user;
    }

    if (auth_current_admin() !== null) {
        throw new ApiException(403, 'Chức năng này chỉ dành cho tài khoản bạn đọc.');
    }

    throw new ApiException(401, 'Vui lòng đăng nhập bằng tài khoản bạn đọc.');
}
