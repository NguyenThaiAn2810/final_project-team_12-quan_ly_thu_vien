<?php
declare(strict_types=1);
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/auth.php';
require_once __DIR__ . '/../common/registration.php';
require_once __DIR__ . '/../common/mail.php';
require_once __DIR__ . '/../model/registration.php';

function validate_login(array $input): array
{
    $errors = [];
    $accountType = $input['account_type'] ?? null;
    if ($accountType === 'auto' || $accountType === '') $accountType = null;
    if ($accountType !== null && !is_string($accountType)) {
        $errors['account_type'] = 'Loại tài khoản không hợp lệ.';
    } elseif ($accountType !== null && !in_array($accountType, ['admin', 'user'], true)) {
        $errors['account_type'] = 'Chọn admin hoặc user.';
    }

    // Support both the explicit contract (login_id/email) and the original
    // auto-detected `login` field used by older clients.
    $field = $accountType === 'admin' ? 'login_id' : ($accountType === 'user' ? 'email' : null);
    if ($field === null && array_key_exists('login_id', $input)) $field = 'login_id';
    if ($field === null && array_key_exists('email', $input)) $field = 'email';
    if ($field === null) $field = 'login';
    if ($accountType === null && $field === 'login_id') $accountType = 'admin';
    if ($accountType === null && $field === 'email') $accountType = 'user';
    $value = $input[$field] ?? ($input['login'] ?? '');
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        $errors[$field] = 'Giá trị phải là chuỗi ký tự hợp lệ.';
    } else {
        $value = trim($value);
        if ($value === '') {
            $errors[$field] = 'Hãy nhập login id';
        } elseif (mb_strlen($value, 'UTF-8') < 4) {
            $errors[$field] = 'Hãy nhập login id tối thiểu 4 ký tự';
        } elseif ($field === 'email' && (!filter_var($value, FILTER_VALIDATE_EMAIL) || mb_strlen($value, 'UTF-8') > 100)) {
            $errors[$field] = 'Hãy nhập email đúng định dạng, tối đa 100 ký tự.';
        }
    }

    $password = $input['password'] ?? '';
    if (!is_string($password) || !mb_check_encoding($password, 'UTF-8')) {
        $errors['password'] = 'Giá trị phải là chuỗi ký tự hợp lệ.';
    } elseif ($password === '') {
        $errors['password'] = 'Hãy nhập password';
    } elseif (mb_strlen($password, 'UTF-8') < 6) {
        $errors['password'] = 'Hãy nhập mật khẩu tối thiểu 6 ký tự';
    }
    if ($errors !== []) throw new ApiException(422, 'Vui lòng kiểm tra thông tin đăng nhập.', $errors);
    return ['login' => $value, 'password' => $password, 'account_type' => $accountType];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') auth_require_csrf();
    switch ($_GET['action'] ?? '') {
        case 'csrf':
            require_method(['GET']);
            json_response(true, 'Phiên xác nhận.', ['csrf_token' => auth_csrf_token()]);
        case 'forgot_password':
            require_method(['POST']);
            require_once __DIR__ . '/../model/reader.php';
            $input = read_json_body();
            $email = $input['email'] ?? '';
            if (!is_string($email) || trim($email) === '') {
                throw new ApiException(422, 'Vui lòng kiểm tra email.', ['email' => 'Hãy nhập email.']);
            }
            $email = trim($email);
            if (mb_strlen($email, 'UTF-8') > 100) {
                throw new ApiException(422, 'Vui lòng kiểm tra email.', ['email' => 'Không nhập quá 100 ký tự.']);
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new ApiException(422, 'Vui lòng kiểm tra email.', ['email' => 'Email không đúng định dạng.']);
            }
            $attempts = array_values(array_filter($_SESSION['forgot_attempts'] ?? [], fn($time) => $time > time() - 600));
            if (count($attempts) >= 5) throw new ApiException(429, 'Vui lòng thử lại sau.');
            $attempts[] = time(); $_SESSION['forgot_attempts'] = $attempts;
            (new ReaderModel(db()))->requestPasswordReset($email);
            json_response(true, 'Đã ghi nhận yêu cầu. Nếu email đã đăng ký, mật khẩu mới sẽ được gửi tới email sau khi quản trị viên xác nhận.');
        case 'register_validate':
        case 'register':
            require_method(['POST']);
            $input = validate_registration(read_registration_body());
            $avatar = validate_registration_avatar();
            $model = new RegistrationModel(db());
            $model->assertEmailAvailable($input['email']);
            if ($_GET['action'] === 'register_validate') json_response(true, 'Thông tin đăng ký hợp lệ.');
            auth_start_session();
            $attempts = $_SESSION['registration_attempts'] ?? [];
            $attempts = array_values(array_filter($attempts, fn($time) => is_int($time) && $time > time() - 600));
            if (count($attempts) >= 5) throw new ApiException(429, 'Bạn đã đăng ký nhiều lần. Vui lòng thử lại sau 10 phút.');
            $attempts[] = time();
            $_SESSION['registration_attempts'] = $attempts;
            $model->register($input, $avatar);
            json_response(true, 'Đăng ký thành công. Vui lòng kiểm tra email để kích hoạt tài khoản trong vòng 24 giờ.', ['email' => $input['email']], 201);
        case 'activate':
            require_method(['POST']);
            $input = read_json_body();
            $token = $input['token'] ?? '';
            if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
                throw new ApiException(400, 'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.');
            }
            (new RegistrationModel(db()))->activate($token);
            json_response(true, 'Kích hoạt tài khoản thành công. Bạn có thể đăng nhập.');
        case 'login':
            require_method(['POST']);
            $input = validate_login(read_json_body());
            $account = (new AuthModel(db()))->authenticate($input['login'], $input['password'], $input['account_type']);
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
