<?php
declare(strict_types=1);
require_once __DIR__.'/../common/auth.php';
require_once __DIR__.'/common.php';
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
    // Dùng cùng chính sách mật khẩu mạnh; email/name chỉ là dữ liệu đã xác thực từ session.
    $values=validate_registration($input+['email'=>$user['email'],'name'=>$user['name']]);
    $current=$input['current_password']??'';
    if(!is_string($current)||$current==='') throw new ApiException(422,'Vui lòng nhập mật khẩu hiện tại.',['current_password'=>'Hãy nhập mật khẩu hiện tại.']);
    $model->changePassword($user['id'],$current,$values['password']);
    json_response(true,'Đã đổi mật khẩu.');
}
$input=read_registration_body(); $name=$input['name']??'';
if(!is_string($name)||!mb_check_encoding($name,'UTF-8')||trim($name)===''||mb_strlen($name)>100||preg_match('/\p{C}/u',$name)) {
    throw new ApiException(422,'Vui lòng kiểm tra họ và tên.',['name'=>'Hãy nhập họ và tên hợp lệ, tối đa 100 ký tự.']);
}
$model->updateProfile($user['id'],trim($name),validate_registration_avatar());
json_response(true,'Đã cập nhật hồ sơ.',auth_current_user());
