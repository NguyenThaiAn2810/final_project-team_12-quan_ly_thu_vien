<?php
declare(strict_types=1);

function read_registration_body(): array
{
    $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($type === 'application/json') return read_json_body();
    if ($type !== 'multipart/form-data') throw new ApiException(415, 'Vui lòng gửi JSON hoặc multipart/form-data.');
    if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 3 * 1024 * 1024) throw new ApiException(413, 'Dữ liệu đăng ký quá lớn.');
    return $_POST;
}

function reader_password_error(string $password): ?string
{
    if (!mb_check_encoding($password, 'UTF-8') || preg_match('/\p{C}/u', $password)) {
        return 'Mật khẩu chứa ký tự không hợp lệ.';
    }
    $length = mb_strlen($password, 'UTF-8');
    if ($length < 8 || $length > 32) return 'Mật khẩu từ 8 đến 32 ký tự.';
    if (!preg_match('/\p{L}/u', $password) || !preg_match('/\p{Nd}/u', $password)) {
        return 'Mật khẩu phải có cả chữ và số.';
    }
    return null;
}

function verify_reader_password(string $password, string $hash): bool
{
    // Các tài khoản bcrypt cũ không thể có mật khẩu vượt 72 byte.
    if (strlen($password) > 72 && password_get_info($hash)['algoName'] === 'bcrypt') return false;
    return password_verify($password, $hash);
}

function validate_registration(array $input): array
{
    $errors = [];
    $values = [];
    foreach (['email', 'name', 'password', 'password_confirmation'] as $field) {
        $value = $input[$field] ?? '';
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            $errors[$field] = 'Giá trị phải là chuỗi ký tự hợp lệ.';
            $values[$field] = '';
            continue;
        }
        $values[$field] = in_array($field, ['name', 'email'], true) ? trim($value) : $value;
    }
    $required = ['email' => 'Hãy nhập email.', 'name' => 'Hãy nhập họ và tên.',
        'password' => 'Hãy nhập mật khẩu.', 'password_confirmation' => 'Hãy nhập lại mật khẩu.'];
    foreach ($required as $field => $message) {
        if (!isset($errors[$field]) && $values[$field] === '') $errors[$field] = $message;
    }
    if (!isset($errors['email']) && mb_strlen($values['email']) > 100) {
        $errors['email'] = 'Không nhập quá 100 ký tự.';
    } elseif (!isset($errors['email']) && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Email không đúng định dạng.';
    }
    if (!isset($errors['name']) && mb_strlen($values['name']) > 100) {
        $errors['name'] = 'Không nhập quá 100 ký tự.';
    } elseif (!isset($errors['name']) && preg_match('/\p{C}/u', $values['name'])) {
        $errors['name'] = 'Họ và tên không hợp lệ.';
    }
    $password = $values['password'];
    if (!isset($errors['password']) && ($problem = reader_password_error($password)) !== null) {
        $errors['password'] = $problem;
    }
    if (!isset($errors['password_confirmation']) && $values['password_confirmation'] !== $password) {
        $errors['password_confirmation'] = 'Mật khẩu nhập lại không khớp.';
    }
    if ($errors) throw new ApiException(422, 'Vui lòng kiểm tra thông tin đăng ký.', $errors);
    return $values;
}

function validate_registration_avatar(): ?array
{
    $file = $_FILES['avatar'] ?? null;
    if ($file === null || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) return null;
    $error = fn(string $message) => new ApiException(422, 'Vui lòng kiểm tra ảnh đại diện.', ['avatar' => $message]);
    if (!is_array($file) || !is_int($file['error'] ?? null)) throw $error('Tệp ảnh không hợp lệ.');
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE || ($file['size'] ?? 0) > 2 * 1024 * 1024) {
        throw $error('Avatar không vượt quá 2MB.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_string($file['name'] ?? null)
        || !is_uploaded_file($file['tmp_name'])) throw $error('Không thể đọc tệp ảnh đã tải lên.');
    $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $image = @getimagesize($file['tmp_name']);
    if (!isset($allowed[$ext]) || $allowed[$ext] !== $mime || $image === false) {
        throw $error('Avatar phải là ảnh jpg, jpeg, png hoặc gif.');
    }
    if ($image[0] > 6000 || $image[1] > 6000) {
        throw $error('Chiều rộng và chiều cao avatar không vượt quá 6000 px.');
    }
    return ['tmp_name' => $file['tmp_name'], 'extension' => $ext];
}

function registration_avatar_directory(): string
{
    return dirname(__DIR__, 2) . '/web/avatar';
}

function delete_registration_avatar(?string $name): void
{
    if ($name === null || basename($name) !== $name || !preg_match('/^[a-zA-Z0-9._-]+\.(jpe?g|png|gif)$/D', $name)) return;
    $path = registration_avatar_directory() . '/' . $name;
    if (is_file($path) && !unlink($path)) error_log('Không xóa được avatar đăng ký cũ.');
}
