<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../common/upload.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/book.php';

function read_book_body(): array
{
    $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($type === 'application/json') {
        return read_json_body();
    }
    if ($type === 'multipart/form-data') {
        return $_POST;
    }
    throw new ApiException(415, 'Vui lòng gửi JSON hoặc multipart/form-data.');
}

function delete_book_cover(?string $name): void
{
    delete_uploaded_image('cover', $name);
}

/**
 * Kiểm tra đầy đủ 10 trường sách theo đúng đặc tả No6 (Thêm sách) và No7 (Sửa sách).
 * $borrowedCount được truyền vào khi sửa (No7) để chặn giảm số lượng nhỏ hơn số đang mượn.
 */
function validate_book_input(
    array $input,
    BookModel $model,
    ?int $excludeId = null,
    ?int $borrowedCount = null,
    ?array $coverFile = null
): array {
    $errors = [];
    $duplicateErrors = [];

    // 1. Thể loại: bắt buộc, tồn tại trong bảng categories
    $rawCategoryId = $input['category_id'] ?? '';
    $categoryId = null;
    if (is_int($rawCategoryId)) {
        $categoryId = $rawCategoryId;
    } elseif (is_string($rawCategoryId)) {
        $trimmedCat = trim($rawCategoryId);
        if ($trimmedCat === '') {
            $errors['category_id'] = 'Hãy chọn thể loại.';
        } elseif (filter_var($trimmedCat, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            $errors['category_id'] = 'Thể loại không hợp lệ.';
        } else {
            $categoryId = (int) $trimmedCat;
        }
    } else {
        $errors['category_id'] = 'Thể loại không hợp lệ.';
    }

    if (!isset($errors['category_id'])) {
        if ($categoryId === null || $categoryId < 1 || !$model->categoryExists($categoryId)) {
            $errors['category_id'] = 'Thể loại không hợp lệ.';
        }
    }

    // 2. ISBN: không bắt buộc; cho phép nhập dấu gạch ngang (-), bỏ dấu (-) rồi kiểm tra 10 hoặc 13 chữ số, không trùng
    $rawIsbn = $input['isbn'] ?? '';
    $cleanIsbn = null;
    if ($rawIsbn !== null && $rawIsbn !== '') {
        if (!is_string($rawIsbn)) {
            $errors['isbn'] = 'ISBN phải gồm 10 hoặc 13 chữ số.';
        } else {
            $trimmedIsbn = trim($rawIsbn);
            if ($trimmedIsbn !== '') {
                $strippedIsbn = str_replace('-', '', $trimmedIsbn);
                if (!preg_match('/^\d{10}(\d{3})?$/D', $strippedIsbn)) {
                    $errors['isbn'] = 'ISBN phải gồm 10 hoặc 13 chữ số.';
                } elseif ($model->existsByIsbn($strippedIsbn, $excludeId)) {
                    $duplicateErrors['isbn'] = 'ISBN đã tồn tại.';
                } else {
                    $cleanIsbn = $strippedIsbn;
                }
            }
        }
    }

    // 3. Tên sách: bắt buộc, tối đa 250 ký tự
    $rawName = $input['name'] ?? '';
    $name = is_string($rawName) ? trim($rawName) : '';
    if (!is_string($rawName) || $name === '') {
        $errors['name'] = 'Hãy nhập tên sách.';
    } elseif (mb_strlen($name, 'UTF-8') > 250) {
        $errors['name'] = 'Không nhập quá 250 ký tự.';
    }

    // 4. Tác giả: bắt buộc, tối đa 250 ký tự
    $rawAuthor = $input['author'] ?? '';
    $author = is_string($rawAuthor) ? trim($rawAuthor) : '';
    if (!is_string($rawAuthor) || $author === '') {
        $errors['author'] = 'Hãy nhập tác giả.';
    } elseif (mb_strlen($author, 'UTF-8') > 250) {
        $errors['author'] = 'Không nhập quá 250 ký tự.';
    }

    // 5. Nhà xuất bản: không bắt buộc, tối đa 100 ký tự
    $rawPublisher = $input['publisher'] ?? '';
    $publisher = null;
    if ($rawPublisher !== null && $rawPublisher !== '') {
        if (!is_string($rawPublisher)) {
            $errors['publisher'] = 'Không nhập quá 100 ký tự.';
        } else {
            $trimmedPub = trim($rawPublisher);
            if ($trimmedPub !== '') {
                if (mb_strlen($trimmedPub, 'UTF-8') > 100) {
                    $errors['publisher'] = 'Không nhập quá 100 ký tự.';
                } else {
                    $publisher = $trimmedPub;
                }
            }
        }
    }

    // 6. Năm xuất bản: không bắt buộc, số nguyên từ 1900 đến năm hiện tại
    $rawYear = $input['publish_year'] ?? '';
    $publishYear = null;
    $currentYear = (int) date('Y');
    if ($rawYear !== null && $rawYear !== '') {
        if (is_int($rawYear)) {
            $publishYear = $rawYear;
        } elseif (is_string($rawYear)) {
            $trimmedYear = trim($rawYear);
            if ($trimmedYear !== '') {
                if (!preg_match('/^\d{4}$/D', $trimmedYear)) {
                    $errors['publish_year'] = 'Năm xuất bản không hợp lệ.';
                } else {
                    $publishYear = (int) $trimmedYear;
                }
            }
        } else {
            $errors['publish_year'] = 'Năm xuất bản không hợp lệ.';
        }

        if (!isset($errors['publish_year']) && $publishYear !== null && ($publishYear < 1900 || $publishYear > $currentYear)) {
            $errors['publish_year'] = 'Năm xuất bản không hợp lệ.';
        }
    }

    // 7. Vị trí kệ: không bắt buộc, tối đa 20 ký tự
    $rawShelf = $input['shelf'] ?? '';
    $shelf = null;
    if ($rawShelf !== null && $rawShelf !== '') {
        if (!is_string($rawShelf)) {
            $errors['shelf'] = 'Không nhập quá 20 ký tự.';
        } else {
            $trimmedShelf = trim($rawShelf);
            if ($trimmedShelf !== '') {
                if (mb_strlen($trimmedShelf, 'UTF-8') > 20) {
                    $errors['shelf'] = 'Không nhập quá 20 ký tự.';
                } else {
                    $shelf = $trimmedShelf;
                }
            }
        }
    }

    // 8. Số lượng: bắt buộc, số nguyên 1–999; khi sửa phải >= số cuốn đang được mượn
    $rawQuantity = $input['quantity'] ?? '';
    $quantity = null;
    if (is_int($rawQuantity)) {
        $quantity = $rawQuantity;
    } elseif (is_string($rawQuantity)) {
        $trimmedQty = trim($rawQuantity);
        if ($trimmedQty === '') {
            $errors['quantity'] = 'Hãy nhập số lượng.';
        } elseif (!preg_match('/^\d+$/D', $trimmedQty)) {
            $errors['quantity'] = 'Số lượng phải là số nguyên từ 1 đến 999.';
        } else {
            $quantity = (int) $trimmedQty;
        }
    } else {
        $errors['quantity'] = 'Số lượng phải là số nguyên từ 1 đến 999.';
    }

    if (!isset($errors['quantity'])) {
        if ($quantity === null || $quantity < 1 || $quantity > 999) {
            $errors['quantity'] = 'Số lượng phải là số nguyên từ 1 đến 999.';
        } elseif ($borrowedCount !== null && $quantity < $borrowedCount) {
            $errors['quantity'] = sprintf(
                'Đang có %d cuốn được mượn, số lượng không được nhỏ hơn %d.',
                $borrowedCount,
                $borrowedCount
            );
        }
    }

    // 9. Ảnh bìa: không bắt buộc; jpg, jpeg, png; tối đa 2MB (dùng chung upload.php)
    if ($coverFile !== null) {
        try {
            validate_uploaded_image($coverFile, 'cover', 'cover', false);
        } catch (ApiException $coverEx) {
            $errors['cover'] = $coverEx->errors['cover'] ?? $coverEx->getMessage();
        }
    }

    // 10. Mô tả: không bắt buộc, tối đa 2000 ký tự
    $rawDescription = $input['description'] ?? '';
    $description = null;
    if ($rawDescription !== null && $rawDescription !== '') {
        if (!is_string($rawDescription)) {
            $errors['description'] = 'Không nhập quá 2000 ký tự.';
        } else {
            $trimmedDesc = trim($rawDescription);
            if ($trimmedDesc !== '') {
                if (mb_strlen($trimmedDesc, 'UTF-8') > 2000) {
                    $errors['description'] = 'Không nhập quá 2000 ký tự.';
                } else {
                    $description = $trimmedDesc;
                }
            }
        }
    }

    if ($errors !== []) {
        throw new ApiException(422, 'Vui lòng kiểm tra lại thông tin đã nhập.', array_merge($duplicateErrors, $errors));
    }
    if ($duplicateErrors !== []) {
        throw new ApiException(409, 'ISBN đã tồn tại.', $duplicateErrors);
    }

    return [
        'category_id' => (int) $categoryId,
        'isbn' => $cleanIsbn,
        'name' => $name,
        'author' => $author,
        'publisher' => $publisher,
        'publish_year' => $publishYear,
        'shelf' => $shelf,
        'quantity' => (int) $quantity,
        'cover' => null,
        'description' => $description,
    ];
}

function handle_book_save(BookModel $model, ?int $id, array $body, ?array $coverFile): void
{
    $existing = null;
    $borrowedCount = null;
    if ($id !== null) {
        $existing = $model->find($id);
        if ($existing === null) {
            throw new ApiException(404, 'Không tìm thấy sách.');
        }
        $borrowedCount = (int) $existing['borrowed_count'];
    }

    $data = validate_book_input($body, $model, $id, $borrowedCount, $coverFile);
    $newCover = store_uploaded_image($coverFile, 'cover', 'cover', false);

    try {
        if ($newCover !== null) {
            $data['cover'] = $newCover;
        } elseif ($existing !== null) {
            $data['cover'] = $existing['cover'] ?? null;
        }

        try {
            $saved = $id === null ? $model->create($data) : $model->update($id, $data);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                throw new ApiException(409, 'ISBN đã tồn tại.', ['isbn' => 'ISBN đã tồn tại.']);
            }
            throw $exception;
        }

        if ($saved === null) {
            throw new ApiException(404, 'Không tìm thấy sách.');
        }

        if ($newCover !== null && $existing !== null && !empty($existing['cover']) && $existing['cover'] !== $newCover) {
            delete_uploaded_image('cover', (string) $existing['cover']);
        }

        $message = $id === null
            ? 'Bạn đã đăng ký thành công sách.'
            : 'Bạn đã cập nhật thành công sách.';
        json_response(true, $message, $saved, $id === null ? 201 : 200);
    } catch (Throwable $error) {
        if ($newCover !== null) {
            delete_uploaded_image('cover', $newCover);
        }
        throw $error;
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'POST', 'PUT', 'DELETE']);
    require_admin();
    if ($method !== 'GET') {
        auth_require_csrf();
    }

    $id = isset($_GET['id']) ? positive_integer($_GET['id'], 'id') : null;
    $action = isset($_GET['action']) && is_string($_GET['action']) ? trim($_GET['action']) : '';
    $model = new BookModel(db());

    if ($method === 'GET') {
        if ($id !== null) {
            $book = $model->find($id);
            if ($book === null) {
                throw new ApiException(404, 'Không tìm thấy sách.');
            }
            json_response(true, 'Tải sách thành công.', $book);
        }
        json_response(true, 'Tải danh sách sách thành công.', $model->search($_GET));
    }

    if ($method === 'DELETE') {
        if ($id === null) {
            throw new ApiException(422, 'Thiếu ID sách.', ['id' => 'Vui lòng truyền id.']);
        }
        $model->delete($id);
        json_response(true, 'Đã xóa sách thành công.');
    }

    if ($method === 'PUT') {
        if ($id === null) {
            throw new ApiException(422, 'Thiếu ID sách.', ['id' => 'Vui lòng truyền id.']);
        }
        handle_book_save($model, $id, read_book_body(), $_FILES['cover'] ?? null);
    }

    // POST: hỗ trợ tạo mới (No6), validate Bước 1 (No6/No7), và cập nhật kèm multipart FormData (No7)
    if ($id !== null && !in_array($action, ['validate', 'update'], true)) {
        throw new ApiException(400, 'Tạo mới sách không nhận tham số id trên URL.');
    }
    if ($action === 'update' && $id === null) {
        throw new ApiException(422, 'Thiếu ID sách cần sửa.', ['id' => 'Vui lòng truyền id.']);
    }

    $body = read_book_body();
    $coverFile = $_FILES['cover'] ?? null;

    if ($action === 'validate') {
        $borrowedCount = null;
        if ($id !== null) {
            $existing = $model->find($id);
            if ($existing === null) {
                throw new ApiException(404, 'Không tìm thấy sách.');
            }
            $borrowedCount = (int) $existing['borrowed_count'];
        }
        $validated = validate_book_input($body, $model, $id, $borrowedCount, $coverFile);
        json_response(true, 'Dữ liệu hợp lệ.', $validated);
    }

    if ($action === 'update') {
        handle_book_save($model, $id, $body, $coverFile);
    }

    handle_book_save($model, null, $body, $coverFile);
}
