<?php
// CLI: hai bước cần người dùng xác nhận thư thực sự tới inbox và bấm kích hoạt.
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
$root=dirname(__DIR__,2);$stage=$argv[1]??'';
require_once $root.'/final-api/app/common/auth.php';
require_once $root.'/final-api/app/common/mail.php';
require_once $root.'/final-api/app/common/registration.php';
require_once $root.'/final-api/app/common/reader.php';
require_once $root.'/final-api/app/model/registration.php';
require_once $root.'/final-api/app/model/reader.php';
$pdo=db();
if(!getenv('LIBRARY_DB_CONFIG')||!preg_match('/^quan_ly_thu_vien_test_a_\d{8}_\d{6}$/',$pdo->query('SELECT DATABASE()')->fetchColumn()))throw new RuntimeException('Acceptance DB required.');
$original=$root.'/final-api/app/common/mail.local.php';
try{$config=require $original;}catch(Throwable $error){echo "LIVE_SMTP_BLOCKED: CONFIG_ERROR\n";exit(1);}
$recipient=$config['acceptance_recipient']??'';
if(!filter_var($recipient,FILTER_VALIDATE_EMAIL)||empty($config['username'])||empty($config['password'])||($config['encryption']??'')!=='tls')throw new RuntimeException('SMTP live configuration incomplete.');
// Link nghiệm thu đi vào Apache/DB fixture, không đi vào DB đang phát triển.
$config['activation_url']='http://127.0.0.1:8080/activate';
$copy=$root.'/.runtime/acceptance/smtp-live.php';
file_put_contents($copy,'<?php return '.var_export($config,true).';');
putenv('LIBRARY_MAIL_CONFIG='.$copy);
$stateFile=$root.'/.runtime/acceptance/smtp-live-state.json';
$exitCode=0;
try{
    if($stage==='activation'){
        $stmt=$pdo->prepare('SELECT id FROM users WHERE email=?');$stmt->execute([$recipient]);
        if($stmt->fetch())throw new RuntimeException('Acceptance recipient already registered; preserve it.');
        $password='Live@'.bin2hex(random_bytes(8));
        (new RegistrationModel($pdo))->register(['email'=>$recipient,'name'=>'SMTP Acceptance Reader','password'=>$password],null);
        $stmt=$pdo->prepare('SELECT id FROM users WHERE email=?');$stmt->execute([$recipient]);$id=(int)$stmt->fetchColumn();
        if($id<1)throw new RuntimeException('Acceptance registration not found.');
        file_put_contents($stateFile,json_encode(['id'=>$id,'activation_smtp_accepted'=>true,'recipient_confirmed'=>false]));
        echo "LIVE01: SMTP_ACCEPTED (TLS verification enabled); waiting for inbox confirmation and activation.\n";
    }elseif(in_array($stage,['status','reset'],true)){
        $state=json_decode(file_get_contents($stateFile),true,512,JSON_THROW_ON_ERROR);
        $stmt=$pdo->prepare('SELECT id,email,status FROM users WHERE id=?');$stmt->execute([$state['id']]);$user=$stmt->fetch();
        if(!$user||$user['email']!==$recipient)throw new RuntimeException('Acceptance state mismatch.');
        if((int)$user['status']!==1){echo "WAITING_FOR_USER_ACTIVATION\n";$exitCode=2;}
        elseif($stage==='status'){echo "LIVE02: Activation confirmed in fixture DB.\n";}
        else {
            (new ReaderModel($pdo))->requestPasswordReset($recipient);
            (new ReaderModel($pdo))->resetPassword((int)$user['id']);
            $state['activated']=true;$state['reset_smtp_accepted']=true;
            file_put_contents($stateFile,json_encode($state));
            echo "LIVE03: Reset SMTP_ACCEPTED; waiting for inbox confirmation and login with received password.\n";
        }
    }else throw new RuntimeException('Use activation/status/reset.');
}catch(Throwable $error){
    // Không dump exception/stack vì có thể chứa dữ liệu mail. Thông tin chi tiết SMTP vẫn không được log.
    echo 'LIVE_SMTP_BLOCKED: '.get_class($error)."\n";$exitCode=1;
}finally{
    if(is_file($copy))unlink($copy);
}
exit($exitCode);
