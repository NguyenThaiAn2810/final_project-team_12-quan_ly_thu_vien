<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
$file=dirname(__DIR__,2).'/final-api/app/common/mail.local.php';
try{
    $config=require $file;
    echo json_encode(['host'=>$config['host']??'', 'port'=>$config['port']??null,'encryption'=>$config['encryption']??'',
        'username_present'=>!empty($config['username']),'password_present'=>!empty($config['password']),
        'recipient_present'=>!empty($config['acceptance_recipient']),
        'sender_matches_username'=>($config['username']??'')===($config['from_email']??'')]);
}catch(Throwable $error){echo json_encode(['status'=>'CONFIG_ERROR','type'=>get_class($error)]);exit(1);}
