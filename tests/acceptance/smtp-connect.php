<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
try{$config=require dirname(__DIR__,2).'/final-api/app/common/mail.local.php';}
catch(Throwable $error){echo json_encode(['status'=>'CONFIG_ERROR']);exit(1);}
if(($config['host']??'')!=='smtp.gmail.com')throw new RuntimeException('Gmail diagnostic only.');
$ch=curl_init('smtp://smtp.gmail.com:587');
curl_setopt_array($ch,[CURLOPT_CONNECT_ONLY=>true,CURLOPT_USE_SSL=>CURLUSESSL_ALL,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>15,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
curl_setopt($ch,CURLOPT_USERNAME,$config['username']??'');
curl_setopt($ch,CURLOPT_PASSWORD,$config['password']??'');
$ok=curl_exec($ch);
echo json_encode(['connected'=>$ok!==false,'curl_code'=>curl_errno($ch),'tls_verify_result'=>curl_getinfo($ch,CURLINFO_SSL_VERIFYRESULT)]);
unset($ch);
