<?php
declare(strict_types=1);

class AuthModel
{
    public function __construct(private PDO $connection) {}

    /**
     * Authenticate an account. When an account type is supplied, only the
     * matching table is queried. The legacy `login` form remains supported so
     * existing clients can let the server detect the account from the value.
     */
    public function authenticate(string $login, string $password, ?string $accountType = null): array
    {
        $invalid = 'Tài khoản hoặc mật khẩu không đúng.';
        if ($accountType !== null && !in_array($accountType, ['admin', 'user'], true)) {
            throw new ApiException(422, 'Loại tài khoản không hợp lệ.', ['account_type' => 'Chọn admin hoặc user.']);
        }

        // Explicit user login (email) never falls back to an admin account.
        if ($accountType === 'user') {
            return $this->authenticateUser($login, $password, $invalid);
        }

        // Explicit admin login (login_id), or the legacy auto-detected form.
        if ($accountType === 'admin') {
            return $this->authenticateAdmin($login, $password, $invalid);
        }

        // Preserve the original generic contract: a matching user email wins
        // before trying the admin table, including for non-email test values.
        $stmt = $this->connection->prepare('SELECT id, email, name, type, user_code, avatar, password, status, auth_version FROM users WHERE email = :login LIMIT 1');
        $stmt->execute(['login' => $login]);
        $user = $stmt->fetch();
        if ($user !== false) {
            return $this->finishUser($user, $password, $invalid);
        }
        return $this->authenticateAdmin($login, $password, $invalid);
    }

    private function authenticateUser(string $email, string $password, string $invalid): array
    {
        $stmt = $this->connection->prepare('SELECT id, email, name, type, user_code, avatar, password, status, auth_version FROM users WHERE email = :login LIMIT 1');
        $stmt->execute(['login' => $email]);
        $user = $stmt->fetch();
        if ($user === false) throw new ApiException(401, $invalid);
        return $this->finishUser($user, $password, $invalid);
    }

    private function finishUser(array $user, string $password, string $invalid): array
    {
        if (!password_verify($password, $user['password'])) throw new ApiException(401, $invalid);
        if ((int) $user['status'] === 0) throw new ApiException(403, 'Tài khoản chưa được kích hoạt. Vui lòng kiểm tra email.');
        if ((int) $user['status'] === 2) throw new ApiException(403, 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.');
        if ((int) $user['status'] !== 1) throw new ApiException(403, 'Tài khoản không hoạt động.');
        $stmt = $this->connection->prepare('UPDATE users SET last_login = NOW() WHERE id = :id AND status = 1');
        $stmt->execute(['id' => $user['id']]);
        auth_login_user($user);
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
