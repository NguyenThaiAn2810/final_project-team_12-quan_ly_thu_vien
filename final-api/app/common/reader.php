<?php
declare(strict_types=1);
require_once __DIR__ . '/registration.php';

// Dùng chung cho No9 của A; B có thể tái sử dụng cho No10.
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

function store_reader_avatar(?array $avatar): ?string
{
    if (!$avatar) return null;
    $dir = registration_avatar_directory();
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('Không tạo được thư mục ảnh.');
    $name = bin2hex(random_bytes(16)) . '.' . $avatar['extension'];
    if (!move_uploaded_file($avatar['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('Không lưu được ảnh.');
    return $name;
}
