<?php
declare(strict_types=1);
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/auth.php';

function validate_login(array $input): array
{
    $errors = [];
    foreach (['login', 'password'] as $field) {
        $value = $input[$field] ?? '';
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            $errors[$field] = 'Giá trị phải là chuỗi ký tự hợp lệ.';
            continue;
        }
        if ($field === 'login') $value = trim($value);
        if ($value === '') $errors[$field] = $field === 'login' ? 'Hãy nhập login id' : 'Hãy nhập password';
        elseif (mb_strlen($value, 'UTF-8') < ($field === 'login' ? 4 : 6)) {
            $errors[$field] = $field === 'login' ? 'Hãy nhập login id tối thiểu 4 ký tự' : 'Hãy nhập mật khẩu tối thiểu 6 ký tự';
        }
        $input[$field] = $value;
    }
    if ($errors !== []) throw new ApiException(422, 'Vui lòng kiểm tra thông tin đăng nhập.', $errors);
    return ['login' => $input['login'], 'password' => $input['password']];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    switch ($_GET['action'] ?? '') {
        case 'login':
            require_method(['POST']);
            $input = validate_login(read_json_body());
            $account = (new AuthModel(db()))->authenticate($input['login'], $input['password']);
            json_response(true, 'Đăng nhập thành công.', $account);
        case 'me':
            require_method(['GET']);
            $account = auth_current_admin() ?? auth_current_user();
            if ($account === null) throw new ApiException(401, 'Phiên đăng nhập không còn hợp lệ. Vui lòng đăng nhập.');
            json_response(true, 'Thông tin tài khoản hiện tại.', $account);
        case 'logout':
            require_method(['POST']);
            auth_logout();
            json_response(true, 'Đã đăng xuất.');
        default:
            throw new ApiException(400, 'Thao tác không hợp lệ.');
    }
}
