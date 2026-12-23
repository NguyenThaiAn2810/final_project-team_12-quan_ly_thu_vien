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
if($method==='GET') {
    if(isset($_GET['id'])) {$item=$model->find(positive_integer($_GET['id'],'id'));if(!$item)throw new ApiException(404,'Không tìm thấy bạn đọc.');json_response(true,'Tải bạn đọc thành công.',$item);}
    json_response(true,'Danh sách bạn đọc.',$model->search($_GET));
}
if($method==='DELETE') {
    $model->delete(positive_integer($_GET['id']??null,'id'));
    json_response(true,'Đã xóa bạn đọc.');
}
$action=$_GET['action']??'';
if(in_array($action,['create','validate'],true)) {
    $input=validate_reader(read_registration_body()); $avatar=validate_registration_avatar();
    if(!$avatar) throw new ApiException(422,'Hãy chọn avatar.',['avatar'=>'Hãy chọn avatar.']);
    $model->assertUnique($input);
    if($action==='validate') json_response(true,'Thông tin hợp lệ.');
    $model->create($input,$avatar); json_response(true,'Bạn đã đăng ký thành công người dùng.',null,201);
}
$input = read_registration_body();
if($action==='update') {
    $id=positive_integer($_GET['id']??$input['id']??null,'id');
    foreach(['name','email','type','user_code','description'] as $field) if(array_key_exists($field,$input)===false) throw new ApiException(422,'Thiếu dữ liệu.',['field'=>$field]);
    $password=$input['password']??'Edit@123';$values=validate_reader(['email'=>$input['email'],'name'=>$input['name'],'password'=>$password,'type'=>$input['type'],'user_code'=>$input['user_code'],'description'=>$input['description']]);
    $avatar=validate_registration_avatar();json_response(true,'Đã cập nhật bạn đọc.', $model->updateReader($id,$values,$avatar));
}
$id=positive_integer($input['id']??null,'id');
if($action==='lock' || $action==='unlock') { $model->changeStatus($id,$action==='lock'); json_response(true,'Đã cập nhật trạng thái.'); }
if($action==='reset_password') { $model->resetPassword($id); json_response(true,'Đã gửi mật khẩu mới tới email bạn đọc.'); }
throw new ApiException(400,'Thao tác không hợp lệ.');
