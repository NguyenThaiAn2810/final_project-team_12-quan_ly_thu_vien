<?php
declare(strict_types=1);
require_once __DIR__ . '/registration.php';

function read_reader_form(bool $editing): array
{
    $body = read_registration_body();
    $errors = [];
    try {
        $input = $editing ? validate_reader_update($body) : validate_reader($body);
    } catch (ApiException $error) {
        $errors = $error->errors;
    }
    try {
        $avatar = validate_registration_avatar();
        if (!$editing && !$avatar) $errors['avatar'] = 'Hãy chọn avatar.';
    } catch (ApiException $error) {
        $errors += $error->errors;
    }
    if ($errors) {
        throw new ApiException(422, 'Vui lòng kiểm tra thông tin bạn đọc.', $errors);
    }
    return [$input, $avatar];
}

// Dùng chung cho No9 của A; B tái sử dụng cùng quy tắc kiểm tra cho No10.
function validate_reader(array $input): array
{
    return validate_reader_fields($input, true);
}

/**
 * Validate cho màn hình No10 (Thủ thư sửa thông tin bạn đọc) — đồng bộ quy tắc No9 và đặc tả No4.
 * Mật khẩu mới không bắt buộc (bỏ trống = giữ nguyên mật khẩu cũ; không dùng giá trị thay thế).
 * Nếu có nhập mật khẩu mới: 8–32 ký tự, có cả chữ và số.
 */
function validate_reader_update(array $input): array
{
    return validate_reader_fields($input, false);
}

function validate_reader_fields(array $input, bool $creating): array
{
    $errors = [];

    $rawName = $input['name'] ?? '';
    $name = is_string($rawName) ? trim($rawName) : '';
    if (!is_string($rawName) || !mb_check_encoding($rawName, 'UTF-8')) {
        $errors['name'] = 'Giá trị phải là chuỗi ký tự hợp lệ.';
    } elseif ($name === '') {
        $errors['name'] = 'Hãy nhập họ và tên.';
    } elseif (mb_strlen($name, 'UTF-8') > 100) {
        $errors['name'] = 'Không nhập quá 100 ký tự.';
    } elseif (preg_match('/\p{C}/u', $name)) {
        $errors['name'] = 'Họ và tên không hợp lệ.';
    }

    $rawEmail = $input['email'] ?? '';
    $email = is_string($rawEmail) ? trim($rawEmail) : '';
    if (!is_string($rawEmail) || !mb_check_encoding($rawEmail, 'UTF-8')) {
        $errors['email'] = 'Giá trị phải là chuỗi ký tự hợp lệ.';
    } elseif ($email === '') {
        $errors['email'] = 'Hãy nhập email.';
    } elseif (mb_strlen($email, 'UTF-8') > 100) {
        $errors['email'] = 'Không nhập quá 100 ký tự.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Email không đúng định dạng.';
    }

    $rawPassword = $input['password'] ?? '';
    $newPassword = null;
    if (!is_string($rawPassword) || !mb_check_encoding($rawPassword, 'UTF-8')) {
        $errors['password'] = 'Giá trị phải là chuỗi ký tự hợp lệ.';
    } elseif ($creating && $rawPassword === '') {
        $errors['password'] = 'Hãy nhập mật khẩu ban đầu.';
    } elseif ($rawPassword !== '') {
        $problem = reader_password_error($rawPassword);
        if ($problem !== null) $errors['password'] = $problem;
        else $newPassword = $rawPassword;
    }

    $type = $input['type'] ?? '';
    if (!in_array($type, [1, 2, '1', '2'], true)) {
        $errors['type'] = 'Hãy chọn phân loại.';
    }

    $rawCode = $input['user_code'] ?? '';
    $code = is_string($rawCode) ? trim($rawCode) : '';
    if (!is_string($rawCode) || $code === '') {
        $errors['user_code'] = 'Hãy nhập ID.';
    } elseif (!preg_match('/^[a-zA-Z0-9]{1,10}$/D', $code)) {
        $errors['user_code'] = 'Chỉ nhập không quá 10 ký tự chữ hoặc số tiếng Anh.';
    }

    $rawDesc = $input['description'] ?? '';
    $description = is_string($rawDesc) ? trim($rawDesc) : '';
    if (!is_string($rawDesc) || !mb_check_encoding($rawDesc, 'UTF-8') || $description === '') {
        $errors['description'] = 'Hãy nhập mô tả chi tiết.';
    } elseif (mb_strlen($description, 'UTF-8') > 1000) {
        $errors['description'] = 'Không nhập quá 1000 ký tự.';
    }

    if ($errors !== []) {
        throw new ApiException(422, 'Vui lòng kiểm tra thông tin bạn đọc.', $errors);
    }

    return [
        'name' => $name,
        'email' => $email,
        'type' => (int) $type,
        'user_code' => $code,
        'description' => $description,
        'password' => $newPassword,
    ];
}

function store_reader_avatar(?array $avatar): ?string
{
    if (!$avatar) return null;
    $dir = registration_avatar_directory();
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('Không tạo được thư mục ảnh.');
    $name = bin2hex(random_bytes(16)) . '.' . $avatar['extension'];
    if (!move_uploaded_file($avatar['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('Không lưu được ảnh.');
    return $name;
}
