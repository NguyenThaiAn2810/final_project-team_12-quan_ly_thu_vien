<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require_once dirname(__DIR__,2).'/final-api/app/common/db.php';
$pdo=db();$db=$pdo->query('SELECT DATABASE()')->fetchColumn();
if(!getenv('LIBRARY_DB_CONFIG')||!preg_match('/^quan_ly_thu_vien_test_a_\d{8}_\d{6}$/',$db))throw new RuntimeException('Fixture DB required.');
$ids=[];$results=[];$batch=dirname(__DIR__,2).'/final-api/batch/delete_inactive_users.php';
function check($id,$ok){global$results;$results[$id]=$ok?'PASS':'FAIL';echo "$id: {$results[$id]}\n";}
function runBatch($args){global$batch;$p=proc_open([PHP_BINARY,$batch,...$args],[1=>['pipe','w'],2=>['pipe','w']],$pipes);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return[proc_close($p),$out];}
function exists($id){global$pdo;$s=$pdo->prepare('SELECT id FROM users WHERE id=?');$s->execute([$id]);return(bool)$s->fetch();}
try{
    foreach(['eligible'=>[0,2],'active'=>[1,2],'locked'=>[2,2],'recent'=>[0,0],'history'=>[0,2]]as$key=>[$status,$days]){
        $s=$pdo->prepare('INSERT INTO users(name,email,password,type,status,created) VALUES(?,?,?,1,?,DATE_SUB(NOW(),INTERVAL ? DAY))');$s->execute(['Batch fixture','batch-'.bin2hex(random_bytes(5)).'@acceptance.test',password_hash('Fixture@123',PASSWORD_DEFAULT),$status,$days]);$ids[$key]=(int)$pdo->lastInsertId();
    }
    $s=$pdo->prepare('INSERT INTO book_transactions(book_id,user_id,borrowed_date,return_plan_date,return_actual_date,lend_admin_id) VALUES(1,?,CURDATE(),CURDATE(),CURDATE(),1)');$s->execute([$ids['history']]);
    $dir=dirname($batch).'/../web/avatar';
    if (!is_dir($dir)) mkdir($dir,0755,true);
    $avatar=bin2hex(random_bytes(16)).'.gif';
    file_put_contents($dir.'/'.$avatar,'fixture');
    $pdo->prepare('UPDATE users SET avatar=? WHERE id=?')->execute([$avatar,$ids['eligible']]);
    $lock='team12_cleanup_'.$db;$s=$pdo->prepare('SELECT GET_LOCK(?,0)');$s->execute([$lock]);
    check('BATCH03',runBatch(['--dry-run','--id='.$ids['eligible']])[0]===75);
    $s=$pdo->prepare('SELECT RELEASE_LOCK(?)');$s->execute([$lock]);
    check('BATCH04',runBatch(['--apply','--dry-run','--id='.$ids['eligible']])[0]===1&&exists($ids['eligible']));
    $log = dirname($batch).'/log/delete_inactive_users.log';
    $offset = filesize($log);
    $invalid = runBatch(['--apply','--id='.$ids['eligible'],'--id='.$ids['active']]);
    check('BATCH16', $invalid[0]===1 && exists($ids['eligible']) && exists($ids['active'])
        && str_contains(file_get_contents($log, false, null, $offset), 'ERROR InvalidArgumentException'));
    check('BATCH05',runBatch(['--dry-run','--id='.$ids['eligible']])[0]===0&&exists($ids['eligible']));
    $default = runBatch([]);
    check('BATCH15', $default[0] === 0 && str_contains($default[1], 'dry-run matched') && exists($ids['eligible']));
    foreach(['active','recent','history']as$i=>$key){$r=runBatch(['--apply','--id='.$ids[$key]]);check('BATCH0'.($i+6),$r[0]===0&&str_contains($r[1],'deleted 0 users')&&exists($ids[$key]));}
    check('BATCH12',runBatch(['--apply','--id='.$ids['locked']])[0]===0 && exists($ids['locked']));
    check('BATCH13',is_file($dir.'/'.$avatar));
    $pdo->prepare('UPDATE users SET created=NOW()-INTERVAL 25 HOUR WHERE id=?')->execute([$ids['eligible']]);
    $r=runBatch(['--apply','--id='.$ids['eligible']]);check('BATCH09',$r[0]===0&&!exists($ids['eligible'])
        && preg_match('/^\\d{4}-\\d{2}-\\d{2} \\d{2}:\\d{2}:\\d{2}  deleted 1 users$/D', trim($r[1]))
        && str_ends_with(file_get_contents($log), $r[1]));
    $r=runBatch(['--apply','--id='.$ids['eligible']]);check('BATCH10',$r[0]===0&&str_contains($r[1],'deleted 0 users'));
    clearstatcache();
    check('BATCH14',!is_file($dir.'/'.$avatar));
    check('BATCH11',is_file(dirname($batch).'/log/delete_inactive_users.log'));
}finally{
    if(isset($avatar) && is_file($dir.'/'.$avatar)) unlink($dir.'/'.$avatar);
    if($ids){$q=implode(',',array_fill(0,count($ids),'?'));$s=$pdo->prepare('DELETE FROM book_transactions WHERE user_id IN('.$q.')');$s->execute(array_values($ids));$s=$pdo->prepare('DELETE FROM users WHERE id IN('.$q.')');$s->execute(array_values($ids));}
}
file_put_contents(dirname(__DIR__,2).'/.runtime/acceptance/batch-results.json',json_encode($results,JSON_PRETTY_PRINT));exit(in_array('FAIL',$results,true)?1:0);
