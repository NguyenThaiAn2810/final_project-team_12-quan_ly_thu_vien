<?php
declare(strict_types=1);

require_once __DIR__ . '/api.php';

/**
 * Module tải ảnh dùng chung (B phụ trách ở T4 — dùng cho ảnh bìa sách và ảnh đại diện).
 *
 * Theo đặc tả No4_quan_ly_thu_vien.md:
 * - cover  (No6, No7):            jpg, jpeg, png; tối đa 2MB -> lưu final-api/web/cover/
 * - avatar (No9, No10, No14, No16): jpg, jpeg, png, gif; tối đa 2MB -> lưu final-api/web/avatar/
 * Kiểm tra cả phần mở rộng, kiểu MIME thật (finfo) và cấu trúc ảnh (getimagesize).
 */

const UPLOAD_MAX_BYTES = 2 * 1024 * 1024; // 2MB

function upload_rules_for(string $type): array
{
    if ($type === 'cover') {
        return [
            'dir' => dirname(__DIR__, 2) . '/web/cover',
            'extensions' => ['jpg', 'jpeg', 'png'],
            'mimes' => [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
            ],
            'required_error' => 'Hãy chọn ảnh bìa.',
            'size_error' => 'Ảnh bìa phải là jpg, jpeg, png và không quá 2MB.',
            'format_error' => 'Ảnh bìa phải là jpg, jpeg, png và không quá 2MB.',
        ];
    }

    if ($type === 'avatar') {
        return [
            'dir' => dirname(__DIR__, 2) . '/web/avatar',
            'extensions' => ['jpg', 'jpeg', 'png', 'gif'],
            'mimes' => [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
            ],
            'required_error' => 'Hãy chọn avatar.',
            'size_error' => 'Avatar không vượt quá 2MB.',
            'format_error' => 'Avatar phải là ảnh jpg, jpeg, png hoặc gif.',
        ];
    }

    throw new ApiException(400, 'Loại thư mục ảnh không hợp lệ.');
}

function upload_dir_path(string $type): string
{
    return upload_rules_for($type)['dir'];
}

/**
 * Kiểm tra tệp ảnh tải lên KHÔNG di chuyển tệp (dùng cho cả Bước 1 validate và Bước 2 lưu).
 * Trả về mảng thông tin tệp hợp lệ, hoặc null nếu không chọn tệp (khi $required = false).
 */
function validate_uploaded_image(
    ?array $file,
    string $type,
    string $fieldName = 'cover',
    bool $required = false
): ?array {
    $rules = upload_rules_for($type);

    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            throw new ApiException(422, $rules['required_error'], [$fieldName => $rules['required_error']]);
        }
        return null;
    }

    $errorCode = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
        throw new ApiException(422, $rules['size_error'], [$fieldName => $rules['size_error']]);
    }
    if ($errorCode !== UPLOAD_ERR_OK) {
        throw new ApiException(422, $rules['format_error'], [$fieldName => $rules['format_error']]);
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > UPLOAD_MAX_BYTES) {
        throw new ApiException(422, $rules['size_error'], [$fieldName => $rules['size_error']]);
    }

    $originalName = (string) ($file['name'] ?? '');
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, $rules['extensions'], true)) {
        throw new ApiException(422, $rules['format_error'], [$fieldName => $rules['format_error']]);
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        throw new ApiException(422, $rules['format_error'], [$fieldName => $rules['format_error']]);
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpPath);
    if (!is_string($mime) || !isset($rules['mimes'][$mime]) || @getimagesize($tmpPath) === false) {
        throw new ApiException(422, $rules['format_error'], [$fieldName => $rules['format_error']]);
    }

    return [
        'tmp_name' => $tmpPath,
        'extension' => $rules['mimes'][$mime],
        'mime' => $mime,
        'size' => $size,
        'original_name' => basename($originalName),
    ];
}

/**
 * Kiểm tra và lưu tệp ảnh vào thư mục đích với tên tệp duy nhất.
 * DB chỉ lưu tên tệp trả về (không lưu đường dẫn tuyệt đối).
 */
function store_uploaded_image(
    ?array $file,
    string $type,
    string $fieldName = 'cover',
    bool $required = false
): ?string {
    $validated = validate_uploaded_image($file, $type, $fieldName, $required);
    if ($validated === null) {
        return null;
    }

    $targetDir = upload_dir_path($type);
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        throw new RuntimeException('Không thể tạo thư mục lưu ảnh.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $validated['extension'];
    $destination = $targetDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($validated['tmp_name'], $destination)) {
        throw new RuntimeException('Không thể lưu tệp ảnh lên máy chủ.');
    }

    return $filename;
}

/**
 * Xóa an toàn tệp ảnh cũ trong thư mục avatar / cover.
 */
function delete_uploaded_image(string $type, ?string $filename): void
{
    if ($filename === null || trim($filename) === '') {
        return;
    }

    $safeName = basename($filename);
    if ($safeName !== $filename || !preg_match('/^[a-zA-Z0-9._-]+\.(jpe?g|png|gif)$/i', $safeName)) {
        return;
    }

    $path = upload_dir_path($type) . DIRECTORY_SEPARATOR . $safeName;
    if (is_file($path)) {
        @unlink($path);
    }
}
