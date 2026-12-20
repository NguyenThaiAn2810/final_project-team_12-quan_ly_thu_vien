<?php
declare(strict_types=1);

class AuthModel
{
    public function __construct(private PDO $connection) {}

    public function authenticate(string $login, string $password): array
    {
        $invalid = 'Tài khoản hoặc mật khẩu không đúng.';
        $stmt = $this->connection->prepare('SELECT id, email, name, type, user_code, avatar, password, status, auth_version FROM users WHERE email = :login LIMIT 1');
        $stmt->execute(['login' => $login]);
        $user = $stmt->fetch();
        if ($user !== false) {
            // Email tồn tại: tuyệt đối không fallback sang admins.
            if (!password_verify($password, $user['password'])) throw new ApiException(401, $invalid);
            if ((int) $user['status'] === 0) throw new ApiException(403, 'Tài khoản chưa được kích hoạt. Vui lòng kiểm tra email.');
            if ((int) $user['status'] === 2) throw new ApiException(403, 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.');
            if ((int) $user['status'] !== 1) throw new ApiException(403, 'Tài khoản không hoạt động.');
            $stmt = $this->connection->prepare('UPDATE users SET last_login = NOW() WHERE id = :id AND status = 1');
            $stmt->execute(['id' => $user['id']]);
            auth_login_user($user);
            return $_SESSION['user'];
        }
        $stmt = $this->connection->prepare('SELECT id, login_id, password FROM admins WHERE login_id = :login AND actived_flag = 1 LIMIT 1');
        $stmt->execute(['login' => $login]);
        $admin = $stmt->fetch();
        if ($admin === false || !password_verify($password, $admin['password'])) throw new ApiException(401, $invalid);
        auth_login_admin($admin);
        return $_SESSION['admin'];
    }
}
