<?php
declare(strict_types=1);
require_once __DIR__.'/../common/auth.php';
require_once __DIR__.'/common.php';
function validate_profile_password(array $input): array
{
    $current = $input['current_password'] ?? '';
    $password = $input['password'] ?? '';
    $confirmation = $input['password_confirmation'] ?? '';
    $errors = [];

    if (!is_string($current) || $current === '') {
        $errors['current_password'] = 'Hãy nhập mật khẩu hiện tại.';
    }
    if (!is_string($password) || $password === '') {
        $errors['password'] = 'Hãy nhập mật khẩu mới.';
    } elseif (!mb_check_encoding($password, 'UTF-8')
        || mb_strlen($password, 'UTF-8') < 8
        || mb_strlen($password, 'UTF-8') > 32
        || strlen($password) > 72
        || preg_match('/\p{C}/u', $password)) {
        $errors['password'] = 'Mật khẩu từ 8 đến 32 ký tự.';
    } elseif (!preg_match('/\p{L}/u', $password) || !preg_match('/\p{Nd}/u', $password)) {
        $errors['password'] = 'Mật khẩu phải có cả chữ và số.';
    }
    if (!is_string($confirmation) || $confirmation === '') {
        $errors['password_confirmation'] = 'Hãy nhập lại mật khẩu mới.';
    } elseif (!is_string($password) || $confirmation !== $password) {
        $errors['password_confirmation'] = 'Mật khẩu nhập lại không khớp.';
    }

    if ($errors !== []) {
        throw new ApiException(422, 'Vui lòng kiểm tra mật khẩu.', $errors);
    }
    return ['current_password' => $current, 'password' => $password];
}
require_once __DIR__.'/../common/reader.php';
require_once __DIR__.'/../model/reader.php';
api_init();
$method=require_method(['GET','POST']); $user=require_user();
$model=new ReaderModel(db());
if($method==='GET') json_response(true,'Hồ sơ cá nhân.',$model->profile($user['id']));
auth_require_csrf();
if(!in_array($_GET['action']??'',['','update','change_password'],true)) throw new ApiException(400,'Thao tác không hợp lệ.');
if(($_GET['action']??'')==='change_password') {
    $input=read_json_body();
    $values=validate_profile_password($input);
    $model->changePassword($user['id'],$values['current_password'],$values['password']);
    json_response(true,'Đã đổi mật khẩu.');
}
$input=read_registration_body(); $name=$input['name']??'';
if(!is_string($name)||!mb_check_encoding($name,'UTF-8')||trim($name)==='') {
    throw new ApiException(422,'Vui lòng kiểm tra họ và tên.',['name'=>'Hãy nhập họ và tên.']);
}
if(mb_strlen(trim($name),'UTF-8')>100) {
    throw new ApiException(422,'Vui lòng kiểm tra họ và tên.',['name'=>'Không nhập quá 100 ký tự.']);
}
if(preg_match('/\p{C}/u', $name)) {
    throw new ApiException(422,'Vui lòng kiểm tra họ và tên.',['name'=>'Họ và tên không hợp lệ.']);
}
$model->updateProfile($user['id'],trim($name),validate_registration_avatar());
json_response(true,'Đã cập nhật hồ sơ.',auth_current_user());
