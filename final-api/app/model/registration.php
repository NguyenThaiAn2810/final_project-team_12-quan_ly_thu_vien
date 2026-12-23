<?php
declare(strict_types=1);

class RegistrationModel
{
    public function __construct(private PDO $connection) {}

    public function assertEmailAvailable(string $email): void
    {
        $stmt = $this->connection->prepare('SELECT id FROM users WHERE email = :email AND NOT (status = 0 AND created < NOW() - INTERVAL 1 DAY) LIMIT 1');
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) throw new ApiException(422, 'Vui lòng kiểm tra thông tin đăng ký.', ['email' => 'Email đã được đăng ký.']);
    }

    public function register(array $input, ?array $avatar): void
    {
        $newAvatar = null;
        $oldAvatar = null;
        // Hash trước transaction để tránh giữ lock trong lúc tính hash.
        $hash = password_hash($input['password'], PASSWORD_DEFAULT);
        $token = bin2hex(random_bytes(32));
        $this->connection->beginTransaction();
        try {
            $this->assertEmailAvailable($input['email']);
            $stmt = $this->connection->prepare('SELECT id, avatar FROM users WHERE email = :email AND status = 0 AND created < NOW() - INTERVAL 1 DAY FOR UPDATE');
            $stmt->execute(['email' => $input['email']]);
            $old = $stmt->fetch();
            if ($old) {
                $oldAvatar = $old['avatar'];
                $stmt = $this->connection->prepare('DELETE FROM users WHERE id = :id AND status = 0');
                $stmt->execute(['id' => $old['id']]);
            }
            if ($avatar) {
                $dir = registration_avatar_directory();
                if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('Không tạo được thư mục avatar.');
                $newAvatar = bin2hex(random_bytes(16)) . '.' . $avatar['extension'];
                if (!move_uploaded_file($avatar['tmp_name'], $dir . '/' . $newAvatar)) throw new RuntimeException('Không lưu được avatar.');
            }
            $stmt = $this->connection->prepare('INSERT INTO users (email, name, password, avatar, status, type, user_code, activation_token, token_expired) VALUES (:email, :name, :password, :avatar, 0, 1, NULL, :token, DATE_ADD(NOW(), INTERVAL 24 HOUR))');
            $stmt->execute(['email' => $input['email'], 'name' => $input['name'], 'password' => $hash, 'avatar' => $newAvatar, 'token' => $token]);
            try {
                send_activation_email($input['email'], $input['name'], $token);
            } catch (Throwable $error) {
                // Không log token, nội dung email, thông tin SMTP hoặc mật khẩu.
                error_log('Không gửi được email kích hoạt: ' . get_class($error));
                throw new ApiException(503, 'Không gửi được email kích hoạt, vui lòng thử lại sau.');
            }
            $this->connection->commit();
        } catch (Throwable $error) {
            if ($this->connection->inTransaction()) $this->connection->rollBack();
            delete_registration_avatar($newAvatar);
            if ($error instanceof PDOException && $error->getCode() === '23000') {
                throw new ApiException(422, 'Không thể đăng ký email này.', ['email' => 'Email đã được đăng ký hoặc không thể đăng ký lại.']);
            }
            throw $error;
        }
        delete_registration_avatar($oldAvatar);
    }

    public function activate(string $token): void
    {
        $this->connection->beginTransaction();
        try {
            $stmt = $this->connection->prepare('SELECT id, (token_expired >= NOW()) AS valid FROM users WHERE activation_token = :token AND status = 0 FOR UPDATE');
            $stmt->execute(['token' => $token]);
            $row = $stmt->fetch();
            if (!$row) throw new ApiException(400, 'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.');
            // MySQL may return a computed boolean as the string "0"; cast
            // numerically so an expired token can never be accepted.
            if ((int) $row['valid'] !== 1) throw new ApiException(410, 'Liên kết kích hoạt đã hết hạn. Vui lòng đăng ký lại.');
            $stmt = $this->connection->prepare('UPDATE users SET status = 1, activation_token = NULL, token_expired = NULL WHERE id = :id AND status = 0');
            $stmt->execute(['id' => $row['id']]);
            $this->connection->commit();
        } catch (Throwable $error) {
            if ($this->connection->inTransaction()) $this->connection->rollBack();
            throw $error;
        }
    }
}
