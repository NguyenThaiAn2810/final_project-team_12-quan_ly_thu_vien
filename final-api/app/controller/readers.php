<?php
declare(strict_types=1);
require_once __DIR__.'/../common/auth.php';
require_once __DIR__.'/common.php';
require_once __DIR__.'/../common/reader.php';
require_once __DIR__.'/../common/mail.php';
require_once __DIR__.'/../model/reader.php';
api_init();
$method=require_method(['GET','POST','DELETE']);
require_admin();
if($method!=='GET') auth_require_csrf();
$model=new ReaderModel(db());
if($method==='GET') json_response(true,'Danh sách bạn đọc.',$model->search($_GET));
if($method==='DELETE') {
    $model->delete(positive_integer($_GET['id']??null,'id'));
    json_response(true,'Đã xóa bạn đọc.');
}
$action=$_GET['action']??'';
if(in_array($action,['create','validate'],true)) {
    $input=validate_reader(read_registration_body()); $avatar=validate_registration_avatar();
    if(!$avatar) throw new ApiException(422,'Hãy chọn avatar.',['avatar'=>'Hãy chọn avatar.']);
    if($action==='validate') {
        $model->assertUnique($input);
        json_response(true,'Thông tin hợp lệ.');
    }
    $model->create($input,$avatar); json_response(true,'Bạn đã đăng ký thành công người dùng.',null,201);
}
$input=read_json_body(); $id=positive_integer($input['id']??null,'id');
if($action==='lock' || $action==='unlock') { $model->changeStatus($id,$action==='lock'); json_response(true,'Đã cập nhật trạng thái.'); }
if($action==='reset_password') { $email=$model->resetPassword($id); json_response(true,"Đã gửi mật khẩu mới tới $email."); }
throw new ApiException(400,'Thao tác không hợp lệ.');
