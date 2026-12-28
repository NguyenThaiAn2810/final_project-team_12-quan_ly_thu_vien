<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../common/reader.php';
require_once __DIR__ . '/../common/mail.php';
require_once __DIR__ . '/../model/reader.php';

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'POST', 'DELETE']);
    require_admin();
    if ($method !== 'GET') {
        auth_require_csrf();
    }

    $model = new ReaderModel(db());

    if ($method === 'GET') {
        if (isset($_GET['id'])) {
            $id = positive_integer($_GET['id'], 'id');
            $reader = $model->find($id);
            if ($reader === null) {
                throw new ApiException(404, 'Không tìm thấy bạn đọc.');
            }
            json_response(true, 'Thông tin bạn đọc.', $reader);
        }
        json_response(true, 'Danh sách bạn đọc.', $model->search($_GET));
    }

    if ($method === 'DELETE') {
        $model->delete(positive_integer($_GET['id'] ?? null, 'id'));
        json_response(true, 'Đã xóa bạn đọc.');
    }

    $action = isset($_GET['action']) && is_string($_GET['action']) ? trim($_GET['action']) : '';

    // No10: Thủ thư sửa bạn đọc (Bước 1 validate & Bước 2 update)
    if ($action === 'update' || ($action === 'validate' && isset($_GET['id']))) {
        $id = positive_integer($_GET['id'] ?? null, 'id');
        if ($model->find($id) === null) {
            throw new ApiException(404, 'Không tìm thấy bạn đọc.');
        }

        $body = read_registration_body();
        $errors = [];
        $input = null;
        try {
            $input = validate_reader_update($body);
        } catch (ApiException $e) {
            $errors = $e->errors;
        }

        $avatar = null;
        try {
            $avatar = validate_registration_avatar();
        } catch (ApiException $e) {
            $errors = array_merge($errors, $e->errors);
        }

        if ($errors !== []) {
            throw new ApiException(422, 'Vui lòng kiểm tra thông tin bạn đọc.', $errors);
        }

        $model->assertUnique($input, $id);

        if ($action === 'validate') {
            json_response(true, 'Thông tin hợp lệ.', [
                'name' => $input['name'],
                'email' => $input['email'],
                'type' => $input['type'],
                'user_code' => $input['user_code'],
                'description' => $input['description'],
                'has_new_password' => $input['password'] !== null,
            ]);
        }

        $updated = $model->update($id, $input, $avatar);
        json_response(true, 'Bạn đã cập nhật thành công người dùng.', $updated);
    }

    // No9: Thủ thư thêm bạn đọc mới (A phụ trách — giữ nguyên hành vi)
    if (in_array($action, ['create', 'validate'], true)) {
        $input = validate_reader(read_registration_body());
        $avatar = validate_registration_avatar();
        if (!$avatar) {
            throw new ApiException(422, 'Hãy chọn avatar.', ['avatar' => 'Hãy chọn avatar.']);
        }
        $model->assertUnique($input);
        if ($action === 'validate') {
            json_response(true, 'Thông tin hợp lệ.');
        }
        $model->create($input, $avatar);
        json_response(true, 'Bạn đã đăng ký thành công người dùng.', null, 201);
    }

    // No8: Khóa / mở khóa / cấp lại mật khẩu
    $input = read_json_body();
    $id = positive_integer($input['id'] ?? null, 'id');
    if ($action === 'lock' || $action === 'unlock') {
        $model->changeStatus($id, $action === 'lock');
        json_response(true, 'Đã cập nhật trạng thái.');
    }
    if ($action === 'reset_password') {
        $email = $model->resetPassword($id);
        json_response(true, "Đã gửi mật khẩu mới tới $email.");
    }

    throw new ApiException(400, 'Thao tác không hợp lệ.');
}
