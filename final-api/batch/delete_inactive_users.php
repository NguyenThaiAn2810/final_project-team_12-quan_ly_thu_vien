<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') { http_response_code(404); exit; }
require_once __DIR__.'/../app/common/db.php';
require_once __DIR__.'/../app/common/registration.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');

function batch_log(string $message): void
{
    $logDir = __DIR__ . '/log';
    if (!is_dir($logDir) && !mkdir($logDir, 0755, true) && !is_dir($logDir)) {
        throw new RuntimeException('Log directory unavailable.');
    }
    if (file_put_contents($logDir . '/delete_inactive_users.log', $message . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
        throw new RuntimeException('Log unavailable.');
    }
}

try {
    $apply = in_array('--apply', $argv, true);
    $id = null;
    if ($apply && in_array('--dry-run', $argv, true)) {
        throw new InvalidArgumentException('Không kết hợp --apply và --dry-run.');
    }
    foreach (array_slice($argv, 1) as $arg) {
        if (str_starts_with($arg, '--id=')) {
            $value = substr($arg, 5);
            if ($id !== null || !ctype_digit($value) || (int)$value < 1) {
                throw new InvalidArgumentException('ID không hợp lệ hoặc bị lặp.');
            }
            $id = (int)$value;
        } elseif (!in_array($arg, ['--apply', '--dry-run'], true)) {
            throw new InvalidArgumentException('Chỉ hỗ trợ --apply, --dry-run, --id=...');
        }
    }
    $pdo=db();
    $lockName='team12_cleanup_'.$pdo->query('SELECT DATABASE()')->fetchColumn();
    $lock=$pdo->prepare('SELECT GET_LOCK(?,0)');$lock->execute([$lockName]);
    if ((int)$lock->fetchColumn() !== 1) {
        batch_log(date('Y-m-d H:i:s').'  ERROR batch already running');
        fwrite(STDERR, "Batch đang chạy; bỏ qua lượt trùng.\n");
        exit(75);
    }
    $pdo->beginTransaction();
    $where='status=0 AND created < NOW() - INTERVAL 1 DAY AND NOT EXISTS (SELECT 1 FROM book_transactions WHERE user_id=users.id)';
    if($id!==null) $where.=' AND id=:id';
    $stmt=$pdo->prepare('SELECT id,avatar FROM users WHERE '.$where.' FOR UPDATE');$stmt->execute($id!==null?['id'=>$id]:[]);$rows=$stmt->fetchAll();
    if($apply) {
        $deleteWhere = 'id=:id AND status=0 AND created < NOW() - INTERVAL 1 DAY
            AND NOT EXISTS (SELECT 1 FROM book_transactions WHERE user_id=users.id)';
        $stmt=$pdo->prepare('DELETE FROM users WHERE '.$deleteWhere);
        foreach($rows as $row) $stmt->execute(['id'=>$row['id']]);
    }
    $pdo->commit();
    if($apply) foreach($rows as $row) delete_registration_avatar($row['avatar']);
    $message=date('Y-m-d H:i:s').'  '.($apply?'deleted ':'dry-run matched ').count($rows).' users';
    batch_log($message);
    echo $message.PHP_EOL;
} catch(Throwable $error) {
    if(isset($pdo)&&$pdo->inTransaction()) $pdo->rollBack();
    error_log('delete_inactive_users failed: '.get_class($error));
    $logDir=__DIR__.'/log';if(!is_dir($logDir)) @mkdir($logDir,0755,true);
    @file_put_contents($logDir.'/delete_inactive_users.log',date('Y-m-d H:i:s').'  ERROR '.get_class($error).PHP_EOL,FILE_APPEND|LOCK_EX);
    fwrite(STDERR, ($error instanceof InvalidArgumentException ? $error->getMessage() : 'Batch thất bại; xem cấu hình DB/quyền ghi thư mục log.').PHP_EOL);
    exit(1);
} finally {
    if(isset($pdo,$lockName)) { $release=$pdo->prepare('SELECT RELEASE_LOCK(?)');$release->execute([$lockName]); }
}
