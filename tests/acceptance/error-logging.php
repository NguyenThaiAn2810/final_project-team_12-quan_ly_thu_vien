<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
$root=dirname(__DIR__,2);$log=$root.'/.runtime/acceptance/sanitized-error.log';
if(($argv[1]??'')==='child'){
    require_once $root.'/final-api/app/common/api.php';
    ini_set('error_log',$log);api_init();
    throw new RuntimeException('FIXTURE_SECRET_MUST_NOT_APPEAR');
}
$process=proc_open([PHP_BINARY,__FILE__,'child'],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);proc_close($process);
$payload=json_decode($out,true);$contents=is_file($log)?file_get_contents($log):'';
$ok=($payload['code']??0)===500&&!str_contains($out.$err.$contents,'FIXTURE_SECRET_MUST_NOT_APPEAR')&&str_contains($contents,'API error RuntimeException');
file_put_contents($root.'/.runtime/acceptance/log-results.json',json_encode(['id'=>'LOG01','status'=>$ok?'PASS':'FAIL','version'=>PHP_VERSION]));
echo 'LOG01: '.($ok?'PASS':'FAIL').PHP_EOL;exit($ok?0:1);
