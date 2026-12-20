<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') { http_response_code(404); exit; }
require_once __DIR__.'/../app/common/db.php';
require_once __DIR__.'/../app/common/registration.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');
$apply=in_array('--apply',$argv,true); $id=null;
foreach(array_slice($argv,1) as $arg) {
    if(str_starts_with($arg,'--id=')) {
        $value=substr($arg,5);
        if(!ctype_digit($value)||(int)$value<1) {fwrite(STDERR,"ID không hợp lệ.\n");exit(1);}
        $id=(int)$value;
    } elseif(!in_array($arg,['--apply','--dry-run'],true)) {fwrite(STDERR,"Chỉ hỗ trợ --apply, --dry-run, --id=...\n");exit(1);}
}
try {
    $pdo=db();$pdo->beginTransaction();
    $where='status=0 AND created < NOW() - INTERVAL 1 DAY AND NOT EXISTS (SELECT 1 FROM book_transactions WHERE user_id=users.id)';
    if($id!==null) $where.=' AND id=:id';
    $stmt=$pdo->prepare('SELECT id,avatar FROM users WHERE '.$where.' FOR UPDATE');$stmt->execute($id!==null?['id'=>$id]:[]);$rows=$stmt->fetchAll();
    if($apply) {
        $stmt=$pdo->prepare('DELETE FROM users WHERE id=:id AND status=0');
        foreach($rows as $row) $stmt->execute(['id'=>$row['id']]);
    }
    $pdo->commit();
    if($apply) foreach($rows as $row) delete_registration_avatar($row['avatar']);
    $message=date('Y-m-d H:i:s').' '.($apply?'deleted ':'dry-run matched ').count($rows).' users';
    if($apply) {
        $logDir=__DIR__.'/log';if(!is_dir($logDir)) mkdir($logDir,0755,true);
        if(file_put_contents($logDir.'/delete_inactive_users.log',$message.PHP_EOL,FILE_APPEND|LOCK_EX)===false) throw new RuntimeException('Log unavailable.');
    }
    echo $message.PHP_EOL;
} catch(Throwable $error) {
    if(isset($pdo)&&$pdo->inTransaction()) $pdo->rollBack();
    $logDir=__DIR__.'/log';if(!is_dir($logDir)) @mkdir($logDir,0755,true);
    @file_put_contents($logDir.'/delete_inactive_users.log',date('Y-m-d H:i:s').' ERROR '.get_class($error).PHP_EOL,FILE_APPEND|LOCK_EX);
    fwrite(STDERR,"Batch thất bại; xem cấu hình DB/quyền ghi thư mục log.\n");exit(1);
}
