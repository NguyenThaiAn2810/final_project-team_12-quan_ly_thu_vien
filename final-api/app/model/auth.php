<?php
declare(strict_types=1);

class AuthModel
{
    public function __construct(private PDO $connection) {}

    // Loại tài khoản chỉ giới hạn vai trò, không thay đổi thứ tự tra cứu.
    public function authenticate(string $login, string $password, ?string $accountType = null): array
    {
        $invalid = 'Tài khoản hoặc mật khẩu không đúng.';
        if ($accountType !== null && !in_array($accountType, ['admin', 'user'], true)) {
            throw new ApiException(422, 'Loại tài khoản không hợp lệ.', ['account_type' => 'Chọn admin hoặc user.']);
        }

        $stmt = $this->connection->prepare('SELECT id, email, password, auth_version FROM users WHERE email = :login LIMIT 1');
        $stmt->execute(['login' => $login]);
        $user = $stmt->fetch();
        if ($user !== false) {
            if ($accountType === 'admin') throw new ApiException(401, $invalid);
            return $this->finishUser($user, $password, $invalid);
        }
        if ($accountType === 'user') throw new ApiException(401, $invalid);
        return $this->authenticateAdmin($login, $password, $invalid);
    }

    private function finishUser(array $user, string $password, string $invalid): array
    {
        if (!verify_reader_password($password, $user['password'])) throw new ApiException(401, $invalid);

        // Không giữ khóa khi xác minh mật khẩu. Đọc lại sau khi chờ khóa/reset đồng thời.
        $this->connection->beginTransaction();
        try {
            $stmt = $this->connection->prepare(
                'SELECT id, email, name, type, user_code, avatar, password, status, auth_version
                 FROM users WHERE id = ? AND email = ? FOR UPDATE'
            );
            $stmt->execute([$user['id'], $user['email']]);
            $current = $stmt->fetch();
            if (!$current) throw new ApiException(401, $invalid);
            if ((int) $current['status'] === 0) throw new ApiException(403, 'Tài khoản chưa được kích hoạt. Vui lòng kiểm tra email.');
            if ((int) $current['status'] === 2) throw new ApiException(403, 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.');
            if ((int) $current['status'] !== 1) throw new ApiException(403, 'Tài khoản không hoạt động.');
            if ($current['auth_version'] !== $user['auth_version'] || $current['password'] !== $user['password']) {
                throw new ApiException(401, $invalid);
            }
            $this->connection->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$user['id']]);
            $this->connection->commit();
        } catch (Throwable $error) {
            if ($this->connection->inTransaction()) $this->connection->rollBack();
            throw $error;
        }
        auth_login_user($current);
        return $_SESSION['user'];
    }

    private function authenticateAdmin(string $loginId, string $password, string $invalid): array
    {
        $stmt = $this->connection->prepare('SELECT id, login_id, password, actived_flag FROM admins WHERE login_id = :login LIMIT 1');
        $stmt->execute(['login' => $loginId]);
        $admin = $stmt->fetch();
        // Keep the same public error for a missing, invalid, or locked admin.
        if ($admin === false || !password_verify($password, $admin['password']) || (int) ($admin['actived_flag'] ?? 0) !== 1) {
            throw new ApiException(401, $invalid);
        }
        auth_login_admin($admin);
        return $_SESSION['admin'];
    }
}
