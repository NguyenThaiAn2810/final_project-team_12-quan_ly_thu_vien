<?php
declare(strict_types=1);
require_once __DIR__ . '/registration.php';

// Dùng chung cho No9 của A; B tái sử dụng cùng quy tắc kiểm tra cho No10.
function validate_reader(array $input): array
{
    $input['password_confirmation'] = $input['password'] ?? '';
    $values = validate_registration($input);
    $errors = [];
    $type = $input['type'] ?? '';
    if (!in_array($type, [1, 2, '1', '2'], true)) $errors['type'] = 'Hãy chọn phân loại.';
    $code = $input['user_code'] ?? '';
    if (!is_string($code) || !preg_match('/^[a-zA-Z0-9]{1,10}$/D', $code)) $errors['user_code'] = 'Mã phải gồm 1–10 ký tự chữ hoặc số tiếng Anh.';
    $description = $input['description'] ?? '';
    if (!is_string($description) || !mb_check_encoding($description, 'UTF-8') || trim($description) === '' || mb_strlen($description) > 1000) {
        $errors['description'] = 'Hãy nhập mô tả chi tiết, tối đa 1000 ký tự.';
    }
    if ($errors) throw new ApiException(422, 'Vui lòng kiểm tra thông tin bạn đọc.', $errors);
    return $values + ['type' => (int)$type, 'user_code' => $code, 'description' => trim($description)];
}

/**
 * Validate cho màn hình No10 (Thủ thư sửa thông tin bạn đọc) — đồng bộ quy tắc No9 và đặc tả No4.
 * Mật khẩu mới không bắt buộc (bỏ trống = giữ nguyên mật khẩu cũ; không dùng giá trị thay thế).
 * Nếu có nhập mật khẩu mới: 8–32 ký tự, tối đa 72 byte, không chứa ký tự điều khiển, có cả chữ và số.
 */
function validate_reader_update(array $input): array
{
    $errors = [];

    $rawName = $input['name'] ?? '';
    $name = is_string($rawName) ? trim($rawName) : '';
    if (!is_string($rawName) || !mb_check_encoding($rawName, 'UTF-8')) {
        $errors['name'] = 'Giá trị phải là chuỗi ký tự hợp lệ.';
    } elseif ($name === '') {
        $errors['name'] = 'Hãy nhập họ và tên.';
    } elseif (mb_strlen($name, 'UTF-8') > 100 || preg_match('/\p{C}/u', $name)) {
        $errors['name'] = 'Họ và tên không quá 100 ký tự và không chứa ký tự điều khiển.';
    }

    $rawEmail = $input['email'] ?? '';
    $email = is_string($rawEmail) ? trim($rawEmail) : '';
    if (!is_string($rawEmail) || !mb_check_encoding($rawEmail, 'UTF-8')) {
        $errors['email'] = 'Giá trị phải là chuỗi ký tự hợp lệ.';
    } elseif ($email === '') {
        $errors['email'] = 'Hãy nhập email.';
    } elseif (mb_strlen($email, 'UTF-8') > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Email phải đúng định dạng và không quá 100 ký tự.';
    }

    $rawPassword = $input['password'] ?? '';
    $newPassword = null;
    if (!is_string($rawPassword) || !mb_check_encoding($rawPassword, 'UTF-8')) {
        $errors['password'] = 'Giá trị phải là chuỗi ký tự hợp lệ.';
    } elseif ($rawPassword !== '') {
        if (mb_strlen($rawPassword, 'UTF-8') < 8 || mb_strlen($rawPassword, 'UTF-8') > 32
            || strlen($rawPassword) > 72 || preg_match('/\p{C}/u', $rawPassword)) {
            $errors['password'] = 'Mật khẩu từ 8 đến 32 ký tự, tối đa 72 byte và không chứa ký tự điều khiển.';
        } elseif (!preg_match('/\p{L}/u', $rawPassword) || !preg_match('/\p{Nd}/u', $rawPassword)) {
            $errors['password'] = 'Mật khẩu phải có cả chữ và số.';
        } else {
            $newPassword = $rawPassword;
        }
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
