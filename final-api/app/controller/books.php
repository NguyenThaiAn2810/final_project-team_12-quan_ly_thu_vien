<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/book.php';

function read_book_body(): array
{
    $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($type === 'application/json') return read_json_body();
    if ($type === 'multipart/form-data') return $_POST;
    throw new ApiException(415, 'Vui lòng gửi JSON hoặc multipart/form-data.');
}

function validate_book_input(array $input, BookModel $model, ?int $id = null): array
{
    $errors = [];
    $categoryId = $input['category_id'] ?? '';
    if ((!is_int($categoryId) && !is_string($categoryId)) || (string) $categoryId === '' || filter_var($categoryId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
        $errors['category_id'] = 'Hãy chọn thể loại.';
    } elseif (!$model->categoryExists((int) $categoryId)) {
        $errors['category_id'] = 'Thể loại không tồn tại.';
    }
    $isbn = $input['isbn'] ?? '';
    if (!is_string($isbn)) $errors['isbn'] = 'ISBN phải là chuỗi số.';
    else {
        $isbn = trim($isbn);
        if ($isbn !== '' && !preg_match('/^\d{10}(\d{3})?$/D', $isbn)) $errors['isbn'] = 'ISBN phải gồm 10 hoặc 13 chữ số.';
    }
    foreach (['name' => 250, 'author' => 250] as $field => $max) {
        $value = $input[$field] ?? '';
        if (!is_string($value) || trim($value) === '') $errors[$field] = 'Hãy nhập ' . ($field === 'name' ? 'tên sách' : 'tác giả') . '.';
        elseif (mb_strlen(trim($value), 'UTF-8') > $max) $errors[$field] = 'Không nhập quá ' . $max . ' ký tự.';
        $input[$field] = is_string($value) ? trim($value) : '';
    }
    foreach (['publisher' => 100, 'shelf' => 20] as $field => $max) {
        $value = $input[$field] ?? '';
        if (!is_string($value)) $errors[$field] = 'Giá trị không hợp lệ.';
        elseif (mb_strlen(trim($value), 'UTF-8') > $max) $errors[$field] = 'Không nhập quá ' . $max . ' ký tự.';
        $input[$field] = is_string($value) ? trim($value) : '';
    }
    $year = $input['publish_year'] ?? '';
    if ($year !== '' && ((!is_int($year) && !is_string($year)) || !preg_match('/^\d{4}$/D', (string) $year) || (int) $year < 1000 || (int) $year > (int) date('Y') + 1)) {
        $errors['publish_year'] = 'Năm xuất bản không hợp lệ.';
    }
    $quantity = $input['quantity'] ?? '';
    if ((!is_int($quantity) && !is_string($quantity)) || !preg_match('/^\d+$/D', (string) $quantity)) $errors['quantity'] = 'Số lượng phải là số nguyên không âm.';
    $description = $input['description'] ?? '';
    if (!is_string($description) || mb_strlen($description, 'UTF-8') > 5000) $errors['description'] = 'Mô tả không quá 5000 ký tự.';
    if ($errors !== []) throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu sách.', $errors);

    return [
        'category_id' => (int) $categoryId, 'isbn' => $isbn === '' ? null : $isbn,
        'name' => $input['name'], 'author' => $input['author'],
        'publisher' => $input['publisher'] === '' ? null : $input['publisher'],
        'publish_year' => $year === '' ? null : (int) $year,
        'shelf' => $input['shelf'] === '' ? null : $input['shelf'],
        'quantity' => (int) $quantity, 'cover' => null,
        'description' => is_string($description) && $description !== '' ? $description : null,
    ];
}

function book_cover_directory(): string { return dirname(__DIR__, 2) . '/web/cover'; }

function delete_book_cover(?string $name): void
{
    if ($name === null || basename($name) !== $name || !preg_match('/^[a-zA-Z0-9_-]+\.(jpe?g|png|gif)$/D', $name)) return;
    $path = book_cover_directory() . '/' . $name;
    if (is_file($path)) @unlink($path);
}

function store_book_cover(): ?string
{
    $file = $_FILES['cover'] ?? null;
    if ($file === null || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) return null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
        throw new ApiException(422, 'Ảnh bìa không hợp lệ.', ['cover' => 'Không thể đọc tệp ảnh.']);
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) throw new ApiException(422, 'Ảnh bìa không hợp lệ.', ['cover' => 'Ảnh không vượt quá 5MB.']);
    $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif'];
    $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$extension]) || $allowed[$extension] !== $mime || @getimagesize($file['tmp_name']) === false) {
        throw new ApiException(422, 'Ảnh bìa không hợp lệ.', ['cover' => 'Chỉ hỗ trợ JPG, PNG hoặc GIF.']);
    }
    $dir = book_cover_directory();
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('Không tạo được thư mục ảnh bìa.');
    $name = bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('Không lưu được ảnh bìa.');
    return $name;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'POST', 'PUT', 'DELETE']);
    $admin = auth_current_admin();
    if ($method === 'GET') {
        if ($admin === null) require_user();
    } elseif ($admin === null) {
        require_admin();
    }
    if ($method !== 'GET') auth_require_csrf();
    $id = isset($_GET['id']) ? positive_integer($_GET['id'], 'id') : null;
    $model = new BookModel(db());
    if ($method === 'GET') {
        if ($id !== null) {
            $book = $model->find($id); if ($book === null) throw new ApiException(404, 'Không tìm thấy sách.');
            json_response(true, 'Tải sách thành công.', $book);
        }
        json_response(true, 'Tải danh sách sách thành công.', $model->search($_GET));
    }
    if ($method === 'DELETE') {
        if ($id === null) throw new ApiException(422, 'Thiếu ID sách.', ['id' => 'Vui lòng truyền id.']);
        $model->delete($id); json_response(true, 'Đã xóa sách thành công.');
    }
    if ($method === 'PUT' && $id === null) throw new ApiException(422, 'Thiếu ID sách.', ['id' => 'Vui lòng truyền id.']);
    $data = validate_book_input(read_book_body(), $model, $id);
    $newCover = store_book_cover();
    try {
        if ($newCover !== null) $data['cover'] = $newCover;
        elseif ($id !== null) { $old = $model->find($id); $data['cover'] = $old['cover'] ?? null; }
        try {
            $book = $id === null ? $model->create($data) : $model->update($id, $data);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') throw new ApiException(409, 'ISBN đã tồn tại.', ['isbn' => 'ISBN phải là duy nhất.']);
            throw $exception;
        }
        if ($book === null) throw new ApiException(404, 'Không tìm thấy sách.');
        if ($newCover !== null && $id !== null && isset($old['cover']) && $old['cover'] !== $newCover) delete_book_cover($old['cover']);
        json_response(true, $id === null ? 'Đã thêm sách thành công.' : 'Đã cập nhật sách thành công.', $book, $id === null ? 201 : 200);
    } catch (Throwable $error) {
        if ($newCover !== null) delete_book_cover($newCover);
        throw $error;
    }
}
